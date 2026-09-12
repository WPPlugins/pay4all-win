<?php
namespace Pay4All\Win\Admin\Entries;

use Pay4All\Win\Domain\Contest;
use Pay4All\Win\Domain\Entry;
use Pay4All\Win\Services\Mailer;
use Pay4All\Win\Services\ResultsBroadcastQueue;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Random winner draw handler.
 *
 * POST /wp-admin/admin-post.php?action=pay4all_win_draw
 * Body :
 *   - contest             (int, required)
 *   - action              (« draw » or « reset »)
 *   - notify_winners      (checkbox : send winner e-mail)
 *   - notify_all          (checkbox : send results broadcast to all entries)
 *
 * Uses `random_int()` for the shuffle so the draw is cryptographically
 * sound (Fisher-Yates on entry ids).
 */
final class Draw {

	public static function handle() : void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission.', 'pay4all-win' ) );
		}

		$contest_id = isset( $_POST['contest'] ) ? (int) $_POST['contest'] : 0;
		check_admin_referer( Page::NONCE_ACTION . '_' . $contest_id, Page::NONCE_FIELD );

		if ( ! Contest::exists( $contest_id ) ) {
			wp_safe_redirect( admin_url( 'edit.php?post_type=p4all_contest' ) );
			exit;
		}

		$mode = isset( $_POST['draw_action'] )
			? sanitize_key( wp_unslash( (string) $_POST['draw_action'] ) )
			: 'draw';

		if ( $mode === 'reset' ) {
			Entry::clear_winners( $contest_id );
			delete_post_meta( $contest_id, Contest::META_DRAWN_AT );
			self::redirect( $contest_id, 'reset' );
		}

		// Period filter : merchant can restrict the pool to yesterday / today /
		// this month / last month / custom range. « all » = no filter.
		$period   = isset( $_POST['period'] ) ? sanitize_key( wp_unslash( (string) $_POST['period'] ) ) : 'all';
		$from_raw = isset( $_POST['period_from'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['period_from'] ) ) : '';
		$to_raw   = isset( $_POST['period_to'] )   ? sanitize_text_field( wp_unslash( (string) $_POST['period_to'] ) )   : '';
		[ $range_from, $range_to ] = self::resolve_period( $period, $from_raw, $to_raw );

		// Draw : pick N random entry ids among the filtered pool.
		$winners_count = Contest::winners_count( $contest_id );
		$ids           = Entry::ids_for_contest_between( $contest_id, $range_from, $range_to );
		if ( empty( $ids ) ) {
			self::redirect( $contest_id, 'empty' );
		}

		if ( count( $ids ) < $winners_count ) {
			self::redirect( $contest_id, 'not_enough' );
		}

		self::secure_shuffle( $ids );
		$winner_ids = array_slice( $ids, 0, $winners_count );

		// Reset any previous ranks + apply the new ones.
		Entry::clear_winners( $contest_id );
		Entry::assign_winner_ranks( $contest_id, $winner_ids );
		update_post_meta( $contest_id, Contest::META_DRAWN_AT, gmdate( 'Y-m-d H:i:s' ) );

		// Optional notifications.
		$notify_winners = ! empty( $_POST['notify_winners'] );
		$notify_all     = ! empty( $_POST['notify_all'] );

		if ( $notify_winners || $notify_all ) {
			$winners = Entry::winners_for_contest( $contest_id );

			if ( $notify_winners ) {
				foreach ( $winners as $w ) {
					try { Mailer::send_winner_notify( $contest_id, $w ); }
					catch ( \Throwable $e ) { /* silent */ }
				}
			}

			if ( $notify_all ) {
				// Broadcast the results to everyone in the SAME pool that
				// was drawn from (i.e. same period filter). Enqueued into
				// the cron-backed spooler (see ResultsBroadcastQueue) so a
				// 10 000-entry contest doesn't time out the request AND
				// stays under the SMTP throttle configured in
				// Settings > E-mails > Sending.
				$entry_ids = Entry::ids_for_contest_between( $contest_id, $range_from, $range_to );
				ResultsBroadcastQueue::enqueue( $contest_id, $entry_ids, $winners );
			}
		}

		self::redirect( $contest_id, 'drawn' );
	}

	/**
	 * Fisher-Yates shuffle backed by random_int() (CSPRNG). PHP's default
	 * `shuffle()` uses `mt_rand()` which is fine but Plugin Check + our
	 * memory rule prefer CSPRNG for anything with fairness stakes.
	 *
	 * @param int[] $arr
	 */
	private static function secure_shuffle( array &$arr ) : void {
		$n = count( $arr );
		for ( $i = $n - 1; $i > 0; $i-- ) {
			try {
				$j = random_int( 0, $i );
			} catch ( \Throwable $e ) {
				$j = wp_rand( 0, $i );
			}
			if ( $j !== $i ) {
				$tmp     = $arr[ $i ];
				$arr[ $i ] = $arr[ $j ];
				$arr[ $j ] = $tmp;
			}
		}
	}

	/**
	 * Turns a period selector (all / today / yesterday / this_month /
	 * last_month / custom) into a [$from, $to] MySQL datetime tuple. Empty
	 * strings on either bound mean « no lower / upper limit », which is
	 * what Entry::ids_for_contest_between() treats as unrestricted.
	 *
	 * All boundaries are computed in the site timezone (current_time) then
	 * converted to UTC to match how created_at is stored (DATETIME with
	 * CURRENT_TIMESTAMP default, which MySQL persists in UTC on modern
	 * WordPress hosts).
	 *
	 * @return array{0:string,1:string}
	 */
	private static function resolve_period( string $period, string $custom_from, string $custom_to ) : array {
		$now      = current_time( 'timestamp' );
		$day      = static function ( $ts ) { return gmdate( 'Y-m-d', (int) $ts ); };
		$to_utc   = static function ( string $site_datetime ) : string {
			if ( $site_datetime === '' ) { return ''; }
			$ts = strtotime( $site_datetime . ' ' . wp_timezone_string() );
			return $ts ? gmdate( 'Y-m-d H:i:s', $ts ) : '';
		};

		switch ( $period ) {
			case 'today':
				$today = current_time( 'Y-m-d' );
				return [ $to_utc( $today . ' 00:00:00' ), $to_utc( $today . ' 23:59:59' ) ];

			case 'yesterday':
				$y = gmdate( 'Y-m-d', $now - DAY_IN_SECONDS );
				return [ $to_utc( $y . ' 00:00:00' ), $to_utc( $y . ' 23:59:59' ) ];

			case 'this_month':
				$first = current_time( 'Y-m-01' );
				$last  = gmdate( 'Y-m-t', strtotime( $first ) ); // last day of month
				return [ $to_utc( $first . ' 00:00:00' ), $to_utc( $last . ' 23:59:59' ) ];

			case 'last_month':
				$first_this = strtotime( current_time( 'Y-m-01' ) );
				$last_prev  = gmdate( 'Y-m-d', strtotime( '-1 day', $first_this ) );
				$first_prev = gmdate( 'Y-m-01', strtotime( $last_prev ) );
				return [ $to_utc( $first_prev . ' 00:00:00' ), $to_utc( $last_prev . ' 23:59:59' ) ];

			case 'custom':
				$from = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $custom_from ) ? $custom_from : '';
				$to   = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $custom_to )   ? $custom_to   : '';
				return [
					$from !== '' ? $to_utc( $from . ' 00:00:00' ) : '',
					$to   !== '' ? $to_utc( $to   . ' 23:59:59' ) : '',
				];

			case 'all':
			default:
				return [ '', '' ];
		}
	}

	private static function redirect( int $contest_id, string $flag ) : void {
		wp_safe_redirect( add_query_arg(
			[ 'page' => Page::SLUG, 'contest' => $contest_id, 'draw' => $flag ],
			admin_url( 'admin.php' )
		) );
		exit;
	}
}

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

		// Draw : pick N random entry ids among all rows.
		$winners_count = Contest::winners_count( $contest_id );
		$entries       = Entry::list_for_contest( $contest_id, 10000, 0 );
		if ( empty( $entries ) ) {
			self::redirect( $contest_id, 'empty' );
		}

		if ( count( $entries ) < $winners_count ) {
			self::redirect( $contest_id, 'not_enough' );
		}

		$ids = array_map( static function ( $r ) { return (int) $r['id']; }, $entries );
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
				// All entries (winners + non-winners) get the broadcast so
				// everyone learns who won at the same time. Enqueued into
				// the cron-backed spooler (see ResultsBroadcastQueue) so a
				// 10 000-entry contest doesn't time out the request AND
				// stays under the SMTP throttle configured in
				// Settings > E-mails > Sending.
				$entry_ids = Entry::ids_for_contest( $contest_id );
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

	private static function redirect( int $contest_id, string $flag ) : void {
		wp_safe_redirect( add_query_arg(
			[ 'page' => Page::SLUG, 'contest' => $contest_id, 'draw' => $flag ],
			admin_url( 'admin.php' )
		) );
		exit;
	}
}

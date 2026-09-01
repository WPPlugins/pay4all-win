<?php
namespace Pay4All\Win\Services;

use Pay4All\Win\Admin\Settings\Schema;
use Pay4All\Win\Domain\Contest;
use Pay4All\Win\Domain\Entry;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Cron-backed spooler for the « Contest results » broadcast.
 *
 * When a merchant kicks off the draw with « notify all participants »
 * ticked, we don't blast all 10 000+ recipients synchronously (that
 * would time out AND flood the SMTP relay). Instead we :
 *   1. Persist the list of entry_ids to send on the CONTEST post meta.
 *   2. Snapshot the winners_list (kept alongside so a later cron tick
 *      still renders the same list even if the ranks change).
 *   3. Schedule a single-shot WP-cron event on `pay4all_win_broadcast_tick`
 *      with the contest_id as argument, firing right away.
 *   4. The cron handler drains `results_batch_size` recipients, then
 *      reschedules itself in `results_batch_delay` minutes if more
 *      remain. When the queue is empty, we stamp `completed_at` and
 *      stop rescheduling.
 *
 * All the queue state lives in post meta so a contest deletion cleans
 * everything up naturally.
 */
final class ResultsBroadcastQueue {

	public const HOOK                   = 'pay4all_win_broadcast_tick';
	public const META_QUEUE             = '_p4all_win_broadcast_queue';
	public const META_WINNERS_SNAPSHOT  = '_p4all_win_broadcast_winners';
	public const META_STARTED_AT        = '_p4all_win_broadcast_started_at';
	public const META_COMPLETED_AT      = '_p4all_win_broadcast_completed_at';
	public const META_SENT_COUNT        = '_p4all_win_broadcast_sent_count';
	public const META_TOTAL             = '_p4all_win_broadcast_total';

	public static function register() : void {
		add_action( self::HOOK, [ self::class, 'run_tick' ], 10, 1 );
	}

	/**
	 * Seeds the queue for $contest_id with $entry_ids and schedules the
	 * first tick to fire almost immediately. Idempotent : re-enqueuing an
	 * already-running broadcast overwrites the state (merchant intent
	 * wins).
	 *
	 * @param int   $contest_id
	 * @param int[] $entry_ids
	 * @param array<int,array<string,mixed>> $winners  Snapshot of the winner rows.
	 */
	public static function enqueue( int $contest_id, array $entry_ids, array $winners ) : void {
		$entry_ids = array_values( array_unique( array_map( 'intval', $entry_ids ) ) );
		if ( $entry_ids === [] ) { return; }

		// Store the full queue + winners snapshot so the cron worker can
		// render each e-mail independently without re-reading the contest
		// state (winners might get reset/re-drawn while the queue drains).
		update_post_meta( $contest_id, self::META_QUEUE,             $entry_ids );
		update_post_meta( $contest_id, self::META_WINNERS_SNAPSHOT,  $winners );
		update_post_meta( $contest_id, self::META_STARTED_AT,        gmdate( 'Y-m-d H:i:s' ) );
		update_post_meta( $contest_id, self::META_TOTAL,             count( $entry_ids ) );
		update_post_meta( $contest_id, self::META_SENT_COUNT,        0 );
		delete_post_meta ( $contest_id, self::META_COMPLETED_AT );

		// Clear any leftover single-shot so we don't double-run.
		self::clear_scheduled( $contest_id );
		wp_schedule_single_event( time() + 5, self::HOOK, [ $contest_id ] );
	}

	/**
	 * Drains one batch worth of recipients for $contest_id then reschedules
	 * itself if more remain. Silently no-ops when the queue is empty.
	 */
	public static function run_tick( int $contest_id ) : void {
		$queue = get_post_meta( $contest_id, self::META_QUEUE, true );
		if ( ! is_array( $queue ) || $queue === [] ) {
			update_post_meta( $contest_id, self::META_COMPLETED_AT, gmdate( 'Y-m-d H:i:s' ) );
			return;
		}
		if ( ! Contest::exists( $contest_id ) ) {
			// Contest deleted mid-broadcast : wipe the state and bail.
			delete_post_meta( $contest_id, self::META_QUEUE );
			delete_post_meta( $contest_id, self::META_WINNERS_SNAPSHOT );
			return;
		}

		$batch_size = max( 1, (int) Schema::get( 'results_batch_size',  20 ) );
		$batch_delay = max( 1, (int) Schema::get( 'results_batch_delay', 15 ) );

		$winners = get_post_meta( $contest_id, self::META_WINNERS_SNAPSHOT, true );
		if ( ! is_array( $winners ) ) { $winners = []; }

		$batch     = array_splice( $queue, 0, $batch_size );
		$sent_now  = 0;
		foreach ( $batch as $entry_id ) {
			$entry = Entry::find_by_id( (int) $entry_id );
			if ( $entry === null ) { continue; }
			try {
				if ( Mailer::send_results_broadcast( $contest_id, $entry, $winners ) ) {
					$sent_now++;
				}
			} catch ( \Throwable $e ) {
				// One bad recipient must never break the drain loop.
			}
		}

		$prev_sent = (int) get_post_meta( $contest_id, self::META_SENT_COUNT, true );
		update_post_meta( $contest_id, self::META_SENT_COUNT, $prev_sent + $sent_now );

		if ( $queue === [] ) {
			// Queue emptied by this tick : mark done, keep the meta for
			// the admin dashboard until the merchant runs another draw.
			delete_post_meta( $contest_id, self::META_QUEUE );
			update_post_meta( $contest_id, self::META_COMPLETED_AT, gmdate( 'Y-m-d H:i:s' ) );
			return;
		}

		// Persist the truncated queue + reschedule for the configured
		// interval. WP-cron minimum resolution is one minute, so multiply
		// by 60 to convert.
		update_post_meta( $contest_id, self::META_QUEUE, $queue );
		wp_schedule_single_event( time() + ( $batch_delay * MINUTE_IN_SECONDS ), self::HOOK, [ $contest_id ] );
	}

	/**
	 * Cancels every scheduled tick for this contest. Called by enqueue()
	 * before seeding a fresh queue so a merchant who re-runs the draw
	 * doesn't end up with two parallel spoolers.
	 */
	public static function clear_scheduled( int $contest_id ) : void {
		while ( true ) {
			$ts = wp_next_scheduled( self::HOOK, [ $contest_id ] );
			if ( $ts === false ) { break; }
			wp_unschedule_event( $ts, self::HOOK, [ $contest_id ] );
		}
	}
}

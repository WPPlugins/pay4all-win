<?php
namespace Pay4All\Win\Domain;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Data access for wp_p4all_contest_entries. Kept as a static helper (no
 * ORM) because the table has a single owning aggregate (Contest) and the
 * queries stay simple.
 *
 * Each query resolves the table name inline from `$wpdb->prefix` + literal
 * suffix ; Plugin Check whitelists that pattern but flags method-based
 * table name resolution, hence the intentional duplication in the local
 * `$table` variable of every method.
 */
final class Entry {

	public static function table() : string {
		global $wpdb;
		return $wpdb->prefix . 'p4all_contest_entries';
	}

	/**
	 * Inserts a new entry. Returns the new row id or 0 on failure (typically
	 * unique-index violation on (contest_id, email) = duplicate participation).
	 *
	 * @param array<string,mixed> $data
	 */
	public static function insert( array $data ) : int {
		global $wpdb;

		$row = [
			'contest_id'         => (int)    ( $data['contest_id']         ?? 0 ),
			'firstname'          => (string) ( $data['firstname']          ?? '' ),
			'lastname'           => (string) ( $data['lastname']           ?? '' ),
			'email'              => (string) ( $data['email']              ?? '' ),
			'phone'              => (string) ( $data['phone']              ?? '' ),
			'address'            => (string) ( $data['address']            ?? '' ),
			'npa'                => (string) ( $data['npa']                ?? '' ),
			'city'               => (string) ( $data['city']               ?? '' ),
			'country'            => (string) ( $data['country']            ?? '' ),
			'question'           => (string) ( $data['question']           ?? '' ),
			'custom_fields'      => (string) ( $data['custom_fields']      ?? '' ),
			'marketing_consent'  => ! empty( $data['marketing_consent'] ) ? 1 : 0,
			'terms_accepted_at'  => (string) ( $data['terms_accepted_at']  ?? gmdate( 'Y-m-d H:i:s' ) ),
			'lang'               => (string) ( $data['lang']               ?? 'fr' ),
			'source_ip'          => (string) ( $data['source_ip']          ?? '' ),
			'user_agent'         => (string) ( $data['user_agent']         ?? '' ),
		];
		$formats = [ '%d','%s','%s','%s','%s','%s','%s','%s','%s','%s','%s','%d','%s','%s','%s','%s' ];

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- write path, no cache expected. Table name built from $wpdb->prefix + literal suffix.
		$ok = $wpdb->insert( $wpdb->prefix . 'p4all_contest_entries', $row, $formats );
		return $ok ? (int) $wpdb->insert_id : 0;
	}

	public static function count_for_contest( int $contest_id ) : int {
		global $wpdb;
		$table = $wpdb->prefix . 'p4all_contest_entries';
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name from $wpdb->prefix + literal suffix ; column values bound via prepare().
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE contest_id = %d", $contest_id ) );
	}

	public static function email_exists_for_contest( int $contest_id, string $email ) : bool {
		global $wpdb;
		$table = $wpdb->prefix . 'p4all_contest_entries';
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name from $wpdb->prefix + literal suffix ; column values bound via prepare().
		$found = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE contest_id = %d AND email = %s", $contest_id, $email ) );
		return $found > 0;
	}

	/**
	 * IDs only, one column returned. Used by the results-broadcast
	 * enqueue path so we can seed the queue with 10k+ entries without
	 * pulling every column into memory.
	 *
	 * @return int[]
	 */
	public static function ids_for_contest( int $contest_id ) : array {
		global $wpdb;
		$table = $wpdb->prefix . 'p4all_contest_entries';
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name from $wpdb->prefix + literal suffix ; column values bound via prepare().
		$rows = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$table} WHERE contest_id = %d ORDER BY id ASC", $contest_id ) );
		return is_array( $rows ) ? array_map( 'intval', $rows ) : [];
	}

	/**
	 * Fetches a single entry row by primary key. Used by the results-
	 * broadcast cron worker so we only load the entries we're about to
	 * mail (batch-sized reads instead of a full 10k dump per tick).
	 *
	 * @return array<string,mixed>|null
	 */
	public static function find_by_id( int $entry_id ) : ?array {
		global $wpdb;
		$table = $wpdb->prefix . 'p4all_contest_entries';
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name from $wpdb->prefix + literal suffix ; column values bound via prepare().
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d LIMIT 1", $entry_id ), ARRAY_A );
		return is_array( $row ) ? $row : null;
	}

	/** @return array<int,array<string,mixed>> */
	public static function list_for_contest( int $contest_id, int $limit = 500, int $offset = 0 ) : array {
		global $wpdb;
		$table = $wpdb->prefix . 'p4all_contest_entries';
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name from $wpdb->prefix + literal suffix ; column values bound via prepare().
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE contest_id = %d ORDER BY id DESC LIMIT %d OFFSET %d", $contest_id, $limit, $offset ), ARRAY_A );
		return is_array( $rows ) ? $rows : [];
	}

	/**
	 * IDs only, restricted to entries created within [$from, $to] (inclusive,
	 * MySQL datetime format 'Y-m-d H:i:s'). Empty strings on either bound mean
	 * « no lower / upper limit ». Used by the draw handler when the merchant
	 * restricts the pool to a specific period.
	 *
	 * @return int[]
	 */
	public static function ids_for_contest_between( int $contest_id, string $from, string $to ) : array {
		global $wpdb;
		$table = $wpdb->prefix . 'p4all_contest_entries';
		$where  = 'contest_id = %d';
		$params = [ $contest_id ];
		if ( $from !== '' ) { $where .= ' AND created_at >= %s'; $params[] = $from; }
		if ( $to   !== '' ) { $where .= ' AND created_at <= %s'; $params[] = $to;   }
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- table + where built from $wpdb->prefix + literal suffix ; %d / %s placeholders live inside $where (dynamic), values bound via prepare().
		$rows = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$table} WHERE {$where} ORDER BY id ASC", $params ) );
		return is_array( $rows ) ? array_map( 'intval', $rows ) : [];
	}

	/**
	 * Returns the datetime of the most recent entry with this e-mail on this
	 * contest, or an empty string when the e-mail never entered. Used by the
	 * frequency guard in Submission::handle().
	 */
	public static function last_created_at_for_contest_email( int $contest_id, string $email ) : string {
		global $wpdb;
		$table = $wpdb->prefix . 'p4all_contest_entries';
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name from $wpdb->prefix + literal suffix ; column values bound via prepare().
		$val = $wpdb->get_var( $wpdb->prepare( "SELECT created_at FROM {$table} WHERE contest_id = %d AND email = %s ORDER BY created_at DESC LIMIT 1", $contest_id, $email ) );
		return is_string( $val ) ? $val : '';
	}

	/** @return array<int,array<string,mixed>> Winners ordered by winner_rank ASC. */
	public static function winners_for_contest( int $contest_id ) : array {
		global $wpdb;
		$table = $wpdb->prefix . 'p4all_contest_entries';
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name from $wpdb->prefix + literal suffix ; column values bound via prepare().
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE contest_id = %d AND winner_rank IS NOT NULL ORDER BY winner_rank ASC", $contest_id ), ARRAY_A );
		return is_array( $rows ) ? $rows : [];
	}

	/** Reset the ranks + drawn marker so a new draw can happen. */
	public static function clear_winners( int $contest_id ) : int {
		global $wpdb;
		$table = $wpdb->prefix . 'p4all_contest_entries';
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name from $wpdb->prefix + literal suffix ; column values bound via prepare().
		return (int) $wpdb->query( $wpdb->prepare( "UPDATE {$table} SET winner_rank = NULL WHERE contest_id = %d", $contest_id ) );
	}

	/**
	 * Assigns winner_rank 1..N to a set of entry ids in the given order.
	 * Returns the number of rows updated.
	 *
	 * @param int[] $ordered_ids
	 */
	public static function assign_winner_ranks( int $contest_id, array $ordered_ids ) : int {
		global $wpdb;
		$rank    = 0;
		$updated = 0;
		foreach ( $ordered_ids as $entry_id ) {
			$rank++;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- admin action ; table name built from $wpdb->prefix + literal suffix.
			$updated += (int) $wpdb->update(
				$wpdb->prefix . 'p4all_contest_entries',
				[ 'winner_rank' => (int) $rank ],
				[ 'id' => (int) $entry_id, 'contest_id' => (int) $contest_id ],
				[ '%d' ],
				[ '%d', '%d' ]
			);
		}
		return $updated;
	}

	public static function delete( int $contest_id, int $entry_id ) : int {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- admin action ; table name built from $wpdb->prefix + literal suffix.
		return (int) $wpdb->delete(
			$wpdb->prefix . 'p4all_contest_entries',
			[ 'id' => (int) $entry_id, 'contest_id' => (int) $contest_id ],
			[ '%d', '%d' ]
		);
	}
}

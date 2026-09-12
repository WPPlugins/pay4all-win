<?php
namespace Pay4All\Win;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * One-shot install : registers the CPT, creates the entries table (via
 * dbDelta), seeds default settings and stores the DB version marker so
 * file-copy upgrades can detect schema drift.
 */
final class Activator {

	/**
	 * Bumped whenever the entries table shape changes. Plugin::ensure_schema()
	 * compares this constant to the stored option `pay4all_win_db_version`
	 * on every boot and re-runs the installer when they diverge.
	 */
	public const DB_VERSION = '3';

	public static function activate() : void {
		PostTypes::do_register();
		self::install_entries_table();
		update_option( 'pay4all_win_db_version', self::DB_VERSION, false );

		$defaults = Admin\Settings\Schema::defaults();
		$current  = get_option( 'pay4all_win_settings', [] );
		if ( ! is_array( $current ) ) { $current = []; }
		update_option( 'pay4all_win_settings', array_merge( $defaults, $current ) );

		if ( ! get_option( 'pay4all_win_activated_at' ) ) {
			add_option( 'pay4all_win_activated_at', time() );
		}

		flush_rewrite_rules();
	}

	/**
	 * Creates (or upgrades) wp_p4all_contest_entries via dbDelta. Idempotent :
	 * dbDelta is a no-op when the schema already matches.
	 *
	 * Columns kept short + typed to help MySQL row-format estimation :
	 *  - `contest_id` FK to the CPT post (no hard constraint, WP style)
	 *  - `custom_fields` JSON blob for merchant-defined extra fields
	 *  - `marketing_consent` mirrors the checkbox opt-out on the Terms row
	 *  - `winner_rank` NULL until the draw fills it (1..N)
	 *
	 * Non-unique index on (contest_id, email) supports the frequency guard
	 * in Submission::handle() (« same e-mail can enter again after N days »).
	 * Older installs shipped with a UNIQUE index there ; the migration below
	 * drops it before dbDelta re-creates the column set so the same address
	 * can now enter multiple times when the per-contest re-entry frequency
	 * allows it.
	 */
	public static function install_entries_table() : void {
		global $wpdb;

		$table   = $wpdb->prefix . 'p4all_contest_entries';
		$charset = $wpdb->get_charset_collate();

		// Migration: drop the legacy uq_contest_email UNIQUE index if present.
		// dbDelta doesn't downgrade an existing UNIQUE index to a regular KEY,
		// so we do it here explicitly - guarded with a SHOW INDEX probe so the
		// call is a no-op on fresh installs / already-migrated sites.
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- schema probe on our own table, no user input.
		$has_uq = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM information_schema.STATISTICS WHERE table_schema = DATABASE() AND table_name = %s AND index_name = %s", $table, 'uq_contest_email' ) );
		if ( $has_uq > 0 ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- one-shot activation-time migration : downgrades the legacy uq_contest_email UNIQUE index to a regular KEY (dbDelta cannot express a UNIQUE→KEY downgrade). Table name from $wpdb->prefix + literal suffix, no user input.
			$wpdb->query( "ALTER TABLE {$table} DROP INDEX uq_contest_email" );
		}

		$sql = "CREATE TABLE $table (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			contest_id BIGINT UNSIGNED NOT NULL,
			firstname VARCHAR(120) NOT NULL DEFAULT '',
			lastname VARCHAR(120) NOT NULL DEFAULT '',
			email VARCHAR(191) NOT NULL,
			phone VARCHAR(50) NOT NULL DEFAULT '',
			address VARCHAR(191) NOT NULL DEFAULT '',
			npa VARCHAR(20) NOT NULL DEFAULT '',
			city VARCHAR(120) NOT NULL DEFAULT '',
			country CHAR(2) NOT NULL DEFAULT '',
			question TEXT NULL,
			custom_fields LONGTEXT NULL,
			marketing_consent TINYINT(1) NOT NULL DEFAULT 0,
			terms_accepted_at DATETIME NULL DEFAULT NULL,
			winner_rank INT UNSIGNED NULL DEFAULT NULL,
			lang CHAR(2) NOT NULL DEFAULT 'fr',
			source_ip VARCHAR(45) NOT NULL DEFAULT '',
			user_agent VARCHAR(255) NOT NULL DEFAULT '',
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY idx_contest_email (contest_id, email),
			KEY idx_contest_created (contest_id, created_at),
			KEY idx_contest_winner (contest_id, winner_rank)
		) $charset;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}
}

<?php
namespace Pay4All\Win\Admin\Entries;

use Pay4All\Win\Admin\Settings\Schema;
use Pay4All\Win\Domain\Contest;
use Pay4All\Win\Domain\Entry;
use Pay4All\Win\PostTypes;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Admin sub-page listing every entry of a single contest.
 *
 * Registered as a hidden submenu (parent = null) : reached from the
 * « Entries » row action / column button on the contest list, never from
 * the sidebar. The URL always carries `?contest=<post_id>`.
 */
final class Page {

	public const SLUG         = 'pay4all-win-entries';
	public const NONCE_ACTION = 'pay4all_win_draw';
	public const NONCE_FIELD  = 'pay4all_win_draw_nonce';

	public static function register() : void {
		add_action( 'admin_menu',       [ self::class, 'register_submenu' ] );
		add_filter( 'post_row_actions', [ self::class, 'row_action' ], 10, 2 );
		add_action( 'admin_post_pay4all_win_draw', [ Draw::class, 'handle' ] );
		add_action( 'admin_post_pay4all_win_delete_entry', [ self::class, 'handle_delete_entry' ] );
	}

	public static function register_submenu() : void {
		add_submenu_page(
			'', // hidden (no parent slug)
			esc_html__( 'Contest entries', 'pay4all-win' ),
			esc_html__( 'Contest entries', 'pay4all-win' ),
			'manage_options',
			self::SLUG,
			[ self::class, 'render' ]
		);
	}

	/**
	 * Adds an « Entries » row action on the contest CPT list so admins
	 * can jump straight to this screen from the list without having to
	 * enter the editor first.
	 *
	 * @param array<string,string> $actions
	 */
	public static function row_action( array $actions, \WP_Post $post ) : array {
		if ( $post->post_type !== PostTypes::CONTEST ) { return $actions; }
		if ( ! current_user_can( 'edit_post', $post->ID ) ) { return $actions; }

		$entries_url = add_query_arg(
			[ 'page' => self::SLUG, 'contest' => (int) $post->ID ],
			admin_url( 'admin.php' )
		);
		// Single row action opens the entries screen ; the draw panel is
		// right at the top of that page so no scroll anchor is needed.
		$new = [
			'pay4all_win_entries' => sprintf(
				'<a href="%s">%s</a>',
				esc_url( $entries_url ),
				esc_html__( 'Entries & Draw winners', 'pay4all-win' )
			),
		];
		return array_merge( $new, $actions );
	}

	public static function render() : void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission.', 'pay4all-win' ) );
		}

		$contest_id = isset( $_GET['contest'] ) ? (int) $_GET['contest'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen.
		if ( $contest_id <= 0 || ! Contest::exists( $contest_id ) ) {
			echo '<div class="wrap"><h1>' . esc_html__( 'Contest not found.', 'pay4all-win' ) . '</h1></div>';
			return;
		}

		$contest       = get_post( $contest_id );
		$entries       = Entry::list_for_contest( $contest_id, 500, 0 );
		$total         = Entry::count_for_contest( $contest_id );
		$winners_count = Contest::winners_count( $contest_id );
		$drawn         = Contest::drawn( $contest_id );
		$status        = Contest::status( $contest_id );
		$csv_url       = add_query_arg(
			[
				'page'     => self::SLUG,
				'contest'  => $contest_id,
				'action'   => 'p4all_win_csv',
				'_wpnonce' => wp_create_nonce( 'pay4all_win_csv_' . $contest_id ),
			],
			admin_url( 'admin-post.php' )
		);

		// Field definitions + admin locale : the entries table renders one
		// column per configured field (except « terms » which has no stored
		// value), using the merchant-defined label in the current admin
		// language (with graceful fallbacks).
		$contest_fields = Contest::fields( $contest_id );
		$admin_lang     = self::current_admin_lang();
		$primary_lang   = Schema::primary_language();

		include P4ALL_WIN_PATH . 'templates/admin/entries.php';
	}

	/**
	 * Resolves a two-letter language code from the current admin locale
	 * (e.g. « fr_FR » → « fr »). Falls back to Schema::primary_language()
	 * when the locale is empty or the mapped code isn't in the contest's
	 * label set.
	 */
	private static function current_admin_lang() : string {
		$locale = function_exists( 'get_user_locale' ) ? get_user_locale() : get_locale();
		$locale = (string) $locale;
		$lang   = strtolower( substr( $locale, 0, 2 ) );
		return $lang !== '' ? $lang : Schema::primary_language();
	}

	public static function handle_delete_entry() : void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission.', 'pay4all-win' ) );
		}
		$contest_id = isset( $_POST['contest'] ) ? (int) $_POST['contest'] : 0;
		$entry_id   = isset( $_POST['entry'] )   ? (int) $_POST['entry']   : 0;
		check_admin_referer( 'pay4all_win_delete_entry_' . $entry_id );

		if ( $contest_id > 0 && $entry_id > 0 ) {
			Entry::delete( $contest_id, $entry_id );
		}

		wp_safe_redirect( add_query_arg(
			[ 'page' => self::SLUG, 'contest' => $contest_id, 'deleted' => 1 ],
			admin_url( 'admin.php' )
		) );
		exit;
	}
}

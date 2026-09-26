<?php
namespace Pay4All\Win\Admin;

use Pay4All\Win\PostTypes;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Enqueues admin CSS + JS, but only on Pay4All WIN screens so we don't
 * bloat unrelated wp-admin pages.
 */
final class Assets {

	public static function register() : void {
		add_action( 'admin_enqueue_scripts', [ self::class, 'enqueue' ] );
	}

	public static function enqueue( $hook ) : void {
		if ( ! self::is_plugin_screen( (string) $hook ) ) {
			return;
		}
		wp_enqueue_style(
			'pay4all-win-admin',
			P4ALL_WIN_URL . 'assets/css/admin.css',
			[ 'dashicons' ],
			self::asset_version( 'assets/css/admin.css' )
		);
		// jquery-ui-sortable ships with WP core, no external dep.
		wp_enqueue_script(
			'pay4all-win-admin',
			P4ALL_WIN_URL . 'assets/js/admin.js',
			[ 'jquery', 'jquery-ui-sortable' ],
			self::asset_version( 'assets/js/admin.js' ),
			true
		);
		// QR-preview refresh config : the admin JS calls back to
		// QrRenderer::handle_ajax() (nonce + edit_posts) to swap the SVG
		// live when the merchant flips the language selector. Zero
		// external service, everything stays on-site.
		wp_localize_script( 'pay4all-win-admin', 'PAY4ALL_WIN_ADMIN', [
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'qr'     => [
				'action' => \Pay4All\Win\Lib\QrRenderer::AJAX_ACTION,
				'nonce'  => wp_create_nonce( \Pay4All\Win\Lib\QrRenderer::NONCE ),
			],
			// Label templates used by the field builder JS when it swaps a
			// row's per-language <input> for a <textarea> (or back) as the
			// merchant flips the type dropdown between « html » and any
			// other type. Kept server-side so the strings go through the
			// same .po/.mo pipeline as the rest of the plugin.
			'i18n'   => [
				/* translators: %s = language code (fr/de/it/en). */
				'labelText' => __( 'Label (%s)', 'pay4all-win' ),
				/* translators: %s = language code (fr/de/it/en). */
				'labelHtml' => __( 'HTML (%s)', 'pay4all-win' ),
			],
		] );
	}

	/**
	 * Cache-busting version for an admin asset : the file's own mtime,
	 * falling back to the plugin version when the file can't be stat'ed.
	 *
	 * The plugin version alone is not enough : a CSS or JS fix shipped
	 * without a version bump keeps the exact same `?ver=` value, so every
	 * browser happily serves the stale copy and the fix looks like it did
	 * nothing. Keying on the mtime means editing the file is enough, which
	 * also leaves the version number free for release management.
	 */
	private static function asset_version( string $relative_path ) : string {
		$mtime = @filemtime( P4ALL_WIN_PATH . $relative_path );
		return $mtime ? (string) $mtime : P4ALL_WIN_VERSION;
	}

	private static function is_plugin_screen( string $hook ) : bool {
		if ( strpos( $hook, 'pay4all-win' ) !== false ) {
			return true;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen instanceof \WP_Screen && $screen->post_type === PostTypes::CONTEST;
	}
}

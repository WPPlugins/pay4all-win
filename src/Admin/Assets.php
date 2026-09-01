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
			P4ALL_WIN_VERSION
		);
		// jquery-ui-sortable ships with WP core, no external dep.
		wp_enqueue_script(
			'pay4all-win-admin',
			P4ALL_WIN_URL . 'assets/js/admin.js',
			[ 'jquery', 'jquery-ui-sortable' ],
			P4ALL_WIN_VERSION,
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
		] );
	}

	private static function is_plugin_screen( string $hook ) : bool {
		if ( strpos( $hook, 'pay4all-win' ) !== false ) {
			return true;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen instanceof \WP_Screen && $screen->post_type === PostTypes::CONTEST;
	}
}

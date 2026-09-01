<?php
namespace Pay4All\Win\Frontend;

use Pay4All\Win\Admin\Settings\Schema;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Registers the front-end CSS/JS handles. They are only enqueued when a
 * page actually renders a contest shortcode or when the standalone
 * endpoint is being served (see the shortcode + endpoint classes).
 */
final class Assets {

	public const HANDLE_CSS = 'pay4all-win-frontend';
	public const HANDLE_JS  = 'pay4all-win-frontend';

	public static function register() : void {
		add_action( 'wp_enqueue_scripts', [ self::class, 'do_register' ] );
	}

	public static function do_register() : void {
		wp_register_style(
			self::HANDLE_CSS,
			P4ALL_WIN_URL . 'assets/css/frontend.css',
			[],
			P4ALL_WIN_VERSION
		);
		wp_register_script(
			self::HANDLE_JS,
			P4ALL_WIN_URL . 'assets/js/frontend.js',
			[],
			P4ALL_WIN_VERSION,
			true
		);
	}

	public static function enqueue() : void {
		if ( ! wp_style_is( self::HANDLE_CSS, 'registered' ) ) {
			self::do_register();
		}
		wp_enqueue_style( self::HANDLE_CSS );

		// Inline the merchant's Settings colours as CSS variables so the
		// form title / description / labels always follow the palette
		// configured under Pay4All WIN > Settings > General.
		$text = self::sanitize_hex_or_default( (string) Schema::get( 'default_page_text', '#222222' ), '#222222' );
		wp_add_inline_style(
			self::HANDLE_CSS,
			'.pay4all-win-form-wrap{--pay4all-win-text:' . $text . ';}'
		);

		wp_enqueue_script( self::HANDLE_JS );
		wp_localize_script( self::HANDLE_JS, 'PAY4ALL_WIN', [
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'i18n'    => [
				'sending' => __( 'Sending...', 'pay4all-win' ),
				'network' => __( 'Network error. Please try again.', 'pay4all-win' ),
				'ok'      => __( 'Thank you! Your entry has been recorded.', 'pay4all-win' ),
			],
		] );
	}

	/** Accept only #RRGGBB ; fallback otherwise. Used before echoing into CSS. */
	private static function sanitize_hex_or_default( string $value, string $fallback ) : string {
		return preg_match( '/^#[0-9a-fA-F]{6}$/', $value ) ? strtolower( $value ) : $fallback;
	}
}

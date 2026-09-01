<?php
namespace Pay4All\Win\Admin\Settings;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Settings screen. Tabs :
 *   - General : notification e-mail + default colours + uninstall data toggle
 *   - Languages : only when Pay4All Shop is absent (see Schema::show_languages_tab())
 */
final class Page {

	public const NONCE_ACTION = 'pay4all_win_settings_save';
	public const NONCE_FIELD  = 'pay4all_win_settings_nonce';

	public static function register() : void {
		add_action( 'admin_post_pay4all_win_save_settings', [ self::class, 'handle_save' ] );
	}

	public static function render() : void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission.', 'pay4all-win' ) );
		}
		$settings                  = Schema::all();
		$show_languages_tab        = Schema::show_languages_tab();
		$supported_languages_all   = [ 'fr', 'de', 'it', 'en' ];
		include P4ALL_WIN_PATH . 'templates/admin/settings.php';
	}

	public static function handle_save() : void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission.', 'pay4all-win' ) );
		}
		check_admin_referer( self::NONCE_ACTION, self::NONCE_FIELD );

		// General.
		$notify = isset( $_POST['notify_email'] )
			? sanitize_email( wp_unslash( (string) $_POST['notify_email'] ) )
			: '';

		// Sanitize $_POST first via sanitize_text_field() so Plugin Check
		// sees a proper sanitize pass ; sanitize_hex() then whitelists the
		// value to a strict #RRGGBB pattern (or the fallback).
		$button_bg_raw = isset( $_POST['default_button_bg'] )
			? sanitize_text_field( wp_unslash( (string) $_POST['default_button_bg'] ) ) : '';
		$button_tx_raw = isset( $_POST['default_button_text'] )
			? sanitize_text_field( wp_unslash( (string) $_POST['default_button_text'] ) ) : '';
		$page_bg_raw   = isset( $_POST['default_page_bg'] )
			? sanitize_text_field( wp_unslash( (string) $_POST['default_page_bg'] ) ) : '';
		$page_tx_raw   = isset( $_POST['default_page_text'] )
			? sanitize_text_field( wp_unslash( (string) $_POST['default_page_text'] ) ) : '';

		$button_bg = self::sanitize_hex( $button_bg_raw, '#0d6efd' );
		$button_tx = self::sanitize_hex( $button_tx_raw, '#ffffff' );
		$page_bg   = self::sanitize_hex( $page_bg_raw,   '#ffffff' );
		$page_tx   = self::sanitize_hex( $page_tx_raw,   '#222222' );

		$uninstall = ! empty( $_POST['uninstall_delete_data'] );

		$update = [
			'notify_email'          => $notify,
			'default_button_bg'     => $button_bg,
			'default_button_text'   => $button_tx,
			'default_page_bg'       => $page_bg,
			'default_page_text'     => $page_tx,
			'uninstall_delete_data' => $uninstall,
		];

		// Languages tab : only editable when Pay4All Shop is absent.
		if ( Schema::show_languages_tab() ) {
			$supported = [];
			if ( isset( $_POST['supported_languages'] ) && is_array( $_POST['supported_languages'] ) ) {
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each element is sanitized inside the loop via sanitize_key().
				$raw_langs = array_map( 'strval', (array) wp_unslash( $_POST['supported_languages'] ) );
				foreach ( $raw_langs as $code ) {
					$code = sanitize_key( $code );
					if ( in_array( $code, [ 'fr', 'de', 'it', 'en' ], true ) ) {
						$supported[] = $code;
					}
				}
			}
			if ( empty( $supported ) ) {
				$supported = [ 'fr' ];
			}
			$primary = isset( $_POST['primary_language'] )
				? sanitize_key( wp_unslash( (string) $_POST['primary_language'] ) ) : 'fr';
			if ( ! in_array( $primary, $supported, true ) ) {
				$primary = $supported[0];
			}
			$update['supported_languages'] = $supported;
			$update['primary_language']    = $primary;
		}

		Schema::update( $update );

		wp_safe_redirect( add_query_arg(
			[ 'page' => \Pay4All\Win\Admin\Menu::SLUG_SETTINGS, 'updated' => 1 ],
			admin_url( 'admin.php' )
		) );
		exit;
	}

	private static function sanitize_hex( string $value, string $fallback ) : string {
		$value = trim( $value );
		if ( preg_match( '/^#[0-9a-fA-F]{6}$/', $value ) ) {
			return strtolower( $value );
		}
		return $fallback;
	}
}

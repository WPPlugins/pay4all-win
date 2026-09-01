<?php
namespace Pay4All\Win\Admin\Settings;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Single source of truth for all Pay4All WIN settings kept as one array
 * stored under `pay4all_win_settings`.
 *
 * Language resolution rule (per merchant request) :
 *   - If Pay4All Shop is installed, read `\Pay4All\Form\Admin\Settings\Schema::supported_languages()`.
 *     The list of tabs shown in the contest editor mirrors the shop's.
 *   - Otherwise, fall back to the plugin's own `supported_languages` array
 *     (settable from the Languages tab of the Settings page).
 *
 * Storing everything in one option keeps the settings screen simple : one
 * `update_option()` call per submit + one `get_option()` per boot.
 */
final class Schema {

	public const OPTION_KEY = 'pay4all_win_settings';

	/** @return array<string,mixed> */
	public static function defaults() : array {
		return [
			// Notification e-mail : gets the « new entry » message. Empty
			// disables the admin notification entirely.
			'notify_email'          => (string) get_option( 'admin_email', '' ),

			// Standalone Languages tab (only used when Pay4All Shop is
			// absent). The primary language is used as the fallback for any
			// missing translation in the contest editor.
			'supported_languages'   => [ 'fr', 'de', 'it', 'en' ],
			'primary_language'      => 'fr',

			// Default look-and-feel for new contests (each contest can then
			// override these from its own editor).
			'default_button_bg'     => '#0d6efd',
			'default_button_text'   => '#ffffff',
			'default_page_bg'       => '#ffffff',
			'default_page_text'     => '#222222',

			// GDPR : if enabled, the uninstall.php file will DROP the
			// entries table + delete every contest post + delete options.
			// Off by default so a stray « Delete plugin » never wipes data.
			'uninstall_delete_data' => false,
		];
	}

	/** @return array<string,mixed> */
	public static function all() : array {
		$stored = get_option( self::OPTION_KEY, [] );
		if ( ! is_array( $stored ) ) { $stored = []; }
		return array_merge( self::defaults(), $stored );
	}

	public static function get( string $key, $fallback = null ) {
		$all = self::all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : $fallback;
	}

	public static function update( array $partial ) : void {
		$current = self::all();
		update_option( self::OPTION_KEY, array_merge( $current, $partial ) );
	}

	/**
	 * Resolves the list of language codes to display in the contest editor.
	 * Deferred to Pay4All Shop when available so a single language toggle
	 * governs both plugins.
	 *
	 * @return string[]  Two-letter locale codes (fr, de, it, en, ...).
	 */
	public static function supported_languages() : array {
		if ( class_exists( '\\Pay4All\\Form\\Admin\\Settings\\Schema' )
			&& method_exists( '\\Pay4All\\Form\\Admin\\Settings\\Schema', 'supported_languages' ) ) {
			$shop = call_user_func( [ '\\Pay4All\\Form\\Admin\\Settings\\Schema', 'supported_languages' ] );
			if ( is_array( $shop ) && ! empty( $shop ) ) {
				return array_values( array_map( 'strval', $shop ) );
			}
		}
		$own = self::get( 'supported_languages', [ 'fr', 'de', 'it', 'en' ] );
		if ( ! is_array( $own ) || empty( $own ) ) { $own = [ 'fr', 'de', 'it', 'en' ]; }
		return array_values( array_map( 'strval', $own ) );
	}

	public static function primary_language() : string {
		if ( class_exists( '\\Pay4All\\Form\\Admin\\Settings\\Schema' )
			&& method_exists( '\\Pay4All\\Form\\Admin\\Settings\\Schema', 'primary_language' ) ) {
			$shop = (string) call_user_func( [ '\\Pay4All\\Form\\Admin\\Settings\\Schema', 'primary_language' ] );
			if ( $shop !== '' ) { return $shop; }
		}
		$own = (string) self::get( 'primary_language', 'fr' );
		return $own !== '' ? $own : 'fr';
	}

	/**
	 * True when the Languages tab of the Settings page should be shown to
	 * the merchant. We hide it as soon as Pay4All Shop is installed so the
	 * shop stays the single source of truth.
	 */
	public static function show_languages_tab() : bool {
		return ! class_exists( '\\Pay4All\\Form\\Admin\\Settings\\Schema' );
	}
}

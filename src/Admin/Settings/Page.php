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
		add_action( 'admin_post_pay4all_win_save_settings',    [ self::class, 'handle_save' ] );
		add_action( 'admin_post_pay4all_win_send_test_email',  [ self::class, 'handle_test_email' ] );
	}

	/**
	 * Sends a synthetic-context test copy of a template and bounces the
	 * admin back to Settings > E-mails with a transient-backed flash.
	 * Mirrors pay4all-form's test-send flow (same UX, same handler shape)
	 * so a merchant familiar with one plugin recognises the other.
	 */
	public static function handle_test_email() : void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission.', 'pay4all-win' ) );
		}
		check_admin_referer( 'pay4all_win_send_test_email', '_p4all_win_test_email_nonce' );

		$type = isset( $_POST['type'] )      ? sanitize_key( wp_unslash( (string) $_POST['type'] ) )       : '';
		$to   = isset( $_POST['recipient'] ) ? sanitize_email( wp_unslash( (string) $_POST['recipient'] ) ) : '';

		$known_kinds = [];
		foreach ( \Pay4All\Win\Services\Mailer::kinds_for_admin() as $k ) { $known_kinds[] = (string) $k['kind']; }

		$success = false;
		$reason  = '';
		if ( ! is_email( $to ) ) {
			$reason = __( 'Invalid recipient e-mail address.', 'pay4all-win' );
		} elseif ( ! in_array( $type, $known_kinds, true ) ) {
			$reason = __( 'Unknown template.', 'pay4all-win' );
		} else {
			$success = \Pay4All\Win\Services\Mailer::send_test( $type, $to );
			if ( ! $success ) {
				$reason = __( 'The server could not send the e-mail. Check your SMTP / mail server configuration.', 'pay4all-win' );
			}
		}

		set_transient(
			'pay4all_win_test_email_result_' . get_current_user_id(),
			[ 'ok' => (bool) $success, 'type' => $type, 'to' => $to, 'reason' => $reason ],
			60
		);
		wp_safe_redirect( add_query_arg(
			[ 'page' => \Pay4All\Win\Admin\Menu::SLUG_SETTINGS, 'tab' => 'emails' ],
			admin_url( 'admin.php' )
		) );
		exit;
	}

	public static function render() : void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission.', 'pay4all-win' ) );
		}
		$settings                = Schema::all();
		$show_languages_tab      = Schema::show_languages_tab();
		$supported_languages_all = [ 'fr', 'de', 'it', 'en', 'es' ];
		// Merchant-facing metadata about each transactional template
		// (which kinds exist, per-kind placeholders, description) plus
		// the list of languages the E-mails tab must offer a form for.
		$email_kinds             = \Pay4All\Win\Services\Mailer::kinds_for_admin();
		$email_languages         = Schema::supported_languages();
		$email_primary_language  = Schema::primary_language();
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

		// Results-broadcast throttle (cron spooler for the « notify all
		// participants » draw option). Ceiling at 500 / batch and 1440
		// minutes (= 24h) so a fat-finger can't stall the queue forever.
		$batch_size  = isset( $_POST['results_batch_size'] )
			? max( 1, min( 500,  (int) $_POST['results_batch_size']  ) )
			: 20;
		$batch_delay = isset( $_POST['results_batch_delay'] )
			? max( 1, min( 1440, (int) $_POST['results_batch_delay'] ) )
			: 15;

		$update = [
			'notify_email'          => $notify,
			'default_button_bg'     => $button_bg,
			'default_button_text'   => $button_tx,
			'default_page_bg'       => $page_bg,
			'default_page_text'     => $page_tx,
			'uninstall_delete_data' => $uninstall,
			'results_batch_size'    => $batch_size,
			'results_batch_delay'   => $batch_delay,
		];

		// Languages tab : only editable when Pay4All Shop is absent.
		if ( Schema::show_languages_tab() ) {
			$supported = [];
			if ( isset( $_POST['supported_languages'] ) && is_array( $_POST['supported_languages'] ) ) {
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each element is sanitized inside the loop via sanitize_key().
				$raw_langs = array_map( 'strval', (array) wp_unslash( $_POST['supported_languages'] ) );
				foreach ( $raw_langs as $code ) {
					$code = sanitize_key( $code );
					if ( in_array( $code, [ 'fr', 'de', 'it', 'en', 'es' ], true ) ) {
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

		// E-mails tab : merchant overrides per kind × language. Only kinds
		// exposed by Mailer::kinds_for_admin() and only supported languages
		// are accepted, so a hand-crafted POST can't inject arbitrary keys.
		if ( isset( $_POST['emails'] ) && is_array( $_POST['emails'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each subject / body is sanitized inside the loop below (sanitize_text_field / wp_kses_post).
			$raw_emails = wp_unslash( $_POST['emails'] );
			$allowed_kinds = [];
			foreach ( \Pay4All\Win\Services\Mailer::kinds_for_admin() as $k ) {
				$allowed_kinds[] = (string) $k['kind'];
			}
			$allowed_langs = Schema::supported_languages();

			$templates = [];
			foreach ( $raw_emails as $kind => $per_lang ) {
				$kind = sanitize_key( (string) $kind );
				if ( ! in_array( $kind, $allowed_kinds, true ) || ! is_array( $per_lang ) ) { continue; }
				foreach ( $per_lang as $lang => $bag ) {
					$lang = sanitize_key( (string) $lang );
					if ( ! in_array( $lang, $allowed_langs, true ) || ! is_array( $bag ) ) { continue; }
					$subj = isset( $bag['subject'] ) ? sanitize_text_field( (string) $bag['subject'] ) : '';
					$body = isset( $bag['body'] )    ? wp_kses_post( (string) $bag['body'] )          : '';
					// Store only when at least one of the two is non-empty ;
					// avoids piling up ghost rows for languages the merchant
					// scrolled past without touching.
					if ( $subj !== '' || $body !== '' ) {
						$templates[ $kind ][ $lang ] = [ 'subject' => $subj, 'body' => $body ];
					}
				}
			}
			$update['email_templates'] = $templates;
		}

		Schema::update( $update );

		$active_tab = isset( $_POST['active_tab'] ) ? sanitize_key( wp_unslash( (string) $_POST['active_tab'] ) ) : '';
		$allowed_tabs = [ 'general', 'languages', 'emails' ];
		if ( ! in_array( $active_tab, $allowed_tabs, true ) ) { $active_tab = 'general'; }

		wp_safe_redirect( add_query_arg(
			[
				'page'    => \Pay4All\Win\Admin\Menu::SLUG_SETTINGS,
				'tab'     => $active_tab,
				'updated' => 1,
			],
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

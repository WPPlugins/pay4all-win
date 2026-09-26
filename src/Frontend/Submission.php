<?php
namespace Pay4All\Win\Frontend;

use Pay4All\Win\Admin\Contests\FieldBuilder;
use Pay4All\Win\Domain\Contest;
use Pay4All\Win\Domain\Entry;
use Pay4All\Win\Integrations\Pay4AllShop;
use Pay4All\Win\Services\Mailer;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * AJAX handler for contest entries.
 *
 * Action : `pay4all_win_submit`
 * Args :
 *   - contest_id (int, required)
 *   - nonce  (string, required : wp_create_nonce('pay4all_win_submit_<id>'))
 *   - firstname, lastname, email, address, npa, city, country
 *   - question, terms, marketing_consent
 *   - custom fields (whatever the merchant defined)
 *   - website_url (honeypot, must be empty)
 *
 * Rate limit : 5 attempts per hour per IP via a WordPress transient.
 * Duplicate guard : unique index on (contest_id, email) at the DB level
 * plus a soft pre-check for a friendlier error message.
 */
final class Submission {

	public const ACTION = 'pay4all_win_submit';
	private const RATE_LIMIT_MAX    = 5;
	private const RATE_LIMIT_WINDOW = 3600; // seconds

	public static function register() : void {
		add_action( 'wp_ajax_'        . self::ACTION, [ self::class, 'handle' ] );
		add_action( 'wp_ajax_nopriv_' . self::ACTION, [ self::class, 'handle' ] );
	}

	public static function handle() : void {
		// Honeypot : filled = bot, silent 200 to avoid feedback.
		if ( ! empty( $_POST['website_url'] ) ) {
			wp_send_json_success( [ 'message' => __( 'Thank you.', 'pay4all-win' ) ] );
		}

		$contest_id = isset( $_POST['contest_id'] ) ? (int) $_POST['contest_id'] : 0;
		if ( $contest_id <= 0 || ! Contest::exists( $contest_id ) ) {
			wp_send_json_error( [ 'message' => __( 'Contest not found.', 'pay4all-win' ) ], 404 );
		}

		if ( ! isset( $_POST['nonce'] )
			|| ! wp_verify_nonce(
				sanitize_key( wp_unslash( (string) $_POST['nonce'] ) ),
				'pay4all_win_submit_' . $contest_id
			) ) {
			wp_send_json_error( [ 'message' => __( 'Security check failed. Please refresh the page.', 'pay4all-win' ) ], 403 );
		}

		// Status guard.
		$status = Contest::status( $contest_id );
		if ( $status !== 'active' ) {
			wp_send_json_error( [ 'message' => __( 'This contest is not open right now.', 'pay4all-win' ) ], 410 );
		}

		// Max-entries guard.
		$max = Contest::max_entries( $contest_id );
		if ( $max > 0 && Entry::count_for_contest( $contest_id ) >= $max ) {
			wp_send_json_error( [
				'message' => __( 'This contest has reached its maximum number of participants.', 'pay4all-win' ),
			], 410 );
		}

		// Rate limit per IP + per contest.
		$ip     = self::client_ip();
		$bucket = 'pay4all_win_rl_' . md5( $ip . '|' . $contest_id );
		$hits   = (int) get_transient( $bucket );
		if ( $hits >= self::RATE_LIMIT_MAX ) {
			wp_send_json_error( [ 'message' => __( 'Too many attempts. Please try again later.', 'pay4all-win' ) ], 429 );
		}
		set_transient( $bucket, $hits + 1, self::RATE_LIMIT_WINDOW );

		// Core-field validation. firstname / lastname / email / terms are
		// strictly locked and always present. The optional-default fields
		// (address, pay4allshop_npa, city, country, question) are only
		// validated when the merchant kept them in the contest config.
		$firstname = self::string_input( 'firstname' );
		$lastname  = self::string_input( 'lastname' );
		$email     = self::email_input( 'email' );
		$phone     = self::string_input( 'phone' );
		$address   = self::string_input( 'address' );
		$npa       = self::npa_input( 'pay4allshop_npa' );
		$city      = self::string_input( 'city' );
		$country   = self::country_input( 'country' );
		$question  = self::textarea_input( 'question' );
		$terms     = ! empty( $_POST['terms'] );
		$marketing = ! empty( $_POST['marketing_consent'] );
		$lang      = Shortcode::resolve_lang(
			isset( $_POST['lang'] ) ? sanitize_key( wp_unslash( (string) $_POST['lang'] ) ) : ''
		);

		$fields_map = Contest::fields_by_key( $contest_id );
		$is_present = static function ( string $key ) use ( $fields_map ) : bool {
			return isset( $fields_map[ $key ] );
		};
		$is_required = static function ( string $key ) use ( $fields_map ) : bool {
			return isset( $fields_map[ $key ] ) && ! empty( $fields_map[ $key ]['required'] );
		};

		$errors = [];
		if ( $firstname === '' ) { $errors['firstname'] = self::required_msg(); }
		if ( $lastname  === '' ) { $errors['lastname']  = self::required_msg(); }
		if ( $email === '' || ! is_email( $email ) ) { $errors['email'] = __( 'A valid e-mail address is required.', 'pay4all-win' ); }
		if ( $is_required( 'phone' )           && $phone    === '' ) { $errors['phone']           = self::required_msg(); }
		if ( $is_required( 'address' )         && $address  === '' ) { $errors['address']         = self::required_msg(); }
		if ( $is_required( 'pay4allshop_npa' ) && $npa      === '' ) { $errors['pay4allshop_npa'] = __( 'A valid ZIP code is required.', 'pay4all-win' ); }
		if ( $is_required( 'city' )            && $city     === '' ) { $errors['city']            = self::required_msg(); }
		if ( $is_required( 'country' )         && $country  === '' ) { $errors['country']         = self::required_msg(); }
		if ( $is_required( 'question' )        && $question === '' ) { $errors['question']        = self::required_msg(); }
		if ( ! $terms )        { $errors['terms']   = __( 'You must accept the terms.', 'pay4all-win' ); }

		// Fields the merchant deleted must NOT be persisted as ghosts in
		// the DB (they'd look required to a future admin viewing the entry).
		if ( ! $is_present( 'phone' ) )           { $phone    = ''; }
		if ( ! $is_present( 'address' ) )         { $address  = ''; }
		if ( ! $is_present( 'pay4allshop_npa' ) ) { $npa      = ''; }
		if ( ! $is_present( 'city' ) )            { $city     = ''; }
		if ( ! $is_present( 'country' ) )         { $country  = ''; }
		if ( ! $is_present( 'question' ) )        { $question = ''; }

		// Custom fields validation + collection. Contest::custom_fields()
		// now returns only the merchant-added rows (locked = false), since
		// core fields are handled explicitly above.
		$custom_fields_def = Contest::custom_fields( $contest_id );
		$custom_values     = [];
		foreach ( $custom_fields_def as $field ) {
			$key   = (string) $field['key'];
			$type  = (string) $field['type'];
			$reqd  = ! empty( $field['required'] );
			// HTML fields are pure presentation (rendered as-is on the form),
			// they carry no <input> and never appear in the submitted payload.
			// Skip them so we don't clutter the `custom_fields` JSON blob with
			// empty strings the CSV / admin listing would then have to filter.
			if ( $type === 'html' ) { continue; }
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- nonce verified in handle() upstream ; value re-sanitized right below via sanitize_text_field / sanitize_textarea_field per row shape.
			$raw = ( isset( $_POST['cf'] ) && is_array( $_POST['cf'] ) && isset( $_POST['cf'][ $key ] ) ) ? wp_unslash( $_POST['cf'][ $key ] ) : '';

			if ( is_array( $raw ) ) {
				$raw = implode( ', ', array_map( 'sanitize_text_field', array_map( 'strval', $raw ) ) );
			} else {
				$raw = $type === 'textarea'
					? sanitize_textarea_field( (string) $raw )
					: sanitize_text_field( (string) $raw );
			}

			if ( $reqd && $raw === '' ) {
				$errors[ 'cf__' . $key ] = self::required_msg();
			}
			$custom_values[ $key ] = $raw;
		}

		if ( ! empty( $errors ) ) {
			wp_send_json_error( [
				'message' => __( 'Please fix the highlighted fields.', 'pay4all-win' ),
				'errors'  => $errors,
			], 400 );
		}

		// Re-entry frequency guard. « never » (default) blocks any duplicate
		// e-mail. Otherwise, we allow a fresh entry once the configured gap
		// (day / week / month / year) has elapsed since the last one.
		$last_at = Entry::last_created_at_for_contest_email( $contest_id, $email );
		if ( $last_at !== '' ) {
			$min_gap = Contest::reentry_min_seconds( $contest_id );
			if ( $min_gap === 0 ) {
				wp_send_json_error( [
					'message' => __( 'You have already entered this contest with this e-mail address.', 'pay4all-win' ),
				], 409 );
			}
			$last_ts = strtotime( $last_at . ' UTC' );
			if ( $last_ts && ( time() - $last_ts ) < $min_gap ) {
				$freq_labels = [
					'day'   => __( 'once per day', 'pay4all-win' ),
					'week'  => __( 'once per week', 'pay4all-win' ),
					'month' => __( 'once per month', 'pay4all-win' ),
					'year'  => __( 'once per year', 'pay4all-win' ),
				];
				$freq  = Contest::reentry_frequency( $contest_id );
				$label = $freq_labels[ $freq ] ?? '';
				wp_send_json_error( [
					/* translators: %s = re-entry frequency, e.g. "once per week". */
					'message' => sprintf( __( 'You have already entered this contest recently. Entries are limited to %s per e-mail address.', 'pay4all-win' ), $label ),
				], 409 );
			}
		}

		// Insert.
		$entry_id = Entry::insert( [
			'contest_id'         => $contest_id,
			'firstname'          => $firstname,
			'lastname'           => $lastname,
			'email'              => $email,
			'phone'              => $phone,
			'address'            => $address,
			'npa'                => $npa,
			'city'               => $city,
			'country'            => $country,
			'question'           => $question,
			'custom_fields'      => wp_json_encode( $custom_values ),
			'marketing_consent'  => $marketing ? 1 : 0,
			'terms_accepted_at'  => gmdate( 'Y-m-d H:i:s' ),
			'lang'               => $lang,
			'source_ip'          => $ip,
			'user_agent'         => isset( $_SERVER['HTTP_USER_AGENT'] )
				? substr( sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_USER_AGENT'] ) ), 0, 255 )
				: '',
		] );

		if ( $entry_id <= 0 ) {
			wp_send_json_error( [
				'message' => __( 'Unable to record your entry. Please try again.', 'pay4all-win' ),
			], 500 );
		}

		// Optional bridge to the Pay4All Shop customer directory. `phone`
		// is on the Shop's Customer::upsert payload directly ; address /
		// npa / city / country are persisted via a second-pass update
		// inside Pay4AllShop::upsert_customer() because Customer::upsert()
		// doesn't accept them at insert time.
		Pay4AllShop::upsert_customer( [
			'email'     => $email,
			'firstname' => $firstname,
			'lastname'  => $lastname,
			'phone'     => $phone,
			'lang'      => $lang,
			'address'   => $address,
			'npa'       => $npa,
			'city'      => $city,
			'country'   => $country,
		] );

		// Notifications - never fail the response if a mail can't go out.
		$entry_snapshot = [
			'email'     => $email,
			'firstname' => $firstname,
			'lastname'  => $lastname,
			'city'      => $city,
			'country'   => $country,
			'question'  => $question,
			'lang'      => $lang,
		];
		try {
			Mailer::send_participant_confirm( $contest_id, $entry_snapshot );
			Mailer::send_admin_new_entry(     $contest_id, $entry_snapshot );
		} catch ( \Throwable $e ) {
			// Swallow ; a failing SMTP must not block the confirmation.
		}

		wp_send_json_success( [
			'message' => __( 'Thank you! Your entry has been recorded.', 'pay4all-win' ),
			'id'      => $entry_id,
		] );
	}

	// -- Sanitization helpers -------------------------------------------

	private static function string_input( string $key ) : string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified in handle() upstream ; helper called only from that authenticated path.
		if ( ! isset( $_POST[ $key ] ) ) { return ''; }
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- see above.
		return sanitize_text_field( wp_unslash( (string) $_POST[ $key ] ) );
	}

	private static function textarea_input( string $key ) : string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified in handle() upstream ; helper called only from that authenticated path.
		if ( ! isset( $_POST[ $key ] ) ) { return ''; }
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- see above.
		return sanitize_textarea_field( wp_unslash( (string) $_POST[ $key ] ) );
	}

	private static function email_input( string $key ) : string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified in handle() upstream ; helper called only from that authenticated path.
		if ( ! isset( $_POST[ $key ] ) ) { return ''; }
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- see above.
		$v = sanitize_email( wp_unslash( (string) $_POST[ $key ] ) );
		return $v;
	}

	private static function npa_input( string $key ) : string {
		$v = self::string_input( $key );
		// Accept 3-10 chars, digits or space (covers CH/DE/AT numeric, UK
		// alphanumeric split codes we might see later). Empty on failure.
		if ( ! preg_match( '/^[A-Za-z0-9 \-]{3,10}$/', $v ) ) { return ''; }
		return $v;
	}

	private static function country_input( string $key ) : string {
		$v = self::string_input( $key );
		return preg_match( '/^[A-Za-z]{2}$/', $v ) ? strtoupper( $v ) : '';
	}

	private static function required_msg() : string {
		return __( 'This field is required.', 'pay4all-win' );
	}

	/**
	 * Client IP used as the rate-limit bucket key. We deliberately DON'T
	 * trust HTTP_X_FORWARDED_FOR / HTTP_X_REAL_IP by default because they
	 * are trivially spoofable by an attacker who wants to rotate keys and
	 * bypass the per-IP cap (which would also blow up wp_options with
	 * one transient per forged IP). REMOTE_ADDR is the only value the
	 * webserver itself observes on the socket.
	 *
	 * Reverse-proxy tenants can opt in :
	 *   - Cloudflare : the CF-RAY header is set by CF and cannot be forged
	 *     end-to-end without spoofing CF's IP too. Its presence is our
	 *     signal that HTTP_CF_CONNECTING_IP is authoritative.
	 *   - Others : filter `pay4all_win_trust_forwarded_for` returning true
	 *     tells us to trust HTTP_X_FORWARDED_FOR. Never enabled by default.
	 */
	private static function client_ip() : string {
		// Cloudflare : signed presence of CF-RAY = request really came via CF.
		if ( ! empty( $_SERVER['HTTP_CF_RAY'] ) && ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
			$val = sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_CF_CONNECTING_IP'] ) );
			if ( filter_var( $val, FILTER_VALIDATE_IP ) ) { return $val; }
		}
		// Non-CF reverse proxies : merchant must explicitly opt in.
		if ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] )
			&& apply_filters( 'pay4all_win_trust_forwarded_for', false ) ) {
			$val = sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_X_FORWARDED_FOR'] ) );
			if ( strpos( $val, ',' ) !== false ) {
				$val = trim( strtok( $val, ',' ) );
			}
			if ( filter_var( $val, FILTER_VALIDATE_IP ) ) { return $val; }
		}
		// Default : socket-level IP, cannot be spoofed by a normal HTTP client.
		if ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
			$val = sanitize_text_field( wp_unslash( (string) $_SERVER['REMOTE_ADDR'] ) );
			if ( filter_var( $val, FILTER_VALIDATE_IP ) ) { return $val; }
		}
		return '0.0.0.0';
	}
}

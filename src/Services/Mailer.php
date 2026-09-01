<?php
namespace Pay4All\Win\Services;

use Pay4All\Win\Admin\Settings\Schema;
use Pay4All\Win\Domain\Contest;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * All Pay4All WIN e-mail templates live here as plain PHP arrays. Kept
 * out of the DB (unlike pay4all-shop's email_templates) because contest
 * mails are transactional and small ; a merchant who needs deep
 * customisation can still hook `pay4all_win_mail_body` and
 * `pay4all_win_mail_subject`.
 */
final class Mailer {

	public const KIND_PARTICIPANT_CONFIRM = 'participant_confirm';
	public const KIND_ADMIN_NEW_ENTRY     = 'admin_new_entry';
	public const KIND_WINNER_NOTIFY       = 'winner_notify';
	public const KIND_RESULTS_BROADCAST   = 'results_broadcast';

	/**
	 * Sends the participant confirmation. Silently returns on missing
	 * e-mail. Reply-To is set to the site admin so a « Reply » lands in
	 * the merchant's inbox rather than in a black hole.
	 */
	public static function send_participant_confirm( int $contest_id, array $entry ) : bool {
		$to    = (string) ( $entry['email'] ?? '' );
		if ( $to === '' || ! is_email( $to ) ) { return false; }

		$lang  = self::pick_lang( (string) ( $entry['lang'] ?? '' ) );
		$title = Contest::title( $contest_id, $lang );

		$vars  = self::base_vars( $contest_id, $lang, $entry );
		$body  = self::body( self::KIND_PARTICIPANT_CONFIRM, $lang, $vars );
		$subj  = self::subject( self::KIND_PARTICIPANT_CONFIRM, $lang, [ 'title' => $title ] );

		return self::send( $to, $subj, $body, self::reply_to_admin() );
	}

	public static function send_admin_new_entry( int $contest_id, array $entry ) : bool {
		$to = trim( (string) Schema::get( 'notify_email', '' ) );
		if ( $to === '' || ! is_email( $to ) ) { return false; }

		$lang  = Schema::primary_language();
		$title = Contest::title( $contest_id, $lang );

		$vars  = self::base_vars( $contest_id, $lang, $entry );
		$body  = self::body( self::KIND_ADMIN_NEW_ENTRY, $lang, $vars );
		$subj  = self::subject( self::KIND_ADMIN_NEW_ENTRY, $lang, [ 'title' => $title ] );

		// Reply-To = the participant's e-mail so hitting Reply from the
		// admin's mailbox lands directly in the participant's inbox.
		return self::send( $to, $subj, $body, (string) ( $entry['email'] ?? '' ) );
	}

	public static function send_winner_notify( int $contest_id, array $entry ) : bool {
		$to = (string) ( $entry['email'] ?? '' );
		if ( $to === '' || ! is_email( $to ) ) { return false; }

		$lang  = self::pick_lang( (string) ( $entry['lang'] ?? '' ) );
		$title = Contest::title( $contest_id, $lang );

		$vars  = self::base_vars( $contest_id, $lang, $entry );
		$body  = self::body( self::KIND_WINNER_NOTIFY, $lang, $vars );
		$subj  = self::subject( self::KIND_WINNER_NOTIFY, $lang, [ 'title' => $title ] );

		return self::send( $to, $subj, $body, self::reply_to_admin() );
	}

	/**
	 * @param array<int,array<string,mixed>> $winners  Sanitised list used to render « Jean D., Marie B., ... »
	 */
	public static function send_results_broadcast( int $contest_id, array $entry, array $winners ) : bool {
		$to = (string) ( $entry['email'] ?? '' );
		if ( $to === '' || ! is_email( $to ) ) { return false; }

		$lang  = self::pick_lang( (string) ( $entry['lang'] ?? '' ) );
		$title = Contest::title( $contest_id, $lang );

		$vars  = self::base_vars( $contest_id, $lang, $entry );
		$vars['winners_list_html'] = self::winners_list_html( $winners );
		$body  = self::body( self::KIND_RESULTS_BROADCAST, $lang, $vars );
		$subj  = self::subject( self::KIND_RESULTS_BROADCAST, $lang, [ 'title' => $title ] );

		return self::send( $to, $subj, $body, self::reply_to_admin() );
	}

	// -- Templates ------------------------------------------------------

	/** @return string  HTML e-mail body */
	private static function body( string $kind, string $lang, array $vars ) : string {
		$templates = self::templates_body();
		$html = $templates[ $kind ][ $lang ] ?? $templates[ $kind ]['fr'] ?? '';

		$html = strtr( $html, self::placeholders( $vars ) );

		/**
		 * Filters the final HTML body just before send. Allows a merchant
		 * to tweak the template without editing plugin files.
		 *
		 * @param string $html
		 * @param string $kind
		 * @param string $lang
		 * @param array  $vars
		 */
		return (string) apply_filters( 'pay4all_win_mail_body', $html, $kind, $lang, $vars );
	}

	private static function subject( string $kind, string $lang, array $vars ) : string {
		$subjects = self::templates_subject();
		$subj = $subjects[ $kind ][ $lang ] ?? $subjects[ $kind ]['fr'] ?? '';
		$subj = strtr( $subj, self::placeholders( $vars ) );
		return (string) apply_filters( 'pay4all_win_mail_subject', $subj, $kind, $lang, $vars );
	}

	/**
	 * @return array<string,array<string,string>>
	 */
	private static function templates_subject() : array {
		return [
			self::KIND_PARTICIPANT_CONFIRM => [
				'fr' => __( 'Confirmation - {title}', 'pay4all-win' ),
				'de' => __( 'Bestätigung - {title}', 'pay4all-win' ),
				'it' => __( 'Conferma - {title}', 'pay4all-win' ),
				'en' => __( 'Confirmation - {title}', 'pay4all-win' ),
			],
			self::KIND_ADMIN_NEW_ENTRY => [
				'fr' => __( 'New contest entry - {title}', 'pay4all-win' ),
				'de' => __( 'New contest entry - {title}', 'pay4all-win' ),
				'it' => __( 'New contest entry - {title}', 'pay4all-win' ),
				'en' => __( 'New contest entry - {title}', 'pay4all-win' ),
			],
			self::KIND_WINNER_NOTIFY => [
				'fr' => __( 'You won! - {title}', 'pay4all-win' ),
				'de' => __( 'Sie haben gewonnen! - {title}', 'pay4all-win' ),
				'it' => __( 'Hai vinto! - {title}', 'pay4all-win' ),
				'en' => __( 'You won! - {title}', 'pay4all-win' ),
			],
			self::KIND_RESULTS_BROADCAST => [
				'fr' => __( 'Contest results - {title}', 'pay4all-win' ),
				'de' => __( 'Gewinnspiel-Ergebnisse - {title}', 'pay4all-win' ),
				'it' => __( 'Risultati del concorso - {title}', 'pay4all-win' ),
				'en' => __( 'Contest results - {title}', 'pay4all-win' ),
			],
		];
	}

	/**
	 * @return array<string,array<string,string>>
	 */
	private static function templates_body() : array {
		return [
			self::KIND_PARTICIPANT_CONFIRM => [
				'fr' => '<p>Bonjour {firstname},</p><p>Votre participation au concours <strong>{title}</strong> a bien été enregistrée. Bonne chance !</p><p>Cordialement,<br>{site_name}</p>',
				'de' => '<p>Guten Tag {firstname},</p><p>Ihre Teilnahme am Gewinnspiel <strong>{title}</strong> wurde erfolgreich erfasst. Viel Glück!</p><p>Freundliche Grüsse,<br>{site_name}</p>',
				'it' => '<p>Buongiorno {firstname},</p><p>La sua partecipazione al concorso <strong>{title}</strong> è stata registrata. In bocca al lupo!</p><p>Cordiali saluti,<br>{site_name}</p>',
				'en' => '<p>Hello {firstname},</p><p>Your entry to the contest <strong>{title}</strong> has been recorded. Good luck!</p><p>Best regards,<br>{site_name}</p>',
			],
			self::KIND_ADMIN_NEW_ENTRY => [
				'fr' => '<p>Nouvelle participation au concours <strong>{title}</strong>.</p><ul><li>Nom : {firstname} {lastname}</li><li>E-mail : {email}</li><li>Localité : {city} ({country})</li><li>Question : {question}</li></ul><p><a href="{admin_url}">Ouvrir dans l\'administration</a></p>',
				'de' => '<p>Neue Teilnahme am Gewinnspiel <strong>{title}</strong>.</p><ul><li>Name: {firstname} {lastname}</li><li>E-Mail: {email}</li><li>Ort: {city} ({country})</li><li>Frage: {question}</li></ul><p><a href="{admin_url}">Im Admin öffnen</a></p>',
				'it' => '<p>Nuova partecipazione al concorso <strong>{title}</strong>.</p><ul><li>Nome: {firstname} {lastname}</li><li>E-mail: {email}</li><li>Località: {city} ({country})</li><li>Domanda: {question}</li></ul><p><a href="{admin_url}">Apri in amministrazione</a></p>',
				'en' => '<p>New entry to the contest <strong>{title}</strong>.</p><ul><li>Name: {firstname} {lastname}</li><li>E-mail: {email}</li><li>City: {city} ({country})</li><li>Question: {question}</li></ul><p><a href="{admin_url}">Open in the admin</a></p>',
			],
			self::KIND_WINNER_NOTIFY => [
				'fr' => '<p>Félicitations {firstname},</p><p>Vous faites partie des gagnants du concours <strong>{title}</strong> !</p><p>Nous vous contacterons rapidement pour la remise du prix.</p><p>Cordialement,<br>{site_name}</p>',
				'de' => '<p>Herzlichen Glückwunsch {firstname},</p><p>Sie gehören zu den Gewinnern des Gewinnspiels <strong>{title}</strong>!</p><p>Wir werden Sie in Kürze zur Preisübergabe kontaktieren.</p><p>Freundliche Grüsse,<br>{site_name}</p>',
				'it' => '<p>Congratulazioni {firstname},</p><p>Lei è tra i vincitori del concorso <strong>{title}</strong>!</p><p>La contatteremo a breve per la consegna del premio.</p><p>Cordiali saluti,<br>{site_name}</p>',
				'en' => '<p>Congratulations {firstname},</p><p>You are one of the winners of the contest <strong>{title}</strong>!</p><p>We will get in touch shortly to arrange your prize.</p><p>Best regards,<br>{site_name}</p>',
			],
			self::KIND_RESULTS_BROADCAST => [
				'fr' => '<p>Bonjour {firstname},</p><p>Le concours <strong>{title}</strong> est terminé. Voici les gagnants :</p>{winners_list_html}<p>Merci pour votre participation.</p><p>Cordialement,<br>{site_name}</p>',
				'de' => '<p>Guten Tag {firstname},</p><p>Das Gewinnspiel <strong>{title}</strong> ist beendet. Hier sind die Gewinner:</p>{winners_list_html}<p>Vielen Dank für Ihre Teilnahme.</p><p>Freundliche Grüsse,<br>{site_name}</p>',
				'it' => '<p>Buongiorno {firstname},</p><p>Il concorso <strong>{title}</strong> è terminato. Ecco i vincitori:</p>{winners_list_html}<p>Grazie per la sua partecipazione.</p><p>Cordiali saluti,<br>{site_name}</p>',
				'en' => '<p>Hello {firstname},</p><p>The contest <strong>{title}</strong> has ended. Here are the winners:</p>{winners_list_html}<p>Thanks for entering.</p><p>Best regards,<br>{site_name}</p>',
			],
		];
	}

	private static function base_vars( int $contest_id, string $lang, array $entry ) : array {
		return [
			'title'      => Contest::title( $contest_id, $lang ),
			'firstname'  => (string) ( $entry['firstname'] ?? '' ),
			'lastname'   => (string) ( $entry['lastname']  ?? '' ),
			'email'      => (string) ( $entry['email']     ?? '' ),
			'city'       => (string) ( $entry['city']      ?? '' ),
			'country'    => (string) ( $entry['country']   ?? '' ),
			'question'   => (string) ( $entry['question']  ?? '' ),
			'site_name'  => (string) get_bloginfo( 'name' ),
			'admin_url'  => admin_url( 'edit.php?post_type=p4all_contest' ),
		];
	}

	private static function placeholders( array $vars ) : array {
		$out = [];
		foreach ( $vars as $k => $v ) {
			// {winners_list_html} is trusted HTML built by winners_list_html().
			if ( $k === 'winners_list_html' ) {
				$out[ '{' . $k . '}' ] = (string) $v;
				continue;
			}
			$out[ '{' . $k . '}' ] = esc_html( (string) $v );
		}
		return $out;
	}

	/**
	 * @param array<int,array<string,mixed>> $winners
	 */
	private static function winners_list_html( array $winners ) : string {
		if ( empty( $winners ) ) { return ''; }
		$items = [];
		foreach ( $winners as $w ) {
			$first = (string) ( $w['firstname'] ?? '' );
			$last  = (string) ( $w['lastname'] ?? '' );
			$init  = $last !== '' ? mb_substr( $last, 0, 1 ) . '.' : '';
			$items[] = '<li>' . esc_html( trim( $first . ' ' . $init ) ) . '</li>';
		}
		return '<ul>' . implode( '', $items ) . '</ul>';
	}

	private static function pick_lang( string $lang ) : string {
		$lang = strtolower( substr( trim( $lang ), 0, 2 ) );
		$supported = (array) Schema::supported_languages();
		if ( in_array( $lang, $supported, true ) ) { return $lang; }
		return Schema::primary_language();
	}

	private static function reply_to_admin() : string {
		$notify = (string) Schema::get( 'notify_email', '' );
		return $notify !== '' ? $notify : (string) get_option( 'admin_email', '' );
	}

	/**
	 * Actual dispatch via wp_mail(). HTML content, UTF-8, optional
	 * Reply-To. Returns wp_mail()'s bool result.
	 */
	private static function send( string $to, string $subject, string $html, string $reply_to = '' ) : bool {
		$headers = [
			'Content-Type: text/html; charset=UTF-8',
			'From: ' . self::from_header(),
		];
		if ( $reply_to !== '' && is_email( $reply_to ) ) {
			$headers[] = 'Reply-To: ' . $reply_to;
		}
		return (bool) wp_mail( $to, $subject, $html, $headers );
	}

	private static function from_header() : string {
		$name  = (string) get_bloginfo( 'name' );
		$email = (string) get_option( 'admin_email', '' );
		if ( $email === '' ) { return $name; }
		return $name !== '' ? sprintf( '%s <%s>', $name, $email ) : $email;
	}
}

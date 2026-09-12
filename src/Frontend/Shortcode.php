<?php
namespace Pay4All\Win\Frontend;

use Pay4All\Win\Admin\Settings\Schema;
use Pay4All\Win\Domain\Contest;
use Pay4All\Win\Domain\Entry;
use Pay4All\Win\PostTypes;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * [pay4all_contest id="123" lang="fr"]
 *
 * Renders the entry form for the given contest. The optional `lang`
 * attribute forces a locale ; when absent, we resolve from
 * determine_locale() (WPML / Polylang friendly).
 *
 * If the contest is scheduled or ended, we render a status panel
 * instead of the form.
 */
final class Shortcode {

	public const TAG = 'pay4all_contest';

	public static function register() : void {
		add_shortcode( self::TAG, [ self::class, 'render' ] );
	}

	/**
	 * @param array<string,string>|string $atts
	 */
	public static function render( $atts, string $content = '' ) : string {
		$atts = shortcode_atts( [
			'id'   => '',
			'lang' => '',
		], is_array( $atts ) ? $atts : [], self::TAG );

		$id = (int) $atts['id'];
		if ( $id <= 0 || ! Contest::exists( $id ) ) {
			return '<div class="pay4all-win-notice">'
				. esc_html__( 'Contest not found.', 'pay4all-win' )
				. '</div>';
		}

		$lang = self::resolve_lang( (string) $atts['lang'] );

		Assets::enqueue();

		return self::render_body( $id, $lang );
	}

	/**
	 * Reused by Endpoint::render() so the standalone page and the
	 * shortcode share the exact same rendering rules.
	 */
	public static function render_body( int $id, string $lang ) : string {
		$status = Contest::status( $id );

		if ( $status === 'ended' ) {
			return self::render_ended( $id, $lang );
		}

		if ( $status === 'scheduled' ) {
			return self::render_scheduled( $id, $lang );
		}

		if ( $status === 'draft' ) {
			return '<div class="pay4all-win-notice">'
				. esc_html__( 'This contest is not published yet.', 'pay4all-win' )
				. '</div>';
		}

		// Active : render the form.
		// Guard on max entries : once the cap is reached, the form is
		// swapped out for a « Contest full » notice (identical vibe to
		// « ended » but with a different message).
		$max = Contest::max_entries( $id );
		if ( $max > 0 && Entry::count_for_contest( $id ) >= $max ) {
			return '<section class="pay4all-win-panel pay4all-win-panel--ended">'
				. '<h2>' . esc_html( Contest::title( $id, $lang ) ) . '</h2>'
				. '<p class="pay4all-win-status-line">'
				. esc_html__( 'This contest has reached its maximum number of participants.', 'pay4all-win' )
				. '</p></section>';
		}

		$contest_id       = $id;
		$title            = Contest::title( $id, $lang );
		$description      = Contest::description( $id, $lang );
		$fields           = Contest::fields( $id );
		$primary_language = Schema::primary_language();
		// Style now comes from the global Settings page (no per-contest override).
		$button_bg        = (string) Schema::get( 'default_button_bg',   '#0d6efd' );
		$button_text      = (string) Schema::get( 'default_button_text', '#ffffff' );
		$button_label     = Contest::submit_label( $id, $lang, $primary_language );
		$nonce            = wp_create_nonce( 'pay4all_win_submit_' . $id );

		ob_start();
		include P4ALL_WIN_PATH . 'templates/frontend/contest-form.php';
		return (string) ob_get_clean();
	}

	private static function render_ended( int $id, string $lang ) : string {
		$title       = Contest::title( $id, $lang );
		$description = Contest::description( $id, $lang );
		$show        = Contest::show_winners_publicly( $id ) && Contest::drawn( $id );
		$winners     = $show ? self::fetch_winners( $id ) : [];
		ob_start();
		include P4ALL_WIN_PATH . 'templates/frontend/contest-ended.php';
		return (string) ob_get_clean();
	}

	private static function render_scheduled( int $id, string $lang ) : string {
		$title       = Contest::title( $id, $lang );
		$description = Contest::description( $id, $lang );
		$start_at    = (string) get_post_meta( $id, Contest::META_START_AT, true );
		return '<section class="pay4all-win-panel pay4all-win-panel--scheduled">'
			. '<h2>' . esc_html( $title ) . '</h2>'
			. ( $description !== '' ? '<div class="pay4all-win-desc">' . Contest::description_html( $description ) . '</div>' : '' )
			. '<p class="pay4all-win-status-line">'
			. sprintf(
				/* translators: %s = start date. */
				esc_html__( 'The contest opens on %s.', 'pay4all-win' ),
				esc_html( $start_at )
			)
			. '</p></section>';
	}

	/**
	 * @return array<int,array<string,string>>  firstname + lastname of ranked winners
	 */
	private static function fetch_winners( int $contest_id ) : array {
		global $wpdb;
		$table = $wpdb->prefix . 'p4all_contest_entries';
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name from $wpdb->prefix + literal suffix ; column values bound via prepare().
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT firstname, lastname FROM {$table} WHERE contest_id = %d AND winner_rank IS NOT NULL ORDER BY winner_rank ASC", $contest_id ), ARRAY_A );
		return is_array( $rows ) ? array_map( function ( $r ) {
			return [ 'firstname' => (string) $r['firstname'], 'lastname' => (string) $r['lastname'] ];
		}, $rows ) : [];
	}

	public static function resolve_lang( string $requested = '' ) : string {
		$supported = Schema::supported_languages();
		$primary   = Schema::primary_language();

		if ( $requested !== '' ) {
			$req = strtolower( substr( $requested, 0, 2 ) );
			if ( in_array( $req, $supported, true ) ) { return $req; }
		}
		$detected = strtolower( substr( (string) determine_locale(), 0, 2 ) );
		if ( in_array( $detected, $supported, true ) ) { return $detected; }
		return $primary;
	}
}

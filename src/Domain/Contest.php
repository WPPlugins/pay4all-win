<?php
namespace Pay4All\Win\Domain;

use Pay4All\Win\PostTypes;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Read/write helpers around a single p4all_contest post + its meta.
 *
 * Meta keys :
 *  - _p4all_win_start_at        ISO date (YYYY-MM-DD)
 *  - _p4all_win_end_at          ISO date (YYYY-MM-DD)
 *  - _p4all_win_winners_count   int, min 1
 *  - _p4all_win_show_winners    "1" or "0"
 *  - _p4all_win_drawn_at        MySQL datetime once the draw ran, empty otherwise
 *  - _p4all_win_fields          JSON string : ordered list of custom fields (title + type + required)
 *  - _p4all_win_title_<lang>    per-language public title
 *  - _p4all_win_desc_<lang>     per-language public description (rich text)
 *  - _p4all_win_button_bg       CSS colour for the submit button
 *  - _p4all_win_button_text     CSS colour for the submit button text
 *  - _p4all_win_qr_page_bg      CSS colour for the standalone endpoint page background
 */
final class Contest {

	public const META_START_AT       = '_p4all_win_start_at';
	public const META_END_AT         = '_p4all_win_end_at';
	public const META_WINNERS_COUNT  = '_p4all_win_winners_count';
	public const META_MAX_ENTRIES    = '_p4all_win_max_entries';
	public const META_SHOW_WINNERS   = '_p4all_win_show_winners';
	public const META_DRAWN_AT       = '_p4all_win_drawn_at';
	public const META_FIELDS         = '_p4all_win_fields';
	public const META_BUTTON_BG      = '_p4all_win_button_bg';
	public const META_BUTTON_TEXT    = '_p4all_win_button_text';
	public const META_QR_PAGE_BG     = '_p4all_win_qr_page_bg';
	public const META_REENTRY_FREQ   = '_p4all_win_reentry_frequency';

	/** Allowed values for META_REENTRY_FREQ - drives the min interval between
	 *  two entries with the same e-mail on the same contest. « never » (default)
	 *  keeps the historical « one entry per e-mail » behaviour. */
	public const REENTRY_FREQUENCIES = [ 'never', 'day', 'week', 'month', 'year' ];

	public static function meta_title_key( string $lang )  : string { return '_p4all_win_title_'  . sanitize_key( $lang ); }
	public static function meta_desc_key( string $lang )   : string { return '_p4all_win_desc_'   . sanitize_key( $lang ); }
	public static function meta_button_key( string $lang ) : string { return '_p4all_win_button_' . sanitize_key( $lang ); }

	public static function exists( int $id ) : bool {
		$post = get_post( $id );
		return $post instanceof \WP_Post && $post->post_type === PostTypes::CONTEST;
	}

	/**
	 * Returns 'draft' | 'scheduled' | 'active' | 'ended'.
	 *
	 * The WordPress `post_status` drives the top-level state :
	 *   - post_status !== 'publish'  -> 'draft' (nothing rendered publicly)
	 *   - post_status  =  'publish' + dates missing -> 'active' (open indefinitely)
	 *   - post_status  =  'publish' + today < start -> 'scheduled'
	 *   - post_status  =  'publish' + today > end   -> 'ended'
	 *   - otherwise                                 -> 'active'
	 *
	 * Missing dates are treated as « no boundary » so a merchant can publish
	 * a permanent contest without filling both fields. All comparisons run
	 * in the site timezone (dates stored as YYYY-MM-DD).
	 */
	public static function status( int $id ) : string {
		if ( ! self::exists( $id ) ) { return 'draft'; }

		$post = get_post( $id );
		if ( ! $post instanceof \WP_Post || $post->post_status !== 'publish' ) {
			return 'draft';
		}

		$start = (string) get_post_meta( $id, self::META_START_AT, true );
		$end   = (string) get_post_meta( $id, self::META_END_AT, true );
		$today = current_time( 'Y-m-d' );

		if ( $start !== '' && $today < $start ) { return 'scheduled'; }
		if ( $end   !== '' && $today > $end )   { return 'ended'; }
		return 'active';
	}

	public static function drawn( int $id ) : bool {
		return (string) get_post_meta( $id, self::META_DRAWN_AT, true ) !== '';
	}

	public static function winners_count( int $id ) : int {
		return max( 1, (int) get_post_meta( $id, self::META_WINNERS_COUNT, true ) );
	}

	/** Returns 0 when no cap is set (unlimited). */
	public static function max_entries( int $id ) : int {
		return max( 0, (int) get_post_meta( $id, self::META_MAX_ENTRIES, true ) );
	}

	/**
	 * Returns one of REENTRY_FREQUENCIES ; defaults to « never » when the
	 * meta is missing or invalid (unchanged historical behaviour = one entry
	 * per e-mail per contest).
	 */
	public static function reentry_frequency( int $id ) : string {
		$v = (string) get_post_meta( $id, self::META_REENTRY_FREQ, true );
		return in_array( $v, self::REENTRY_FREQUENCIES, true ) ? $v : 'never';
	}

	/**
	 * Minimum gap (in seconds) between two entries with the same e-mail.
	 * Returns 0 for « never » (block every duplicate regardless of age).
	 */
	public static function reentry_min_seconds( int $id ) : int {
		switch ( self::reentry_frequency( $id ) ) {
			case 'day':   return DAY_IN_SECONDS;
			case 'week':  return WEEK_IN_SECONDS;
			case 'month': return 30 * DAY_IN_SECONDS;
			case 'year':  return 365 * DAY_IN_SECONDS;
			default:      return 0;
		}
	}

	public static function show_winners_publicly( int $id ) : bool {
		return (string) get_post_meta( $id, self::META_SHOW_WINNERS, true ) === '1';
	}

	/**
	 * Returns the full ordered list of form fields for this contest :
	 * mandatory (locked) core fields interleaved with any custom ones,
	 * in the order the merchant arranged them via drag-and-drop.
	 *
	 * Structure of each row :
	 *   [
	 *     'key'      => 'firstname',
	 *     'type'     => 'text',
	 *     'locked'   => true,
	 *     'required' => true,
	 *     'labels'   => [ 'fr' => '...', 'de' => '...', ... ],
	 *     'options'  => [ 'A', 'B' ],   // only for select / radio
	 *   ]
	 *
	 * When the meta is empty (freshly-created contest), we return the
	 * default core-fields layout from FieldBuilder so the editor never
	 * shows a blank form.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function fields( int $id ) : array {
		$raw = (string) get_post_meta( $id, self::META_FIELDS, true );
		if ( $raw !== '' ) {
			// Old rows saved before we forced JSON_UNESCAPED_UNICODE lost their
			// backslash to WP's internal wp_unslash() and now sit in the DB as
			// literal « Pru00e9nom ». Reintroduce the escape so json_decode
			// resolves it back to « Prénom » before we hand it to the caller.
			if ( strpos( $raw, 'u00' ) !== false ) {
				$raw = (string) preg_replace(
					'/(?<![a-zA-Z0-9\\\\])u00([0-9a-fA-F]{2})/',
					'\u00$1',
					$raw
				);
			}
			$decoded = json_decode( $raw, true );
			if ( is_array( $decoded ) && ! empty( $decoded ) ) {
				return \Pay4All\Win\Admin\Contests\FieldBuilder::ensure_core_fields( $decoded );
			}
		}
		return \Pay4All\Win\Admin\Contests\FieldBuilder::default_fields();
	}

	/**
	 * Convenience helper : returns only the merchant-added fields, i.e.
	 * every row whose key is NOT in FieldBuilder::known_keys() (strict
	 * core + optional-default pay4all-shop fields). Used for CSV export
	 * column discovery and for the frontend submission handler's generic
	 * custom-field validation loop.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function custom_fields( int $id ) : array {
		$known = \Pay4All\Win\Admin\Contests\FieldBuilder::known_keys();
		$out   = [];
		foreach ( self::fields( $id ) as $f ) {
			$k = (string) ( $f['key'] ?? '' );
			if ( $k !== '' && ! in_array( $k, $known, true ) ) {
				$out[] = $f;
			}
		}
		return $out;
	}

	/**
	 * Returns the contest fields keyed by their field key for O(1) lookup.
	 * Used by the submission handler to know which optional-default fields
	 * are actually present in a given contest (and whether they're required).
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function fields_by_key( int $id ) : array {
		$out = [];
		foreach ( self::fields( $id ) as $f ) {
			$k = (string) ( $f['key'] ?? '' );
			if ( $k !== '' ) { $out[ $k ] = $f; }
		}
		return $out;
	}

	public static function title( int $id, string $lang, string $fallback = 'fr' ) : string {
		$value = trim( (string) get_post_meta( $id, self::meta_title_key( $lang ), true ) );
		if ( $value === '' && $lang !== $fallback ) {
			$value = trim( (string) get_post_meta( $id, self::meta_title_key( $fallback ), true ) );
		}
		if ( $value === '' ) {
			$post  = get_post( $id );
			$value = $post ? (string) $post->post_title : '';
		}
		return $value;
	}

	public static function description( int $id, string $lang, string $fallback = 'fr' ) : string {
		$value = (string) get_post_meta( $id, self::meta_desc_key( $lang ), true );
		if ( trim( $value ) === '' && $lang !== $fallback ) {
			$value = (string) get_post_meta( $id, self::meta_desc_key( $fallback ), true );
		}
		return $value;
	}

	/**
	 * Ready-to-print HTML for a contest description.
	 *
	 * The description is edited through wp_editor(), and WordPress stores
	 * TinyMCE content with the paragraph tags stripped (switchEditors
	 * runs pre_wpautop() on submit), so what lands in post meta is plain
	 * text with bare newlines. Printing that raw collapsed every line
	 * break on the public form — wpautop() rebuilds the paragraphs and
	 * the <br>, exactly like the_content() does for a post body.
	 *
	 * kses runs last so the merchant's HTML is still filtered after the
	 * paragraphs are restored.
	 */
	public static function description_html( string $raw ) : string {
		if ( trim( $raw ) === '' ) { return ''; }
		return wp_kses_post( wpautop( $raw ) );
	}

	/**
	 * Submit button label for the given language, with a two-step fallback :
	 *   1. per-contest override in $lang
	 *   2. per-contest override in the primary language ($fallback)
	 *   3. the plugin's translated default ("Enter the contest")
	 */
	public static function submit_label( int $id, string $lang, string $fallback = 'fr' ) : string {
		$value = trim( (string) get_post_meta( $id, self::meta_button_key( $lang ), true ) );
		if ( $value === '' && $lang !== $fallback ) {
			$value = trim( (string) get_post_meta( $id, self::meta_button_key( $fallback ), true ) );
		}
		if ( $value === '' ) {
			$value = __( 'Enter the contest', 'pay4all-win' );
		}
		return $value;
	}

	public static function button_bg( int $id ) : string {
		$v = (string) get_post_meta( $id, self::META_BUTTON_BG, true );
		return $v !== '' ? $v : '#0d6efd';
	}

	public static function button_text( int $id ) : string {
		$v = (string) get_post_meta( $id, self::META_BUTTON_TEXT, true );
		return $v !== '' ? $v : '#ffffff';
	}

	public static function qr_page_bg( int $id ) : string {
		$v = (string) get_post_meta( $id, self::META_QR_PAGE_BG, true );
		return $v !== '' ? $v : '#ffffff';
	}
}

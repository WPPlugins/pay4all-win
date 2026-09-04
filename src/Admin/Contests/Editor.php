<?php
namespace Pay4All\Win\Admin\Contests;

use Pay4All\Win\Admin\Settings\Schema;
use Pay4All\Win\Domain\Contest;
use Pay4All\Win\Domain\Entry;
use Pay4All\Win\PostTypes;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Contest edit screen : registers the metaboxes and a single save handler
 * that reads all POSTed values (via one nonce) and persists them as
 * post meta.
 *
 * One nonce covers every metabox on this page ; each metabox contributes
 * fields but a single save_post hook persists them all, so a shared nonce
 * keeps template files trivial.
 */
final class Editor {

	public const NONCE_ACTION = 'pay4all_win_save_contest';
	public const NONCE_FIELD  = 'pay4all_win_contest_nonce';

	public static function register() : void {
		add_action( 'add_meta_boxes_' . PostTypes::CONTEST, [ self::class, 'add_boxes' ] );
		add_action( 'save_post_'      . PostTypes::CONTEST, [ self::class, 'save' ], 10, 2 );
	}

	public static function add_boxes( \WP_Post $post ) : void {
		add_meta_box( 'pay4all_win_general',
			__( 'Contest settings', 'pay4all-win' ),
			[ self::class, 'render_general' ],
			PostTypes::CONTEST, 'normal', 'high'
		);
		add_meta_box( 'pay4all_win_translations',
			__( 'Title and description', 'pay4all-win' ),
			[ self::class, 'render_translations' ],
			PostTypes::CONTEST, 'normal', 'default'
		);
		add_meta_box( 'pay4all_win_fields',
			__( 'Entry form fields', 'pay4all-win' ),
			[ self::class, 'render_fields' ],
			PostTypes::CONTEST, 'normal', 'default'
		);
		add_meta_box( 'pay4all_win_shortcodes',
			__( 'Shortcodes and QR', 'pay4all-win' ),
			[ self::class, 'render_shortcodes' ],
			PostTypes::CONTEST, 'side', 'default'
		);
	}

	// -- Renderers -------------------------------------------------------

	public static function render_general( \WP_Post $post ) : void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );

		$start_at          = (string) get_post_meta( $post->ID, Contest::META_START_AT, true );
		$end_at            = (string) get_post_meta( $post->ID, Contest::META_END_AT, true );
		$winners_count     = Contest::winners_count( $post->ID );
		$max_entries       = Contest::max_entries( $post->ID );
		$show_winners      = Contest::show_winners_publicly( $post->ID );
		$status            = Contest::status( $post->ID );
		$drawn             = Contest::drawn( $post->ID );
		$entries_count     = Entry::count_for_contest( $post->ID );
		$reentry_frequency = Contest::reentry_frequency( $post->ID );

		include P4ALL_WIN_PATH . 'templates/admin/contest-edit-general.php';
	}

	public static function render_translations( \WP_Post $post ) : void {
		$languages = Schema::supported_languages();
		$primary   = Schema::primary_language();
		$titles    = [];
		$descs     = [];
		$buttons   = [];
		foreach ( $languages as $lang ) {
			$titles[ $lang ]  = (string) get_post_meta( $post->ID, Contest::meta_title_key( $lang ),  true );
			$descs[ $lang ]   = (string) get_post_meta( $post->ID, Contest::meta_desc_key( $lang ),   true );
			$buttons[ $lang ] = (string) get_post_meta( $post->ID, Contest::meta_button_key( $lang ), true );
		}
		include P4ALL_WIN_PATH . 'templates/admin/contest-edit-translations.php';
	}

	public static function render_fields( \WP_Post $post ) : void {
		$fields           = Contest::fields( $post->ID );
		$field_types      = FieldBuilder::custom_field_types();
		$languages        = Schema::supported_languages();
		$primary_language = Schema::primary_language();
		include P4ALL_WIN_PATH . 'templates/admin/contest-edit-fields.php';
	}

	public static function render_shortcodes( \WP_Post $post ) : void {
		$id           = (int) $post->ID;
		$shortcode    = '[pay4all_contest id="' . $id . '"]';
		$endpoint_url = add_query_arg(
			'p4all_win',
			$post->post_name !== '' ? $post->post_name : (string) $id,
			home_url( '/' )
		);
		$slug         = $post->post_name !== '' ? $post->post_name : (string) $id;
		// Languages surfaced in the « QR language » picker : merchant-enabled
		// list from settings (shop-aware).
		$qr_languages = Schema::supported_languages();
		include P4ALL_WIN_PATH . 'templates/admin/contest-edit-shortcodes.php';
	}

	// -- Save ------------------------------------------------------------

	public static function save( int $post_id, \WP_Post $post ) : void {
		// Standard save-post guards.
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE )        { return; }
		if ( $post->post_type !== PostTypes::CONTEST )              { return; }
		if ( wp_is_post_revision( $post_id ) )                      { return; }
		if ( ! current_user_can( 'edit_post', $post_id ) )          { return; }

		if ( ! isset( $_POST[ self::NONCE_FIELD ] )
			|| ! wp_verify_nonce(
				sanitize_key( wp_unslash( (string) $_POST[ self::NONCE_FIELD ] ) ),
				self::NONCE_ACTION
			) ) {
			return;
		}

		// -- General ------------------------------------------------------
		$start_at_raw = isset( $_POST['p4all_win_start_at'] )
			? sanitize_text_field( wp_unslash( (string) $_POST['p4all_win_start_at'] ) ) : '';
		$end_at_raw   = isset( $_POST['p4all_win_end_at'] )
			? sanitize_text_field( wp_unslash( (string) $_POST['p4all_win_end_at'] ) ) : '';
		$start_at     = self::sanitize_date( $start_at_raw );
		$end_at       = self::sanitize_date( $end_at_raw );
		$winners_count = isset( $_POST['p4all_win_winners_count'] )
			? max( 1, (int) $_POST['p4all_win_winners_count'] ) : 1;
		$max_entries   = isset( $_POST['p4all_win_max_entries'] )
			? max( 0, (int) $_POST['p4all_win_max_entries'] ) : 0;
		$show_winners  = ! empty( $_POST['p4all_win_show_winners'] );
		$reentry_freq  = isset( $_POST['p4all_win_reentry_frequency'] )
			? sanitize_key( wp_unslash( (string) $_POST['p4all_win_reentry_frequency'] ) ) : 'never';
		if ( ! in_array( $reentry_freq, Contest::REENTRY_FREQUENCIES, true ) ) {
			$reentry_freq = 'never';
		}

		update_post_meta( $post_id, Contest::META_START_AT,      $start_at );
		update_post_meta( $post_id, Contest::META_END_AT,        $end_at );
		update_post_meta( $post_id, Contest::META_WINNERS_COUNT, $winners_count );
		update_post_meta( $post_id, Contest::META_MAX_ENTRIES,   $max_entries );
		update_post_meta( $post_id, Contest::META_SHOW_WINNERS,  $show_winners ? '1' : '0' );
		update_post_meta( $post_id, Contest::META_REENTRY_FREQ,  $reentry_freq );

		// -- Translations (title + description only ; terms label now lives
		//    inside the unified fields metabox). ----------------------------
		$languages = Schema::supported_languages();
		foreach ( $languages as $lang ) {
			$safe = sanitize_key( $lang );

			$title = isset( $_POST[ 'p4all_win_title_' . $safe ] )
				? sanitize_text_field( wp_unslash( (string) $_POST[ 'p4all_win_title_' . $safe ] ) )
				: '';
			update_post_meta( $post_id, Contest::meta_title_key( $lang ), $title );

			$desc = isset( $_POST[ 'p4all_win_desc_' . $safe ] )
				? wp_kses_post( wp_unslash( (string) $_POST[ 'p4all_win_desc_' . $safe ] ) )
				: '';
			update_post_meta( $post_id, Contest::meta_desc_key( $lang ), $desc );

			$button = isset( $_POST[ 'p4all_win_button_' . $safe ] )
				? sanitize_text_field( wp_unslash( (string) $_POST[ 'p4all_win_button_' . $safe ] ) )
				: '';
			update_post_meta( $post_id, Contest::meta_button_key( $lang ), $button );
		}

		// -- Unified fields list (core + custom, order = drag-and-drop). --
		$raw_fields = [];
		if ( isset( $_POST['p4all_win_fields'] ) && is_array( $_POST['p4all_win_fields'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every row is unslashed + fully sanitized in FieldBuilder::sanitize().
			$raw_fields = (array) wp_unslash( $_POST['p4all_win_fields'] );
		}
		$fields = FieldBuilder::sanitize( $raw_fields, $languages );
		// Two-layer defence against the « Prénom -> Pru00e9nom » bug :
		//   1. JSON_UNESCAPED_UNICODE writes accented characters as raw
		//      UTF-8 bytes rather than é escapes.
		//   2. wp_slash() compensates for the wp_unslash() call that
		//      update_metadata() runs on every value before storing it,
		//      which would otherwise strip any surviving backslash and
		//      turn é into u00e9 literally.
		$json = wp_json_encode( $fields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		update_post_meta( $post_id, Contest::META_FIELDS, wp_slash( (string) $json ) );

		// (Style is now driven site-wide from the Settings page, no
		// per-contest override anymore.)
	}

	private static function sanitize_date( string $value ) : string {
		$value = trim( $value );
		if ( $value === '' ) { return ''; }
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ? $value : '';
	}
}

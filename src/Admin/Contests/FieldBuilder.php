<?php
namespace Pay4All\Win\Admin\Contests;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Single source of truth for the contest form fields.
 *
 * Fields live as one ordered list stored under `_p4all_win_fields` (JSON).
 * Core fields (firstname, lastname, ...) are `locked = true` : the
 * merchant cannot change their type or delete them, but they can rename
 * them per language and drag them to another position. Additional fields
 * carry `locked = false` and can be freely edited or removed.
 *
 * Each row :
 *   [
 *     'key'      => 'firstname',
 *     'type'     => 'text',
 *     'locked'   => true,
 *     'required' => true,
 *     'labels'   => [ 'fr' => '...', 'de' => '...', 'it' => '...', 'en' => '...' ],
 *     'options'  => [ 'A', 'B' ],   // select / radio only
 *   ]
 */
final class FieldBuilder {

	/**
	 * Types the merchant can pick from when adding a new field. Core-field
	 * types (npa, country, terms) are intentionally excluded to keep the
	 * dropdown short.
	 *
	 * @return array<string,string>
	 */
	public static function custom_field_types() : array {
		return [
			'text'     => __( 'Short text', 'pay4all-win' ),
			'textarea' => __( 'Long text', 'pay4all-win' ),
			'email'    => __( 'E-mail', 'pay4all-win' ),
			'tel'      => __( 'Phone number', 'pay4all-win' ),
			'number'   => __( 'Number', 'pay4all-win' ),
			'select'   => __( 'Drop-down', 'pay4all-win' ),
			'radio'    => __( 'Radio buttons', 'pay4all-win' ),
			'checkbox' => __( 'Checkbox', 'pay4all-win' ),
			'date'     => __( 'Date', 'pay4all-win' ),
		];
	}

	/**
	 * Keys of the mandatory core fields. Order here is the default order
	 * on a freshly-created contest ; the merchant can then reorder them.
	 *
	 * @return string[]
	 */
	public static function core_keys() : array {
		return [ 'firstname', 'lastname', 'email', 'address', 'pay4allshop_npa', 'city', 'country', 'question', 'terms' ];
	}

	/**
	 * Type assigned to each core key. Frozen : the merchant cannot change
	 * these in the editor (the type dropdown is disabled for locked rows).
	 *
	 * @return array<string,string>
	 */
	public static function core_types() : array {
		return [
			'firstname'       => 'text',
			'lastname'        => 'text',
			'email'           => 'email',
			'address'         => 'text',
			'pay4allshop_npa' => 'npa',
			'city'            => 'text',
			'country'         => 'country',
			'question'        => 'textarea',
			'terms'           => 'terms',
		];
	}

	/**
	 * Default labels for the core fields, per language. Reused as the
	 * seed when a contest is created and as the fallback when a merchant
	 * emptied a translation by mistake.
	 *
	 * @param string $key   core-field key
	 * @param string $lang  two-letter code (fr/de/it/en)
	 */
	public static function default_label( string $key, string $lang ) : string {
		$map = [
			'firstname' => [
				'fr' => 'Prénom',      'de' => 'Vorname', 'it' => 'Nome',    'en' => 'First name',
			],
			'lastname' => [
				'fr' => 'Nom',         'de' => 'Nachname','it' => 'Cognome', 'en' => 'Last name',
			],
			'email' => [
				'fr' => 'E-mail',      'de' => 'E-Mail',  'it' => 'E-mail',  'en' => 'E-mail',
			],
			'address' => [
				'fr' => 'Adresse',     'de' => 'Adresse', 'it' => 'Indirizzo','en' => 'Address',
			],
			'pay4allshop_npa' => [
				'fr' => 'NPA',         'de' => 'PLZ',     'it' => 'CAP',     'en' => 'ZIP code',
			],
			'city' => [
				'fr' => 'Localité',    'de' => 'Ort',     'it' => 'Località','en' => 'City',
			],
			'country' => [
				'fr' => 'Pays',        'de' => 'Land',    'it' => 'Paese',   'en' => 'Country',
			],
			'question' => [
				'fr' => 'Question du concours',
				'de' => 'Gewinnspielfrage',
				'it' => 'Domanda del concorso',
				'en' => 'Contest question',
			],
			'terms' => [
				'fr' => "En participant au concours, vous acceptez nos Conditions générales de vente et notre Politique de confidentialité. Votre adresse e-mail pourra également être utilisée pour vous proposer occasionnellement des offres concernant nos produits ou services similaires. Vous pouvez vous y opposer à tout moment.",
				'de' => "Mit Ihrer Teilnahme am Gewinnspiel akzeptieren Sie unsere Allgemeinen Geschäftsbedingungen und unsere Datenschutzerklärung. Ihre E-Mail-Adresse kann auch verwendet werden, um Ihnen gelegentlich Angebote zu ähnlichen Produkten oder Dienstleistungen zu unterbreiten. Sie können dem jederzeit widersprechen.",
				'it' => "Partecipando al concorso, accetti le nostre Condizioni generali di vendita e la nostra Informativa sulla privacy. Il tuo indirizzo e-mail potrà essere utilizzato anche per proporti occasionalmente offerte relative a prodotti o servizi simili. Puoi opporti in qualsiasi momento.",
				'en' => "By entering the contest, you accept our Terms and Conditions and our Privacy Policy. Your e-mail address may also be used to send you occasional offers for similar products or services. You may object at any time.",
			],
		];
		if ( isset( $map[ $key ][ $lang ] ) ) { return $map[ $key ][ $lang ]; }
		if ( isset( $map[ $key ]['fr'] ) )    { return $map[ $key ]['fr']; }
		return $key;
	}

	/**
	 * Full default field list for a freshly-created contest : the 9 core
	 * fields in the canonical order, all locked, all required, with
	 * per-language labels pre-filled.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	/** Column widths available in the compact row layout. */
	public static function widths() : array { return [ 25, 50, 75, 100 ]; }

	/** Default column width per core key (mirrors the pay4all-shop layout). */
	public static function default_width( string $key ) : int {
		$map = [
			'firstname'       => 50,
			'lastname'        => 50,
			'email'           => 100,
			'address'         => 100,
			'pay4allshop_npa' => 25,
			'city'            => 75,
			'country'         => 100,
			'question'        => 100,
			'terms'           => 100,
		];
		return $map[ $key ] ?? 100;
	}

	public static function default_fields() : array {
		$out   = [];
		$types = self::core_types();
		foreach ( self::core_keys() as $key ) {
			$out[] = [
				'key'      => $key,
				'type'     => $types[ $key ],
				'locked'   => true,
				'required' => true,
				'width'    => self::default_width( $key ),
				'labels'   => [
					'fr' => self::default_label( $key, 'fr' ),
					'de' => self::default_label( $key, 'de' ),
					'it' => self::default_label( $key, 'it' ),
					'en' => self::default_label( $key, 'en' ),
				],
				'options'  => [],
			];
		}
		return $out;
	}

	/**
	 * Undoes stray « u00e9 »-style escapes that show up when a label
	 * round-tripped through several PHP serialize / unserialize passes
	 * with slashes stripped along the way. Only touches strings that
	 * look encoded so we never corrupt a legitimate label containing
	 * the letters "u0".
	 */
	private static function repair_unicode_escapes( string $value ) : string {
		if ( $value === '' || strpos( $value, 'u00' ) === false ) { return $value; }
		return (string) preg_replace_callback(
			'/u00([0-9a-fA-F]{2})/',
			static function ( $m ) {
				$cp = hexdec( $m[1] );
				if ( $cp < 0x20 || $cp > 0xFF ) { return $m[0]; }
				return mb_convert_encoding( pack( 'n', $cp ), 'UTF-8', 'UTF-16BE' );
			},
			$value
		);
	}

	/**
	 * Re-injects any missing core field into a persisted list, at its
	 * canonical position. Handy after loading meta so a broken/incomplete
	 * config still renders the mandatory fields on the entry form.
	 * Also repairs stray unicode escapes in existing labels.
	 *
	 * @param array<int,array<string,mixed>> $list
	 * @return array<int,array<string,mixed>>
	 */
	public static function ensure_core_fields( array $list ) : array {
		$by_key = [];
		foreach ( $list as $row ) {
			if ( ! is_array( $row ) || ! isset( $row['key'] ) ) { continue; }
			$by_key[ (string) $row['key'] ] = $row;
		}

		// Repair any stray unicode escapes across every label (core + custom)
		// so both existing and future rows always render clean UTF-8.
		foreach ( $by_key as $k => $row ) {
			if ( ! empty( $row['labels'] ) && is_array( $row['labels'] ) ) {
				foreach ( $row['labels'] as $lang => $label ) {
					$by_key[ $k ]['labels'][ $lang ] = self::repair_unicode_escapes( (string) $label );
				}
			}
		}

		$core_types = self::core_types();
		foreach ( self::core_keys() as $key ) {
			if ( isset( $by_key[ $key ] ) ) {
				// Force locked = true + correct type in case a merchant
				// tampered with the JSON directly.
				$by_key[ $key ]['locked']   = true;
				$by_key[ $key ]['type']     = $core_types[ $key ];
				$by_key[ $key ]['required'] = true;
				if ( ! isset( $by_key[ $key ]['labels'] ) || ! is_array( $by_key[ $key ]['labels'] ) ) {
					$by_key[ $key ]['labels'] = [];
				}
				if ( ! isset( $by_key[ $key ]['width'] ) ) {
					$by_key[ $key ]['width'] = self::default_width( $key );
				}
			} else {
				// Missing entirely : re-inject at the end.
				$by_key[ $key ] = [
					'key'      => $key,
					'type'     => $core_types[ $key ],
					'locked'   => true,
					'required' => true,
					'width'    => self::default_width( $key ),
					'labels'   => [
						'fr' => self::default_label( $key, 'fr' ),
						'de' => self::default_label( $key, 'de' ),
						'it' => self::default_label( $key, 'it' ),
						'en' => self::default_label( $key, 'en' ),
					],
					'options'  => [],
				];
			}
		}

		// Rebuild in the order captured from $list, appending any core
		// field re-injected above but not yet in the ordering.
		$ordered = [];
		$seen    = [];
		foreach ( $list as $row ) {
			$k = isset( $row['key'] ) ? (string) $row['key'] : '';
			if ( $k !== '' && isset( $by_key[ $k ] ) ) {
				$ordered[] = $by_key[ $k ];
				$seen[ $k ] = true;
			}
		}
		foreach ( self::core_keys() as $key ) {
			if ( empty( $seen[ $key ] ) && isset( $by_key[ $key ] ) ) {
				$ordered[] = $by_key[ $key ];
			}
		}
		return $ordered;
	}

	/**
	 * Sanitises the raw $_POST array coming out of the editor and returns
	 * a canonicalised, JSON-ready list. Preserves the row order (that is
	 * how the drag-and-drop position is persisted).
	 *
	 * @param array<int,array<string,mixed>> $rows
	 * @param string[]                       $supported_languages
	 * @return array<int,array<string,mixed>>
	 */
	public static function sanitize( array $rows, array $supported_languages ) : array {
		$out         = [];
		$used_keys   = [];
		$types       = self::custom_field_types();
		$core_types  = self::core_types();
		$core_keys   = self::core_keys();

		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) { continue; }

			$submitted_key = isset( $row['key'] ) ? sanitize_key( (string) $row['key'] ) : '';
			$is_core       = in_array( $submitted_key, $core_keys, true );

			if ( $is_core ) {
				$key  = $submitted_key;
				$type = $core_types[ $key ];
			} else {
				$submitted_type = isset( $row['type'] ) ? sanitize_key( (string) $row['type'] ) : 'text';
				$type = isset( $types[ $submitted_type ] ) ? $submitted_type : 'text';

				$key = $submitted_key;
				// Custom keys : start with "cf_" prefix. Allocate a random
				// one when missing or when it clashes with a core key.
				if ( $key === '' || in_array( $key, $core_keys, true ) ) {
					$key = 'cf_' . substr( md5( wp_json_encode( $row ) . microtime( true ) ), 0, 8 );
				}
			}

			// De-dup keys across the whole submission.
			$base = $key;
			$i    = 2;
			while ( in_array( $key, $used_keys, true ) ) {
				$key = $base . '_' . $i;
				$i++;
			}
			$used_keys[] = $key;

			// Per-language labels.
			$labels = [];
			$raw_labels = isset( $row['labels'] ) && is_array( $row['labels'] ) ? $row['labels'] : [];
			foreach ( $supported_languages as $lang ) {
				$lang = sanitize_key( (string) $lang );
				$val  = isset( $raw_labels[ $lang ] ) ? (string) $raw_labels[ $lang ] : '';
				// Terms label may be a long paragraph : allow textarea sanitize.
				$labels[ $lang ] = $type === 'terms'
					? sanitize_textarea_field( $val )
					: sanitize_text_field( $val );
			}
			// Backfill missing translations from the primary language or the default.
			$primary = $supported_languages[0] ?? 'fr';
			$fallback = $labels[ $primary ] ?? '';
			foreach ( $labels as $lang => $val ) {
				if ( $val === '' ) {
					$labels[ $lang ] = $is_core
						? self::default_label( $key, (string) $lang )
						: $fallback;
				}
			}

			// Options for select / radio.
			$options = [];
			if ( in_array( $type, [ 'select', 'radio' ], true ) && isset( $row['options'] ) ) {
				$raw = is_array( $row['options'] )
					? implode( "\n", array_map( 'strval', $row['options'] ) )
					: (string) $row['options'];
				foreach ( preg_split( '/\r?\n/', $raw ) as $opt ) {
					$opt = sanitize_text_field( (string) $opt );
					if ( $opt !== '' ) { $options[] = $opt; }
				}
			}

			// Width : accept 25 / 50 / 75 / 100 only. Default 100 (full width).
			$width = isset( $row['width'] ) ? (int) $row['width'] : 100;
			if ( ! in_array( $width, self::widths(), true ) ) { $width = 100; }

			$out[] = [
				'key'      => $key,
				'type'     => $type,
				'locked'   => $is_core,
				// Core fields stay required ; custom fields honour the
				// merchant's checkbox.
				'required' => $is_core ? true : ! empty( $row['required'] ),
				'width'    => $width,
				'labels'   => $labels,
				'options'  => $options,
			];
		}

		// Guarantee all core fields survive even if a merchant hand-edited
		// the POST payload to strip them.
		return self::ensure_core_fields( $out );
	}
}

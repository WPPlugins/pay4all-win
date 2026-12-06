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
			'checkboxes' => __( 'Checkboxes (multiple choice)', 'pay4all-win' ),
			'date'     => __( 'Date', 'pay4all-win' ),
			'html'     => __( 'HTML content (no input)', 'pay4all-win' ),
		];
	}

	/**
	 * Keys of the STRICTLY LOCKED core fields : the merchant cannot rename
	 * the type, uncheck required, or delete these. They are also the only
	 * keys that get re-injected automatically by ensure_core_fields() when
	 * missing from a saved config.
	 *
	 * @return string[]
	 */
	public static function core_keys() : array {
		return [ 'firstname', 'lastname', 'email', 'terms' ];
	}

	/**
	 * Additional fields that ship as defaults on a freshly-created contest
	 * but that the merchant CAN delete (via the × button on the row). Their
	 * keys are pinned so a merchant who removes then re-adds one via the
	 * « Add a field » picker (Pay4All-Shop-compatible preset) keeps the
	 * customer-directory integration wired : entries with `pay4allshop_npa`,
	 * `address`, `city` and `country` keys sync with the Pay4All Shop
	 * customer table using the exact same column names.
	 *
	 * Order here is the default order on a new contest, sandwiched between
	 * « email » and « terms » by default_fields().
	 *
	 * @return string[]
	 */
	public static function optional_default_keys() : array {
		return [ 'phone', 'address', 'pay4allshop_npa', 'city', 'country', 'question' ];
	}

	/**
	 * Every key that has a hardcoded type / default label - locked ones
	 * PLUS the optional defaults. Used for the sanitize whitelist so a
	 * re-added optional default keeps its pinned key + type + label.
	 *
	 * @return string[]
	 */
	public static function known_keys() : array {
		return array_merge( self::core_keys(), self::optional_default_keys() );
	}

	/**
	 * Presets exposed in the « Add a field » picker so a merchant who
	 * removed an optional default can re-add it with the correct pay4all-shop
	 * -compatible key + type + default labels in one click.
	 *
	 * @return array<string,string>  key => human label (current admin locale)
	 */
	public static function preset_options() : array {
		return [
			'phone'           => __( 'Phone (Pay4All Shop)', 'pay4all-win' ),
			'address'         => __( 'Address (Pay4All Shop)', 'pay4all-win' ),
			'pay4allshop_npa' => __( 'ZIP code (Pay4All Shop)', 'pay4all-win' ),
			'city'            => __( 'City (Pay4All Shop)', 'pay4all-win' ),
			'country'         => __( 'Country (Pay4All Shop)', 'pay4all-win' ),
			'question'        => __( 'Contest question', 'pay4all-win' ),
		];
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
			'phone'           => 'tel',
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
	 * @param string $lang  two-letter code (fr/de/it/en/es)
	 */
	public static function default_label( string $key, string $lang ) : string {
		$map = [
			'firstname' => [
				'fr' => 'Prénom',      'de' => 'Vorname', 'it' => 'Nome',    'en' => 'First name', 'es' => 'Nombre',
			],
			'lastname' => [
				'fr' => 'Nom',         'de' => 'Nachname','it' => 'Cognome', 'en' => 'Last name', 'es' => 'Apellidos',
			],
			'email' => [
				'fr' => 'E-mail',      'de' => 'E-Mail',  'it' => 'E-mail',  'en' => 'E-mail', 'es' => 'Correo electrónico',
			],
			'phone' => [
				'fr' => 'Téléphone',   'de' => 'Telefon', 'it' => 'Telefono','en' => 'Phone', 'es' => 'Teléfono',
			],
			'address' => [
				'fr' => 'Adresse',     'de' => 'Adresse', 'it' => 'Indirizzo','en' => 'Address', 'es' => 'Dirección',
			],
			'pay4allshop_npa' => [
				'fr' => 'NPA',         'de' => 'PLZ',     'it' => 'CAP',     'en' => 'ZIP code', 'es' => 'Código postal',
			],
			'city' => [
				'fr' => 'Localité',    'de' => 'Ort',     'it' => 'Località','en' => 'City', 'es' => 'Localidad',
			],
			'country' => [
				'fr' => 'Pays',        'de' => 'Land',    'it' => 'Paese',   'en' => 'Country', 'es' => 'País',
			],
			'question' => [
				'fr' => 'Question du concours',
				'de' => 'Gewinnspielfrage',
				'it' => 'Domanda del concorso',
				'en' => 'Contest question',
				'es' => 'Pregunta del concurso',
			],
			'terms' => [
				'fr' => "En participant au concours, vous acceptez nos Conditions générales de vente et notre Politique de confidentialité. Votre adresse e-mail pourra également être utilisée pour vous proposer occasionnellement des offres concernant nos produits ou services similaires. Vous pouvez vous y opposer à tout moment.",
				'de' => "Mit Ihrer Teilnahme am Gewinnspiel akzeptieren Sie unsere Allgemeinen Geschäftsbedingungen und unsere Datenschutzerklärung. Ihre E-Mail-Adresse kann auch verwendet werden, um Ihnen gelegentlich Angebote zu ähnlichen Produkten oder Dienstleistungen zu unterbreiten. Sie können dem jederzeit widersprechen.",
				'it' => "Partecipando al concorso, accetti le nostre Condizioni generali di vendita e la nostra Informativa sulla privacy. Il tuo indirizzo e-mail potrà essere utilizzato anche per proporti occasionalmente offerte relative a prodotti o servizi simili. Puoi opporti in qualsiasi momento.",
				'en' => "By entering the contest, you accept our Terms and Conditions and our Privacy Policy. Your e-mail address may also be used to send you occasional offers for similar products or services. You may object at any time.",
				'es' => "Al participar en el concurso, acepta nuestras Condiciones generales de venta y nuestra Política de privacidad. Su dirección de correo electrónico también podrá utilizarse para enviarle ocasionalmente ofertas sobre productos o servicios similares. Puede oponerse a ello en cualquier momento.",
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
			'phone'           => 100,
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
		$out    = [];
		$types  = self::core_types();
		$locked = self::core_keys();

		// Canonical seeding order : firstname, lastname, email, then the
		// optional pay4all-shop fields (address / npa / city / country /
		// question), then terms as the last row.
		$order = [ 'firstname', 'lastname', 'email' ];
		foreach ( self::optional_default_keys() as $k ) { $order[] = $k; }
		$order[] = 'terms';

		foreach ( $order as $key ) {
			$out[] = [
				'key'      => $key,
				'type'     => $types[ $key ],
				// Only the four strict-core keys are locked ; the others
				// ship as defaults but can be deleted from the editor.
				'locked'   => in_array( $key, $locked, true ),
				'required' => true,
				'width'    => self::default_width( $key ),
				'labels'   => [
					'fr' => self::default_label( $key, 'fr' ),
					'de' => self::default_label( $key, 'de' ),
					'it' => self::default_label( $key, 'it' ),
					'en' => self::default_label( $key, 'en' ),
					'es' => self::default_label( $key, 'es' ),
				],
				'options'  => [],
			];
		}
		return $out;
	}

	/**
	 * Builds a single row from a known preset key (address / pay4allshop_npa
	 * / city / country / question). Used by sanitize() when the picker
	 * submits a « preset:<key> » request : we honour the pinned key + type
	 * + default labels so pay4all-shop customer sync keeps working after
	 * a delete + re-add cycle.
	 *
	 * @return array<string,mixed>|null  null if $key is not a known preset.
	 */
	public static function preset_row( string $key ) : ?array {
		$types  = self::core_types();
		$locked = self::core_keys();
		if ( ! isset( $types[ $key ] ) ) { return null; }
		if ( in_array( $key, $locked, true ) ) { return null; }
		return [
			'key'      => $key,
			'type'     => $types[ $key ],
			'locked'   => false,
			'required' => true,
			'width'    => self::default_width( $key ),
			'labels'   => [
				'fr' => self::default_label( $key, 'fr' ),
				'de' => self::default_label( $key, 'de' ),
				'it' => self::default_label( $key, 'it' ),
				'en' => self::default_label( $key, 'en' ),
				'es' => self::default_label( $key, 'es' ),
			],
			'options'  => [],
		];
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

		// Migration for contests created before the « optional defaults »
		// split : older configs saved address / pay4allshop_npa / city /
		// country / question as locked=true. Downgrade them here so the
		// merchant can now delete them from the editor.
		foreach ( self::optional_default_keys() as $opt_key ) {
			if ( isset( $by_key[ $opt_key ] ) && ! empty( $by_key[ $opt_key ]['locked'] ) ) {
				$by_key[ $opt_key ]['locked'] = false;
			}
		}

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
						'es' => self::default_label( $key, 'es' ),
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
		$known_keys  = self::known_keys();
		$optional    = self::optional_default_keys();

		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) { continue; }

			$submitted_key = isset( $row['key'] ) ? sanitize_key( (string) $row['key'] ) : '';

			// Picker preset injection : the « Add a field » dropdown submits
			// « preset:<key> » to re-add a pay4all-shop-compatible default
			// (address / pay4allshop_npa / city / country / question) with
			// its pinned key + type + default labels.
			if ( strpos( $submitted_key, 'preset:' ) === 0 ) {
				$preset_key = substr( $submitted_key, 7 );
				$preset_row = self::preset_row( $preset_key );
				if ( $preset_row !== null && ! in_array( $preset_row['key'], $used_keys, true ) ) {
					$out[]        = $preset_row;
					$used_keys[]  = $preset_row['key'];
				}
				continue;
			}

			$is_locked_core = in_array( $submitted_key, $core_keys,  true );
			$is_optional    = in_array( $submitted_key, $optional,   true );
			$is_known       = in_array( $submitted_key, $known_keys, true );

			if ( $is_known ) {
				$key  = $submitted_key;
				$type = $core_types[ $key ];
			} else {
				$submitted_type = isset( $row['type'] ) ? sanitize_key( (string) $row['type'] ) : 'text';
				$type = isset( $types[ $submitted_type ] ) ? $submitted_type : 'text';

				$key = $submitted_key;
				// Custom keys : start with "cf_" prefix. Allocate a random
				// one when missing or when it clashes with a known key.
				if ( $key === '' || in_array( $key, $known_keys, true ) ) {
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
				// Sanitize per type :
				//   - html    -> wp_kses_post to preserve tags (links, images,
				//               headings...) while stripping <script> and
				//               event handlers ; only merchants with edit_posts
				//               reach this UI so the surface stays trusted.
				//   - terms   -> multiline plain text
				//   - default -> single-line plain text
				if ( $type === 'html' ) {
					$labels[ $lang ] = wp_kses_post( $val );
				} elseif ( $type === 'terms' ) {
					$labels[ $lang ] = sanitize_textarea_field( $val );
				} else {
					$labels[ $lang ] = sanitize_text_field( $val );
				}
			}
			// Backfill missing translations from the primary language or the default.
			$primary = $supported_languages[0] ?? 'fr';
			$fallback = $labels[ $primary ] ?? '';
			foreach ( $labels as $lang => $val ) {
				if ( $val === '' ) {
					// Known keys (locked core + optional defaults) have
					// hardcoded labels ; custom keys fall back to whatever
					// the merchant typed in the primary language.
					$labels[ $lang ] = $is_known
						? self::default_label( $key, (string) $lang )
						: $fallback;
				}
			}

			// Options for select / radio / checkboxes (multi-choice).
			$options = [];
			if ( in_array( $type, [ 'select', 'radio', 'checkboxes' ], true ) && isset( $row['options'] ) ) {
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
				// Only the strict core (firstname/lastname/email/terms) is
				// locked. Optional defaults (address / npa / city / country /
				// question) are deletable and re-orderable but keep their
				// pinned key + type when present, so the pay4all-shop
				// customer sync stays functional.
				'locked'   => $is_locked_core,
				// Locked fields stay required. Optional defaults default to
				// required when re-added but the merchant can flip them off
				// via the checkbox once present. HTML fields are pure
				// presentation (no <input>) so `required` is meaningless -
				// force it off to avoid a stray red-star badge in the editor.
				'required' => $is_locked_core ? true : ( $type === 'html' ? false : ! empty( $row['required'] ) ),
				'width'    => $width,
				'labels'   => $labels,
				'options'  => $options,
			];
		}

		// Guarantee the strict core (firstname/lastname/email/terms) always
		// survives even if a merchant hand-edited the POST payload to strip
		// them. Optional defaults are NOT re-injected here — once deleted,
		// they stay deleted until the merchant re-adds them via the picker.
		return self::ensure_core_fields( $out );
	}
}

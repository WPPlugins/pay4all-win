<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** @var int    $contest_id */
/** @var string $lang */
/** @var string $title */
/** @var string $description */
/** @var array<int,array<string,mixed>> $fields  Unified list, in display order. */
/** @var string $primary_language */
/** @var string $button_bg */
/** @var string $button_text */
/** @var string $button_label */
/** @var string $nonce */

use Pay4All\Win\Admin\Contests\FieldBuilder;

// Countries dropdown : per-language names so the visitor sees only the
// label matching their contest lang (no more « Suisse / Schweiz / Svizzera »
// concatenation). Merchants can still filter `pay4all_win_countries` to
// restrict or extend the list ; if the filter returns a flat [ISO => name]
// map (legacy shape), we honour it verbatim. If it returns a nested
// [ISO => [lang => name]] map, we pick the entry matching the visitor's
// language with the primary language as fallback and English as last resort.
$p4all_win_countries_i18n = [
	'CH' => [ 'fr' => 'Suisse',        'de' => 'Schweiz',      'it' => 'Svizzera',       'en' => 'Switzerland' ],
	'FR' => [ 'fr' => 'France',        'de' => 'Frankreich',   'it' => 'Francia',        'en' => 'France' ],
	'DE' => [ 'fr' => 'Allemagne',     'de' => 'Deutschland',  'it' => 'Germania',       'en' => 'Germany' ],
	'IT' => [ 'fr' => 'Italie',        'de' => 'Italien',      'it' => 'Italia',         'en' => 'Italy' ],
	'AT' => [ 'fr' => 'Autriche',      'de' => 'Österreich',   'it' => 'Austria',        'en' => 'Austria' ],
	'BE' => [ 'fr' => 'Belgique',      'de' => 'Belgien',      'it' => 'Belgio',         'en' => 'Belgium' ],
	'LI' => [ 'fr' => 'Liechtenstein', 'de' => 'Liechtenstein','it' => 'Liechtenstein',  'en' => 'Liechtenstein' ],
	'LU' => [ 'fr' => 'Luxembourg',    'de' => 'Luxemburg',    'it' => 'Lussemburgo',    'en' => 'Luxembourg' ],
	'ES' => [ 'fr' => 'Espagne',       'de' => 'Spanien',      'it' => 'Spagna',         'en' => 'Spain' ],
	'PT' => [ 'fr' => 'Portugal',      'de' => 'Portugal',     'it' => 'Portogallo',     'en' => 'Portugal' ],
	'NL' => [ 'fr' => 'Pays-Bas',      'de' => 'Niederlande',  'it' => 'Paesi Bassi',    'en' => 'Netherlands' ],
	'GB' => [ 'fr' => 'Royaume-Uni',   'de' => 'Vereinigtes Königreich', 'it' => 'Regno Unito', 'en' => 'United Kingdom' ],
	'US' => [ 'fr' => 'États-Unis',    'de' => 'Vereinigte Staaten',     'it' => 'Stati Uniti', 'en' => 'United States' ],
];

// Legacy filter contract : merchants that hook `pay4all_win_countries`
// with a flat [ISO => name] map still work. Nested per-language maps are
// honoured too so third-party integrations can localise their custom
// country entries.
$p4all_win_countries_filtered = apply_filters( 'pay4all_win_countries', $p4all_win_countries_i18n );

$p4all_win_countries = [];
foreach ( $p4all_win_countries_filtered as $p4all_win_iso => $p4all_win_val ) {
	if ( is_array( $p4all_win_val ) ) {
		$p4all_win_countries[ $p4all_win_iso ] = (string) (
			$p4all_win_val[ $lang ]
			?? $p4all_win_val[ $primary_language ]
			?? $p4all_win_val['en']
			?? reset( $p4all_win_val )
		);
	} else {
		$p4all_win_countries[ $p4all_win_iso ] = (string) $p4all_win_val;
	}
}

/** Resolve the label for a field in the current language, with fallbacks. */
$p4all_win_label = static function ( array $field, string $current_lang, string $fallback_lang ) : string {
	$labels = isset( $field['labels'] ) && is_array( $field['labels'] ) ? $field['labels'] : [];
	if ( ! empty( $labels[ $current_lang ] ) )  { return (string) $labels[ $current_lang ]; }
	if ( ! empty( $labels[ $fallback_lang ] ) ) { return (string) $labels[ $fallback_lang ]; }
	// Last-resort default from the FieldBuilder registry (core keys only).
	if ( isset( $field['key'] ) ) {
		return FieldBuilder::default_label( (string) $field['key'], $current_lang );
	}
	return '';
};
?>
<section class="pay4all-win-form-wrap"
         data-contest-id="<?php echo (int) $contest_id; ?>"
         data-lang="<?php echo esc_attr( $lang ); ?>">
	<?php if ( $title !== '' ) : ?>
		<h2 class="pay4all-win-form-title"><?php echo esc_html( $title ); ?></h2>
	<?php endif; ?>

	<?php if ( trim( $description ) !== '' ) : ?>
		<div class="pay4all-win-desc"><?php echo \Pay4All\Win\Domain\Contest::description_html( $description ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kses runs inside description_html(). ?></div>
	<?php endif; ?>

	<form class="pay4all-win-form" novalidate>
		<input type="hidden" name="contest_id" value="<?php echo (int) $contest_id; ?>">
		<input type="hidden" name="nonce"      value="<?php echo esc_attr( $nonce ); ?>">
		<input type="hidden" name="lang"       value="<?php echo esc_attr( $lang ); ?>">

		<div class="pay4all-win-form__grid">
		<?php foreach ( $fields as $p4all_win_field ) :
			$p4all_win_key   = (string) ( $p4all_win_field['key']  ?? '' );
			$p4all_win_type  = (string) ( $p4all_win_field['type'] ?? 'text' );
			$p4all_win_req   = ! empty( $p4all_win_field['required'] );
			$p4all_win_lbl   = $p4all_win_label( $p4all_win_field, $lang, $primary_language );
			$p4all_win_star  = $p4all_win_req ? ' *' : '';
			$p4all_win_wcls  = 'pay4all-win-w' . (int) ( $p4all_win_field['width'] ?? 100 );
		?>

			<?php // -- Special core types ---------------------------------- ?>
			<?php if ( $p4all_win_type === 'html' ) : ?>
				<?php // Merchant-provided HTML blob : rendered without a <label>
				      // wrapper (no input, no per-field star) so the block can
				      // hold headings, images, notices etc. as-is. `wp_kses_post`
				      // was applied at save time in FieldBuilder::sanitize so
				      // the payload is already scrubbed of scripts / handlers. ?>
				<div class="pay4all-win-html <?php echo esc_attr( $p4all_win_wcls ); ?>">
					<?php echo wp_kses_post( $p4all_win_lbl ); ?>
				</div>

			<?php elseif ( $p4all_win_type === 'terms' ) : ?>
				<?php // Terms are always required (the whole checkbox validates
				      // the submission) so the trailing « * » adds no info here
				      // and just clutters an already-long paragraph. Kept the
				      // star on ordinary required inputs above. ?>
				<label class="pay4all-win-checkbox">
					<input type="checkbox" name="terms" required>
					<span><?php echo esc_html( $p4all_win_lbl ); ?></span>
				</label>

			<?php elseif ( $p4all_win_key === 'firstname' || $p4all_win_key === 'lastname' ) : ?>
				<?php // Grouped firstname + lastname on the same row for compactness. Emit each independently so drag-and-drop reorder still works. ?>
				<label class="pay4all-win-field <?php echo esc_attr( $p4all_win_wcls ); ?>">
					<span class="pay4all-win-label"><?php echo esc_html( $p4all_win_lbl ); ?><?php echo esc_html( $p4all_win_star ); ?></span>
					<input type="text" name="<?php echo esc_attr( $p4all_win_key ); ?>"
					       autocomplete="<?php echo $p4all_win_key === 'firstname' ? 'given-name' : 'family-name'; ?>"
					       <?php echo $p4all_win_req ? 'required' : ''; ?>>
				</label>

			<?php elseif ( $p4all_win_key === 'email' ) : ?>
				<label class="pay4all-win-field <?php echo esc_attr( $p4all_win_wcls ); ?>">
					<span class="pay4all-win-label"><?php echo esc_html( $p4all_win_lbl ); ?><?php echo esc_html( $p4all_win_star ); ?></span>
					<input type="email" name="email" autocomplete="email" <?php echo $p4all_win_req ? 'required' : ''; ?>>
				</label>

			<?php elseif ( $p4all_win_key === 'phone' ) : ?>
				<label class="pay4all-win-field <?php echo esc_attr( $p4all_win_wcls ); ?>">
					<span class="pay4all-win-label"><?php echo esc_html( $p4all_win_lbl ); ?><?php echo esc_html( $p4all_win_star ); ?></span>
					<input type="tel" name="phone" autocomplete="tel" <?php echo $p4all_win_req ? 'required' : ''; ?>>
				</label>

			<?php elseif ( $p4all_win_key === 'address' ) : ?>
				<label class="pay4all-win-field <?php echo esc_attr( $p4all_win_wcls ); ?>">
					<span class="pay4all-win-label"><?php echo esc_html( $p4all_win_lbl ); ?><?php echo esc_html( $p4all_win_star ); ?></span>
					<input type="text" name="address" autocomplete="street-address" <?php echo $p4all_win_req ? 'required' : ''; ?>>
				</label>

			<?php elseif ( $p4all_win_type === 'npa' ) : ?>
				<label class="pay4all-win-field pay4all-win-field--npa <?php echo esc_attr( $p4all_win_wcls ); ?>">
					<span class="pay4all-win-label"><?php echo esc_html( $p4all_win_lbl ); ?><?php echo esc_html( $p4all_win_star ); ?></span>
					<input type="text" name="pay4allshop_npa" id="pay4allshop_npa"
					       inputmode="numeric" pattern="[A-Za-z0-9 \-]{3,10}"
					       autocomplete="postal-code" <?php echo $p4all_win_req ? 'required' : ''; ?>>
				</label>

			<?php elseif ( $p4all_win_key === 'city' ) : ?>
				<label class="pay4all-win-field <?php echo esc_attr( $p4all_win_wcls ); ?>">
					<span class="pay4all-win-label"><?php echo esc_html( $p4all_win_lbl ); ?><?php echo esc_html( $p4all_win_star ); ?></span>
					<input type="text" name="city" autocomplete="address-level2" <?php echo $p4all_win_req ? 'required' : ''; ?>>
				</label>

			<?php elseif ( $p4all_win_type === 'country' ) : ?>
				<label class="pay4all-win-field <?php echo esc_attr( $p4all_win_wcls ); ?>">
					<span class="pay4all-win-label"><?php echo esc_html( $p4all_win_lbl ); ?><?php echo esc_html( $p4all_win_star ); ?></span>
					<select name="country" autocomplete="country" <?php echo $p4all_win_req ? 'required' : ''; ?>>
						<option value="" disabled selected>--</option>
						<?php foreach ( $p4all_win_countries as $p4all_win_code => $p4all_win_cl ) : ?>
							<option value="<?php echo esc_attr( $p4all_win_code ); ?>">
								<?php echo esc_html( $p4all_win_cl ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</label>

			<?php elseif ( $p4all_win_key === 'question' ) : ?>
				<label class="pay4all-win-field <?php echo esc_attr( $p4all_win_wcls ); ?>">
					<span class="pay4all-win-label"><?php echo esc_html( $p4all_win_lbl ); ?><?php echo esc_html( $p4all_win_star ); ?></span>
					<textarea name="question" rows="3" <?php echo $p4all_win_req ? 'required' : ''; ?>></textarea>
				</label>

			<?php else : ?>
				<?php // -- Merchant-defined custom fields ------------------- ?>
				<?php $p4all_win_name = 'cf[' . $p4all_win_key . ']'; ?>
				<label class="pay4all-win-field <?php echo esc_attr( $p4all_win_wcls ); ?>">
					<span class="pay4all-win-label"><?php echo esc_html( $p4all_win_lbl ); ?><?php echo esc_html( $p4all_win_star ); ?></span>
					<?php switch ( $p4all_win_type ) :
						case 'textarea': ?>
							<textarea name="<?php echo esc_attr( $p4all_win_name ); ?>" rows="3" <?php echo $p4all_win_req ? 'required' : ''; ?>></textarea>
							<?php break;
						case 'select': ?>
							<select name="<?php echo esc_attr( $p4all_win_name ); ?>" <?php echo $p4all_win_req ? 'required' : ''; ?>>
								<option value="" <?php echo $p4all_win_req ? 'disabled selected' : ''; ?>>--</option>
								<?php foreach ( (array) ( $p4all_win_field['options'] ?? [] ) as $p4all_win_opt ) : ?>
									<option value="<?php echo esc_attr( (string) $p4all_win_opt ); ?>">
										<?php echo esc_html( (string) $p4all_win_opt ); ?>
									</option>
								<?php endforeach; ?>
							</select>
							<?php break;
						case 'radio': ?>
							<span class="pay4all-win-radios">
								<?php foreach ( (array) ( $p4all_win_field['options'] ?? [] ) as $p4all_win_opt ) : ?>
									<label class="pay4all-win-radio">
										<input type="radio" name="<?php echo esc_attr( $p4all_win_name ); ?>"
										       value="<?php echo esc_attr( (string) $p4all_win_opt ); ?>"
										       <?php echo $p4all_win_req ? 'required' : ''; ?>>
										<?php echo esc_html( (string) $p4all_win_opt ); ?>
									</label>
								<?php endforeach; ?>
							</span>
							<?php break;
						case 'checkbox': ?>
							<span>
								<input type="checkbox" name="<?php echo esc_attr( $p4all_win_name ); ?>" value="1">
							</span>
							<?php break;
						case 'checkboxes': ?>
							<?php // Multi-choice: name is `cf[key][]` so PHP delivers an
							      // array. `required` is not attached to any individual
							      // checkbox (the browser would then force ALL boxes to be
							      // ticked instead of at least one) — the server-side check
							      // in Submission.php enforces the required rule. ?>
							<span class="pay4all-win-checkboxes">
								<?php foreach ( (array) ( $p4all_win_field['options'] ?? [] ) as $p4all_win_opt ) : ?>
									<label class="pay4all-win-checkbox">
										<input type="checkbox"
										       name="<?php echo esc_attr( $p4all_win_name ); ?>[]"
										       value="<?php echo esc_attr( (string) $p4all_win_opt ); ?>">
										<?php echo esc_html( (string) $p4all_win_opt ); ?>
									</label>
								<?php endforeach; ?>
							</span>
							<?php break;
						default: ?>
							<input type="<?php echo esc_attr( in_array( $p4all_win_type, [ 'text','email','tel','number','date' ], true ) ? $p4all_win_type : 'text' ); ?>"
							       name="<?php echo esc_attr( $p4all_win_name ); ?>"
							       <?php echo $p4all_win_req ? 'required' : ''; ?>>
					<?php endswitch; ?>
				</label>
			<?php endif; ?>

		<?php endforeach; ?>
		</div>

		<?php // Honeypot : visually hidden but reachable by bots. ?>
		<div aria-hidden="true" style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;">
			<label>Website
				<input type="text" name="website_url" tabindex="-1" autocomplete="off">
			</label>
		</div>

		<button type="submit" class="pay4all-win-submit"
		        style="background:<?php echo esc_attr( $button_bg ); ?>;color:<?php echo esc_attr( $button_text ); ?>;">
			<?php echo esc_html( $button_label ); ?>
		</button>

		<p class="pay4all-win-status" role="status" aria-live="polite"></p>
	</form>
</section>

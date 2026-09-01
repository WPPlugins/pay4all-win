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

// Countries dropdown : merchants can filter `pay4all_win_countries` to
// restrict or extend the list without touching the plugin.
$p4all_win_countries = apply_filters( 'pay4all_win_countries', [
	'CH' => 'Suisse / Schweiz / Svizzera',
	'FR' => 'France',
	'DE' => 'Deutschland',
	'IT' => 'Italia',
	'AT' => 'Österreich',
	'BE' => 'België / Belgique',
	'LI' => 'Liechtenstein',
	'LU' => 'Luxembourg',
	'ES' => 'España',
	'PT' => 'Portugal',
	'NL' => 'Nederland',
	'GB' => 'United Kingdom',
	'US' => 'United States',
] );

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
		<div class="pay4all-win-desc"><?php echo wp_kses_post( $description ); ?></div>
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
			<?php if ( $p4all_win_type === 'terms' ) : ?>
				<label class="pay4all-win-checkbox">
					<input type="checkbox" name="terms" required>
					<span><?php echo esc_html( $p4all_win_lbl ); ?><?php echo esc_html( $p4all_win_star ); ?></span>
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

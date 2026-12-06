<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** @var array<int,array<string,mixed>> $fields */
/** @var array<string,string>           $field_types */
/** @var string[]                       $languages */
/** @var string                         $primary_language */

$p4all_win_lang_labels = [
	'fr' => __( 'French',  'pay4all-win' ),
	'de' => __( 'German',  'pay4all-win' ),
	'it' => __( 'Italian', 'pay4all-win' ),
	'en' => __( 'English', 'pay4all-win' ),
	'es' => __( 'Spanish', 'pay4all-win' ),
];

$p4all_win_widths = [ 25, 50, 75, 100 ];
?>
<div class="p4all-win-fields" data-primary-language="<?php echo esc_attr( $primary_language ); ?>">

	<div class="p4all-win-fields__lang-bar">
		<span class="p4all-win-fields__lang-label"><?php esc_html_e( 'Translate in:', 'pay4all-win' ); ?></span>
		<span class="p4all-win-fields__lang-btns">
			<?php foreach ( $languages as $p4all_win_lang ) : ?>
				<button type="button"
				        class="p4all-win-fields__lang-btn <?php echo $p4all_win_lang === $primary_language ? 'is-active' : ''; ?>"
				        data-lang="<?php echo esc_attr( $p4all_win_lang ); ?>">
					<?php echo esc_html( $p4all_win_lang_labels[ $p4all_win_lang ] ?? strtoupper( $p4all_win_lang ) ); ?>
					<em>(<?php echo esc_html( $p4all_win_lang ); ?>)</em>
				</button>
			<?php endforeach; ?>
		</span>
	</div>

	<div id="pay4all-win-fields-list" class="p4all-win-fields__list">
		<?php foreach ( $fields as $p4all_win_idx => $p4all_win_field ) :
			$p4all_win_key      = (string) ( $p4all_win_field['key']    ?? '' );
			$p4all_win_type     = (string) ( $p4all_win_field['type']   ?? 'text' );
			$p4all_win_locked   = ! empty( $p4all_win_field['locked'] );
			$p4all_win_required = ! empty( $p4all_win_field['required'] );
			$p4all_win_width    = (int)    ( $p4all_win_field['width']  ?? 100 );
			$p4all_win_labels   = isset( $p4all_win_field['labels'] ) && is_array( $p4all_win_field['labels'] ) ? $p4all_win_field['labels'] : [];
			$p4all_win_options  = isset( $p4all_win_field['options'] ) && is_array( $p4all_win_field['options'] ) ? implode( "\n", $p4all_win_field['options'] ) : '';
			$p4all_win_shows_options = in_array( $p4all_win_type, [ 'select', 'radio', 'checkboxes' ], true );
			$p4all_win_is_terms      = $p4all_win_type === 'terms';
			// HTML fields hold a per-language HTML blob in `labels` and have
			// no submitted value, so they render like the terms row : textarea
			// per language, no « Required » checkbox.
			$p4all_win_is_html       = $p4all_win_type === 'html';
			$p4all_win_prefix        = 'p4all_win_fields[' . (int) $p4all_win_idx . ']';
			$p4all_win_type_label    = $field_types[ $p4all_win_type ] ?? $p4all_win_type;
		?>
			<div class="p4all-win-fields__row <?php echo $p4all_win_locked ? 'is-locked' : ''; ?>"
			     data-index="<?php echo (int) $p4all_win_idx; ?>">

				<div class="p4all-win-fields__handle" title="<?php esc_attr_e( 'Drag to reorder', 'pay4all-win' ); ?>">
					<span class="dashicons dashicons-menu"></span>
				</div>

				<div class="p4all-win-fields__summary">
					<div class="p4all-win-fields__title">
						<strong class="p4all-win-fields__label-preview" data-labels='<?php echo esc_attr( wp_json_encode( $p4all_win_labels ) ); ?>'>
							<?php echo esc_html( (string) ( $p4all_win_labels[ $primary_language ] ?? $p4all_win_key ) ); ?>
						</strong>
						<span class="p4all-win-fields__meta">
							<span class="p4all-win-fields__type-label"><?php echo esc_html( $p4all_win_type_label ); ?></span>
							<span class="p4all-win-fields__dot">·</span>
							<code class="p4all-win-fields__key"><?php echo esc_html( $p4all_win_key ); ?></code>
						</span>
					</div>
				</div>

				<div class="p4all-win-fields__badges">
					<?php if ( $p4all_win_required ) : ?>
						<span class="p4all-win-badge p4all-win-badge--required"><?php esc_html_e( 'Required', 'pay4all-win' ); ?></span>
					<?php endif; ?>
					<span class="p4all-win-badge p4all-win-badge--width"><?php echo (int) $p4all_win_width; ?> %</span>
				</div>

				<div class="p4all-win-fields__actions">
					<button type="button" class="button p4all-win-fields__toggle">
						<?php esc_html_e( 'Edit', 'pay4all-win' ); ?>
					</button>
					<?php if ( $p4all_win_locked ) : ?>
						<button type="button" class="button p4all-win-fields__delete is-disabled"
						        disabled
						        aria-disabled="true"
						        title="<?php esc_attr_e( 'This field cannot be deleted', 'pay4all-win' ); ?>"
						        aria-label="<?php esc_attr_e( 'This field cannot be deleted', 'pay4all-win' ); ?>">×</button>
					<?php else : ?>
						<button type="button" class="button p4all-win-fields__delete"
						        aria-label="<?php esc_attr_e( 'Delete this field', 'pay4all-win' ); ?>">×</button>
					<?php endif; ?>
				</div>

				<div class="p4all-win-fields__panel" hidden>
					<input type="hidden" name="<?php echo esc_attr( $p4all_win_prefix ); ?>[key]"
					       value="<?php echo esc_attr( $p4all_win_key ); ?>">

					<div class="p4all-win-fields__panel-row">
						<label>
							<span><?php esc_html_e( 'Type', 'pay4all-win' ); ?></span>
							<?php if ( $p4all_win_locked ) : ?>
								<input type="hidden" name="<?php echo esc_attr( $p4all_win_prefix ); ?>[type]"
								       value="<?php echo esc_attr( $p4all_win_type ); ?>">
								<code><?php echo esc_html( $p4all_win_type ); ?></code>
							<?php else : ?>
								<select name="<?php echo esc_attr( $p4all_win_prefix ); ?>[type]"
								        class="p4all-win-fields__type-select">
									<?php foreach ( $field_types as $p4all_win_tkey => $p4all_win_tlabel ) : ?>
										<option value="<?php echo esc_attr( $p4all_win_tkey ); ?>"
										        <?php selected( $p4all_win_type, $p4all_win_tkey ); ?>>
											<?php echo esc_html( $p4all_win_tlabel ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							<?php endif; ?>
						</label>

						<label>
							<span><?php esc_html_e( 'Width', 'pay4all-win' ); ?></span>
							<select name="<?php echo esc_attr( $p4all_win_prefix ); ?>[width]">
								<?php foreach ( $p4all_win_widths as $p4all_win_w ) : ?>
									<option value="<?php echo (int) $p4all_win_w; ?>" <?php selected( $p4all_win_width, $p4all_win_w ); ?>>
										<?php echo (int) $p4all_win_w; ?> %
									</option>
								<?php endforeach; ?>
							</select>
						</label>

						<label class="p4all-win-fields__req-label" <?php echo $p4all_win_is_html ? 'hidden' : ''; ?>>
							<?php if ( $p4all_win_locked ) : ?>
								<input type="hidden" name="<?php echo esc_attr( $p4all_win_prefix ); ?>[required]" value="1">
								<span>✓ <?php esc_html_e( 'Required', 'pay4all-win' ); ?></span>
							<?php elseif ( $p4all_win_is_html ) : ?>
								<?php // HTML fields have no <input>, no required semantics. Emit a hidden 0 so a stale « checked » cookie doesn't sneak in on submit. ?>
								<input type="hidden" name="<?php echo esc_attr( $p4all_win_prefix ); ?>[required]" value="0">
							<?php else : ?>
								<input type="checkbox" name="<?php echo esc_attr( $p4all_win_prefix ); ?>[required]"
								       value="1" <?php checked( $p4all_win_required ); ?>>
								<span><?php esc_html_e( 'Required', 'pay4all-win' ); ?></span>
							<?php endif; ?>
						</label>
					</div>

					<div class="p4all-win-fields__panel-labels">
						<?php foreach ( $languages as $p4all_win_lang ) :
							$p4all_win_val = isset( $p4all_win_labels[ $p4all_win_lang ] ) ? (string) $p4all_win_labels[ $p4all_win_lang ] : '';
						?>
							<div class="p4all-win-fields__label-input" data-lang="<?php echo esc_attr( $p4all_win_lang ); ?>"
							     <?php echo $p4all_win_lang === $primary_language ? '' : 'hidden'; ?>>
								<label>
									<span><?php
										if ( $p4all_win_is_html ) {
											/* translators: %s = language code (fr/de/it/en). */
											echo esc_html( sprintf( __( 'HTML (%s)', 'pay4all-win' ), strtoupper( $p4all_win_lang ) ) );
										} else {
											/* translators: %s = language code (fr/de/it/en). */
											echo esc_html( sprintf( __( 'Label (%s)', 'pay4all-win' ), strtoupper( $p4all_win_lang ) ) );
										}
									?></span>
									<?php if ( $p4all_win_is_terms || $p4all_win_is_html ) : ?>
										<textarea name="<?php echo esc_attr( $p4all_win_prefix ); ?>[labels][<?php echo esc_attr( $p4all_win_lang ); ?>]"
										          rows="<?php echo $p4all_win_is_html ? 6 : 4; ?>" class="p4all-win-fields__label-field"><?php echo esc_textarea( $p4all_win_val ); ?></textarea>
									<?php else : ?>
										<input type="text"
										       name="<?php echo esc_attr( $p4all_win_prefix ); ?>[labels][<?php echo esc_attr( $p4all_win_lang ); ?>]"
										       value="<?php echo esc_attr( $p4all_win_val ); ?>"
										       class="p4all-win-fields__label-field">
									<?php endif; ?>
								</label>
							</div>
						<?php endforeach; ?>
					</div>

					<div class="p4all-win-fields__options" style="<?php echo $p4all_win_shows_options ? '' : 'display:none;'; ?>">
						<label>
							<span><?php esc_html_e( 'Options (one per line)', 'pay4all-win' ); ?></span>
							<textarea name="<?php echo esc_attr( $p4all_win_prefix ); ?>[options]"
							          rows="3"><?php echo esc_textarea( $p4all_win_options ); ?></textarea>
						</label>
					</div>
				</div>
			</div>
		<?php endforeach; ?>
	</div>

	<?php
		// Which pinned optional-default fields are already present so we
		// hide their preset entry from the picker (avoids the merchant
		// re-adding a duplicate « Address » that would land on cf_XXXX).
		$p4all_win_present_keys = [];
		foreach ( $fields as $p4all_win_row_check ) {
			if ( isset( $p4all_win_row_check['key'] ) ) {
				$p4all_win_present_keys[ (string) $p4all_win_row_check['key'] ] = true;
			}
		}
		$p4all_win_preset_options = \Pay4All\Win\Admin\Contests\FieldBuilder::preset_options();
		$p4all_win_preset_types   = \Pay4All\Win\Admin\Contests\FieldBuilder::core_types();

		// Compute which presets are still addable ; when the list is empty
		// (all pinned fields already sit in the contest) we skip rendering
		// the entire <optgroup> so the picker doesn't show an empty
		// « Contact-details field types » heading with no options under it.
		$p4all_win_available_presets = [];
		foreach ( $p4all_win_preset_options as $p4all_win_pkey => $p4all_win_plabel ) {
			if ( ! isset( $p4all_win_present_keys[ $p4all_win_pkey ] ) ) {
				$p4all_win_available_presets[ $p4all_win_pkey ] = $p4all_win_plabel;
			}
		}
	?>
	<div class="p4all-win-fields__add">
		<select id="pay4all-win-fields-newtype">
			<option value=""><?php esc_html_e( '-- Type --', 'pay4all-win' ); ?></option>
			<?php if ( ! empty( $p4all_win_available_presets ) ) : ?>
				<optgroup id="pay4all-win-fields-newtype-presets" label="<?php esc_attr_e( 'Contact-details field types', 'pay4all-win' ); ?>">
					<?php foreach ( $p4all_win_available_presets as $p4all_win_pkey => $p4all_win_plabel ) :
						$p4all_win_preset_labels = [
							'fr' => \Pay4All\Win\Admin\Contests\FieldBuilder::default_label( $p4all_win_pkey, 'fr' ),
							'de' => \Pay4All\Win\Admin\Contests\FieldBuilder::default_label( $p4all_win_pkey, 'de' ),
							'it' => \Pay4All\Win\Admin\Contests\FieldBuilder::default_label( $p4all_win_pkey, 'it' ),
							'en' => \Pay4All\Win\Admin\Contests\FieldBuilder::default_label( $p4all_win_pkey, 'en' ),
							'es' => \Pay4All\Win\Admin\Contests\FieldBuilder::default_label( $p4all_win_pkey, 'es' ),
						];
					?>
						<option value="preset:<?php echo esc_attr( $p4all_win_pkey ); ?>"
						        data-preset-key="<?php echo esc_attr( $p4all_win_pkey ); ?>"
						        data-preset-type="<?php echo esc_attr( $p4all_win_preset_types[ $p4all_win_pkey ] ?? 'text' ); ?>"
						        data-preset-labels="<?php echo esc_attr( wp_json_encode( $p4all_win_preset_labels ) ); ?>">
							<?php echo esc_html( $p4all_win_plabel ); ?>
						</option>
					<?php endforeach; ?>
				</optgroup>
			<?php endif; ?>
			<optgroup label="<?php esc_attr_e( 'Standard field types', 'pay4all-win' ); ?>">
				<?php foreach ( $field_types as $p4all_win_tkey => $p4all_win_tlabel ) : ?>
					<option value="<?php echo esc_attr( $p4all_win_tkey ); ?>">
						<?php echo esc_html( $p4all_win_tlabel ); ?>
					</option>
				<?php endforeach; ?>
			</optgroup>
		</select>
		<button type="button" class="button button-primary" id="pay4all-win-fields-add">
			+ <?php esc_html_e( 'Add a field', 'pay4all-win' ); ?>
		</button>
	</div>

	<?php // Template row cloned by JS when clicking « Add a field ». __i__ placeholder is replaced with a unique index at insertion. ?>
	<script type="text/html" id="pay4all-win-field-row-tpl">
		<div class="p4all-win-fields__row" data-index="__i__">
			<div class="p4all-win-fields__handle" title="<?php echo esc_attr__( 'Drag to reorder', 'pay4all-win' ); ?>">
				<span class="dashicons dashicons-menu"></span>
			</div>
			<div class="p4all-win-fields__summary">
				<div class="p4all-win-fields__title">
					<strong class="p4all-win-fields__label-preview" data-labels="{}">
						<?php echo esc_html__( 'New field', 'pay4all-win' ); ?>
					</strong>
					<span class="p4all-win-fields__meta">
						<span class="p4all-win-fields__type-label">__TYPE_LABEL__</span>
						<span class="p4all-win-fields__dot">·</span>
						<code class="p4all-win-fields__key">cf___i__</code>
					</span>
				</div>
			</div>
			<div class="p4all-win-fields__badges">
				<span class="p4all-win-badge p4all-win-badge--width">100 %</span>
			</div>
			<div class="p4all-win-fields__actions">
				<button type="button" class="button p4all-win-fields__toggle">
					<?php echo esc_html__( 'Edit', 'pay4all-win' ); ?>
				</button>
				<button type="button" class="button p4all-win-fields__delete" aria-label="<?php echo esc_attr__( 'Delete this field', 'pay4all-win' ); ?>">×</button>
			</div>
			<div class="p4all-win-fields__panel">
				<input type="hidden" name="p4all_win_fields[__i__][key]" value="">

				<div class="p4all-win-fields__panel-row">
					<label>
						<span><?php echo esc_html__( 'Type', 'pay4all-win' ); ?></span>
						<select name="p4all_win_fields[__i__][type]" class="p4all-win-fields__type-select">
							<?php foreach ( $field_types as $p4all_win_tkey => $p4all_win_tlabel ) : ?>
								<option value="<?php echo esc_attr( $p4all_win_tkey ); ?>" data-tpl-type="<?php echo esc_attr( $p4all_win_tkey ); ?>">
									<?php echo esc_html( $p4all_win_tlabel ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</label>

					<label>
						<span><?php echo esc_html__( 'Width', 'pay4all-win' ); ?></span>
						<select name="p4all_win_fields[__i__][width]">
							<?php foreach ( $p4all_win_widths as $p4all_win_w ) : ?>
								<option value="<?php echo (int) $p4all_win_w; ?>" <?php selected( 100, $p4all_win_w ); ?>>
									<?php echo (int) $p4all_win_w; ?> %
								</option>
							<?php endforeach; ?>
						</select>
					</label>

					<label class="p4all-win-fields__req-label">
						<input type="checkbox" name="p4all_win_fields[__i__][required]" value="1">
						<span><?php echo esc_html__( 'Required', 'pay4all-win' ); ?></span>
					</label>
				</div>

				<div class="p4all-win-fields__panel-labels">
					<?php foreach ( $languages as $p4all_win_lang ) : ?>
						<div class="p4all-win-fields__label-input" data-lang="<?php echo esc_attr( $p4all_win_lang ); ?>"
						     <?php echo $p4all_win_lang === $primary_language ? '' : 'hidden'; ?>>
							<label>
								<span><?php
									/* translators: %s = language code. */
									echo esc_html( sprintf( __( 'Label (%s)', 'pay4all-win' ), strtoupper( $p4all_win_lang ) ) );
								?></span>
								<input type="text"
								       name="p4all_win_fields[__i__][labels][<?php echo esc_attr( $p4all_win_lang ); ?>]"
								       value="" class="p4all-win-fields__label-field">
							</label>
						</div>
					<?php endforeach; ?>
				</div>

				<div class="p4all-win-fields__options" style="display:none;">
					<label>
						<span><?php echo esc_html__( 'Options (one per line)', 'pay4all-win' ); ?></span>
						<textarea name="p4all_win_fields[__i__][options]" rows="3"></textarea>
					</label>
				</div>
			</div>
		</div>
	</script>
</div>

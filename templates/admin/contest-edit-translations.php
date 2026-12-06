<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** @var string[]              $languages */
/** @var string                $primary */
/** @var array<string,string>  $titles */
/** @var array<string,string>  $descs */
/** @var array<string,string>  $buttons */

$p4all_win_lang_labels = [
	'fr' => __( 'French',  'pay4all-win' ),
	'de' => __( 'German',  'pay4all-win' ),
	'it' => __( 'Italian', 'pay4all-win' ),
	'en' => __( 'English', 'pay4all-win' ),
	'es' => __( 'Spanish', 'pay4all-win' ),
];
?>
<div class="p4all-win-lang-tabs p4all-win-fields">

	<div class="p4all-win-fields__lang-bar" role="tablist">
		<span class="p4all-win-fields__lang-label"><?php esc_html_e( 'Translate in:', 'pay4all-win' ); ?></span>
		<span class="p4all-win-fields__lang-btns">
			<?php foreach ( $languages as $p4all_win_lang ) : ?>
				<button type="button"
				        class="p4all-win-fields__lang-btn p4all-win-lang-tabs__btn <?php echo $p4all_win_lang === $primary ? 'is-active' : ''; ?>"
				        data-target="pay4all-win-lang-<?php echo esc_attr( $p4all_win_lang ); ?>"
				        role="tab">
					<?php echo esc_html( $p4all_win_lang_labels[ $p4all_win_lang ] ?? strtoupper( $p4all_win_lang ) ); ?>
					<em>(<?php echo esc_html( $p4all_win_lang ); ?>)</em>
				</button>
			<?php endforeach; ?>
		</span>
	</div>

	<?php foreach ( $languages as $p4all_win_lang ) : ?>
		<div id="pay4all-win-lang-<?php echo esc_attr( $p4all_win_lang ); ?>"
		     class="p4all-win-lang-tabs__pane <?php echo $p4all_win_lang === $primary ? 'is-active' : ''; ?>"
		     role="tabpanel">

			<p>
				<label for="p4all_win_title_<?php echo esc_attr( $p4all_win_lang ); ?>">
					<strong><?php esc_html_e( 'Contest title', 'pay4all-win' ); ?></strong>
				</label>
				<input type="text" style="width:100%;"
				       id="p4all_win_title_<?php echo esc_attr( $p4all_win_lang ); ?>"
				       name="p4all_win_title_<?php echo esc_attr( $p4all_win_lang ); ?>"
				       value="<?php echo esc_attr( (string) $titles[ $p4all_win_lang ] ); ?>">
			</p>

			<p>
				<label for="p4all_win_desc_<?php echo esc_attr( $p4all_win_lang ); ?>">
					<strong><?php esc_html_e( 'Description', 'pay4all-win' ); ?></strong>
				</label>
				<?php
				wp_editor(
					(string) $descs[ $p4all_win_lang ],
					'p4all_win_desc_' . $p4all_win_lang,
					[
						'textarea_name' => 'p4all_win_desc_' . $p4all_win_lang,
						'textarea_rows' => 8,
						'media_buttons' => false,
						'teeny'         => true,
					]
				);
				?>
			</p>

			<p>
				<label for="p4all_win_button_<?php echo esc_attr( $p4all_win_lang ); ?>">
					<strong><?php esc_html_e( 'Submit button label', 'pay4all-win' ); ?></strong>
				</label>
				<input type="text" style="width:100%;max-width:420px;"
				       id="p4all_win_button_<?php echo esc_attr( $p4all_win_lang ); ?>"
				       name="p4all_win_button_<?php echo esc_attr( $p4all_win_lang ); ?>"
				       value="<?php echo esc_attr( (string) $buttons[ $p4all_win_lang ] ); ?>"
				       placeholder="<?php esc_attr_e( 'Enter the contest', 'pay4all-win' ); ?>">
				<span class="description" style="display:block;margin-top:4px;">
					<?php esc_html_e( 'Leave empty to use the default label.', 'pay4all-win' ); ?>
				</span>
			</p>

		</div>
	<?php endforeach; ?>
</div>

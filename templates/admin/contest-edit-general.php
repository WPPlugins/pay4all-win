<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** @var string $start_at */
/** @var string $end_at */
/** @var int    $winners_count */
/** @var int    $max_entries */
/** @var bool   $show_winners */
/** @var string $status */
/** @var bool   $drawn */
/** @var int    $entries_count */
/** @var string $reentry_frequency */

$p4all_win_status_labels = [
	'draft'     => __( 'Draft (missing dates)', 'pay4all-win' ),
	'scheduled' => __( 'Scheduled', 'pay4all-win' ),
	'active'    => __( 'Active', 'pay4all-win' ),
	'ended'     => __( 'Ended', 'pay4all-win' ),
];

$p4all_win_reentry_labels = [
	'never' => __( 'Never (one entry per e-mail)', 'pay4all-win' ),
	'day'   => __( 'Once per day', 'pay4all-win' ),
	'week'  => __( 'Once per week', 'pay4all-win' ),
	'month' => __( 'Once per month', 'pay4all-win' ),
	'year'  => __( 'Once per year', 'pay4all-win' ),
];
?>
<table class="form-table" role="presentation">
	<tr>
		<th scope="row"><?php esc_html_e( 'Status', 'pay4all-win' ); ?></th>
		<td>
			<strong><?php echo esc_html( $p4all_win_status_labels[ $status ] ?? $status ); ?></strong>
			<?php if ( $drawn ) : ?>
				<span style="margin-left:8px;color:#00a32a;font-weight:600;">
					· <?php esc_html_e( 'Winners drawn', 'pay4all-win' ); ?>
				</span>
			<?php endif; ?>
			<span style="margin-left:12px;color:#646970;">
				· <?php
					/* translators: %d = number of entries. */
					echo esc_html( sprintf( _n( '%d entry', '%d entries', (int) $entries_count, 'pay4all-win' ), (int) $entries_count ) );
				?>
			</span>
		</td>
	</tr>
	<tr>
		<th scope="row">
			<label for="p4all_win_start_at"><?php esc_html_e( 'Start date', 'pay4all-win' ); ?></label>
		</th>
		<td>
			<input type="date" id="p4all_win_start_at" name="p4all_win_start_at"
			       value="<?php echo esc_attr( $start_at ); ?>">
		</td>
	</tr>
	<tr>
		<th scope="row">
			<label for="p4all_win_end_at"><?php esc_html_e( 'End date', 'pay4all-win' ); ?></label>
		</th>
		<td>
			<input type="date" id="p4all_win_end_at" name="p4all_win_end_at"
			       value="<?php echo esc_attr( $end_at ); ?>">
			<p class="description">
				<?php esc_html_e( 'Once the end date is passed, the entry form is replaced by a "Contest ended" panel.', 'pay4all-win' ); ?>
			</p>
		</td>
	</tr>
	<tr>
		<th scope="row">
			<label for="p4all_win_winners_count"><?php esc_html_e( 'Number of winners', 'pay4all-win' ); ?></label>
		</th>
		<td>
			<input type="number" id="p4all_win_winners_count" name="p4all_win_winners_count"
			       min="1" step="1" value="<?php echo esc_attr( (string) $winners_count ); ?>"
			       <?php echo $drawn ? 'readonly' : ''; ?> style="width:100px;">
			<?php if ( $drawn ) : ?>
				<p class="description">
					<?php esc_html_e( 'The winners have already been drawn - reset the draw first to change this number.', 'pay4all-win' ); ?>
				</p>
			<?php else : ?>
				<p class="description">
					<?php esc_html_e( 'How many winners to draw at random when you click the "Draw winners" button.', 'pay4all-win' ); ?>
				</p>
			<?php endif; ?>
		</td>
	</tr>
	<tr>
		<th scope="row">
			<label for="p4all_win_max_entries"><?php esc_html_e( 'Maximum participants', 'pay4all-win' ); ?></label>
		</th>
		<td>
			<input type="number" id="p4all_win_max_entries" name="p4all_win_max_entries"
			       min="0" step="1" value="<?php echo esc_attr( (string) $max_entries ); ?>"
			       style="width:120px;">
			<p class="description">
				<?php esc_html_e( 'Cap on the number of entries. Set to 0 for unlimited. Once reached, the form shows a "Contest full" message.', 'pay4all-win' ); ?>
			</p>
		</td>
	</tr>
	<tr>
		<th scope="row">
			<label for="p4all_win_reentry_frequency"><?php esc_html_e( 'Re-entry frequency', 'pay4all-win' ); ?></label>
		</th>
		<td>
			<select id="p4all_win_reentry_frequency" name="p4all_win_reentry_frequency">
				<?php foreach ( $p4all_win_reentry_labels as $p4all_win_freq_val => $p4all_win_freq_label ) : ?>
					<option value="<?php echo esc_attr( $p4all_win_freq_val ); ?>" <?php selected( $reentry_frequency, $p4all_win_freq_val ); ?>>
						<?php echo esc_html( $p4all_win_freq_label ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<p class="description">
				<?php esc_html_e( 'How often the same e-mail address may enter this contest. « Never » keeps the historical one-entry-per-e-mail rule.', 'pay4all-win' ); ?>
			</p>
		</td>
	</tr>
	<tr>
		<th scope="row"><?php esc_html_e( 'Public results', 'pay4all-win' ); ?></th>
		<td>
			<label>
				<input type="checkbox" name="p4all_win_show_winners" value="1" <?php checked( $show_winners ); ?>>
				<?php esc_html_e( 'Show the winners publicly on the contest page after the draw', 'pay4all-win' ); ?>
			</label>
			<p class="description">
				<?php esc_html_e( 'Displays the first name and the last-name initial (e.g. "Jean D.") to respect privacy.', 'pay4all-win' ); ?>
			</p>
		</td>
	</tr>
</table>

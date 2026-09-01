<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** @var array<string,mixed> $settings */
/** @var bool                $show_languages_tab */
/** @var string[]            $supported_languages_all */

use Pay4All\Win\Admin\Settings\Page as SettingsPage;

$p4all_win_active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( (string) $_GET['tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- tab switch is a read-only UI toggle.
if ( ! in_array( $p4all_win_active_tab, [ 'general', 'languages' ], true ) ) {
	$p4all_win_active_tab = 'general';
}
if ( $p4all_win_active_tab === 'languages' && ! $show_languages_tab ) {
	$p4all_win_active_tab = 'general';
}
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Pay4All WIN - Settings', 'pay4all-win' ); ?></h1>

	<?php if ( isset( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- flash from admin-post redirect. ?>
		<div class="notice notice-success is-dismissible">
			<p><?php esc_html_e( 'Settings saved.', 'pay4all-win' ); ?></p>
		</div>
	<?php endif; ?>

	<h2 class="nav-tab-wrapper">
		<a class="nav-tab <?php echo $p4all_win_active_tab === 'general' ? 'nav-tab-active' : ''; ?>"
		   href="<?php echo esc_url( add_query_arg( [ 'page' => 'pay4all-win-settings', 'tab' => 'general' ], admin_url( 'admin.php' ) ) ); ?>">
			<?php esc_html_e( 'General', 'pay4all-win' ); ?>
		</a>
		<?php if ( $show_languages_tab ) : ?>
			<a class="nav-tab <?php echo $p4all_win_active_tab === 'languages' ? 'nav-tab-active' : ''; ?>"
			   href="<?php echo esc_url( add_query_arg( [ 'page' => 'pay4all-win-settings', 'tab' => 'languages' ], admin_url( 'admin.php' ) ) ); ?>">
				<?php esc_html_e( 'Languages', 'pay4all-win' ); ?>
			</a>
		<?php endif; ?>
	</h2>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:16px;max-width:780px;">
		<input type="hidden" name="action" value="pay4all_win_save_settings">
		<?php wp_nonce_field( SettingsPage::NONCE_ACTION, SettingsPage::NONCE_FIELD ); ?>

		<?php if ( $p4all_win_active_tab === 'general' ) : ?>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">
						<label for="pay4all_win_notify_email"><?php esc_html_e( 'Admin notification e-mail', 'pay4all-win' ); ?></label>
					</th>
					<td>
						<?php
						$p4all_win_notify_value = (string) $settings['notify_email'];
						if ( $p4all_win_notify_value === '' ) {
							$p4all_win_notify_value = (string) get_option( 'admin_email', '' );
						}
						?>
						<input type="email" class="regular-text" id="pay4all_win_notify_email"
						       name="notify_email"
						       value="<?php echo esc_attr( $p4all_win_notify_value ); ?>">
						<p class="description">
							<?php esc_html_e( 'Receives one e-mail per new contest entry. Defaults to the site admin e-mail. Leave empty to disable.', 'pay4all-win' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Default button background', 'pay4all-win' ); ?></th>
					<td>
						<input type="color" name="default_button_bg"
						       value="<?php echo esc_attr( (string) $settings['default_button_bg'] ); ?>">
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Default button text', 'pay4all-win' ); ?></th>
					<td>
						<input type="color" name="default_button_text"
						       value="<?php echo esc_attr( (string) $settings['default_button_text'] ); ?>">
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Default page background', 'pay4all-win' ); ?></th>
					<td>
						<input type="color" name="default_page_bg"
						       value="<?php echo esc_attr( (string) $settings['default_page_bg'] ); ?>">
						<p class="description">
							<?php esc_html_e( 'Applies to the standalone entry page reached by scanning the QR code.', 'pay4all-win' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Default page text', 'pay4all-win' ); ?></th>
					<td>
						<input type="color" name="default_page_text"
						       value="<?php echo esc_attr( (string) $settings['default_page_text'] ); ?>">
						<p class="description">
							<?php esc_html_e( 'Text colour used on the standalone entry page (labels, titles, description).', 'pay4all-win' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Uninstall', 'pay4all-win' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="uninstall_delete_data" value="1"
							       <?php checked( ! empty( $settings['uninstall_delete_data'] ) ); ?>>
							<?php esc_html_e( 'Delete contests, entries and settings when the plugin is uninstalled', 'pay4all-win' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'Off by default. Turn on only if you want a clean removal (no recovery afterwards).', 'pay4all-win' ); ?>
						</p>
					</td>
				</tr>
			</table>

		<?php elseif ( $p4all_win_active_tab === 'languages' ) : ?>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Enabled languages', 'pay4all-win' ); ?></th>
					<td>
						<?php foreach ( $supported_languages_all as $p4all_win_code ) :
							$p4all_win_is_on = in_array( $p4all_win_code, (array) $settings['supported_languages'], true );
						?>
							<label style="margin-right:14px;">
								<input type="checkbox" name="supported_languages[]"
								       value="<?php echo esc_attr( $p4all_win_code ); ?>"
								       <?php checked( $p4all_win_is_on ); ?>>
								<?php echo esc_html( strtoupper( $p4all_win_code ) ); ?>
							</label>
						<?php endforeach; ?>
						<p class="description">
							<?php esc_html_e( 'Pick at least one language. Each contest can then set a title and description per enabled language.', 'pay4all-win' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="pay4all_win_primary_language"><?php esc_html_e( 'Primary language', 'pay4all-win' ); ?></label>
					</th>
					<td>
						<select id="pay4all_win_primary_language" name="primary_language">
							<?php foreach ( $supported_languages_all as $p4all_win_code ) : ?>
								<option value="<?php echo esc_attr( $p4all_win_code ); ?>"
								        <?php selected( (string) $settings['primary_language'], $p4all_win_code ); ?>>
									<?php echo esc_html( strtoupper( $p4all_win_code ) ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<p class="description">
							<?php esc_html_e( 'Used as fallback when a contest is missing a translation.', 'pay4all-win' ); ?>
						</p>
					</td>
				</tr>
			</table>

		<?php endif; ?>

		<p class="submit">
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Save settings', 'pay4all-win' ); ?></button>
		</p>
	</form>
</div>

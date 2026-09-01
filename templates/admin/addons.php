<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** @var bool   $shop_active */
/** @var bool   $twint_active */
/** @var bool   $stripe_active */
/** @var bool   $mypos_active */
/** @var bool   $age_active */
/** @var string $lang */

$p4all_win_cards = [
	[
		'title'  => __( 'Pay4All Shop', 'pay4all-win' ),
		'desc'   => __( 'Order forms + customer directory. Contest entries are auto-synced when Shop is installed.', 'pay4all-win' ),
		'active' => $shop_active,
		'search' => 'pay4all+shop',
		'more'   => add_query_arg( 'lang', $lang, 'https://pay4all.net/p/pay4all-shop' ),
	],
	[
		'title'  => __( 'Pay4All for TWINT', 'pay4all-win' ),
		'desc'   => __( 'Automated TWINT payments on your forms and WooCommerce checkout.', 'pay4all-win' ),
		'active' => $twint_active,
		'search' => 'pay4all+for+twint',
		'more'   => add_query_arg( 'lang', $lang, 'https://pay4all.net/p/twint-woocommerce' ),
	],
	[
		'title'  => __( 'Pay4All Stripe', 'pay4all-win' ),
		'desc'   => __( 'Card payment via Stripe Checkout (Visa, Mastercard, Apple Pay, Google Pay).', 'pay4all-win' ),
		'active' => $stripe_active,
		'search' => 'pay4all+stripe',
		'more'   => add_query_arg( 'lang', $lang, 'https://pay4all.net/p/stripe-form-order' ),
	],
	[
		'title'  => __( 'Pay4All for myPOS', 'pay4all-win' ),
		'desc'   => __( 'Card, TWINT, iDEAL, Satispay via myPOS Virtual - free, no license.', 'pay4all-win' ),
		'active' => $mypos_active,
		'search' => 'pay4all+for+mypos',
		'more'   => add_query_arg( 'lang', $lang, 'https://pay4all.net/p/mypos-form-order' ),
	],
	[
		'title'  => __( 'Pay4All Age Verification', 'pay4all-win' ),
		'desc'   => __( 'Age verification via ID document and selfie, cross-device QR flow.', 'pay4all-win' ),
		'active' => $age_active,
		'search' => 'pay4all+age+verification',
		'more'   => add_query_arg( 'lang', $lang, 'https://pay4all.net/p/shop-age-verification' ),
	],
];
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Pay4All add-ons', 'pay4all-win' ); ?></h1>

	<p style="max-width:780px;color:#555;">
		<?php esc_html_e( 'These plugins complement Pay4All WIN. Each add-on is independent: install only the ones you need.', 'pay4all-win' ); ?>
	</p>

	<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:18px;max-width:1200px;">
		<?php foreach ( $p4all_win_cards as $p4all_win_card ) :
			$p4all_win_install = self_admin_url( 'plugin-install.php?s=' . rawurlencode( (string) $p4all_win_card['search'] ) . '&tab=search&type=term' );
		?>
			<section style="background:#fff;border:1px solid #dcdcde;border-radius:6px;padding:16px 18px;">
				<h2 style="margin-top:0;"><?php echo esc_html( (string) $p4all_win_card['title'] ); ?></h2>
				<p style="color:#555;"><?php echo esc_html( (string) $p4all_win_card['desc'] ); ?></p>

				<?php if ( ! empty( $p4all_win_card['active'] ) ) : ?>
					<p style="margin:14px 0 0;color:#007a2f;">
						<strong>✓ <?php esc_html_e( 'Active on this site.', 'pay4all-win' ); ?></strong>
					</p>
				<?php else : ?>
					<p style="margin:14px 0 0;">
						<a class="button button-primary" href="<?php echo esc_url( $p4all_win_install ); ?>">
							<?php esc_html_e( 'Install from WordPress', 'pay4all-win' ); ?>
						</a>
						<a class="button" href="<?php echo esc_url( (string) $p4all_win_card['more'] ); ?>"
						   target="_blank" rel="noopener noreferrer" style="margin-left:6px;">
							<?php esc_html_e( 'Learn more', 'pay4all-win' ); ?> ↗
						</a>
					</p>
				<?php endif; ?>
			</section>
		<?php endforeach; ?>
	</div>
</div>

<?php
namespace Pay4All\Win\Integrations;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Optional bridge to the Pay4All Shop customer directory.
 *
 * When Pay4All Shop is installed, every contest entry is upserted into the
 * customer table with `source = 'contest'` so the merchant can browse
 * contest participants next to their regular shop customers. When Pay4All
 * Shop is absent, upsert() is a no-op and the plugin keeps running
 * fully standalone.
 */
final class Pay4AllShop {

	public static function is_active() : bool {
		return class_exists( '\\Pay4All\\Form\\Domain\\Customer' )
			&& method_exists( '\\Pay4All\\Form\\Domain\\Customer', 'upsert' );
	}

	/**
	 * @param array{email:string,firstname?:string,lastname?:string,phone?:string,lang?:string,marketing_consent?:bool} $data
	 */
	public static function upsert_customer( array $data ) : void {
		if ( ! self::is_active() ) { return; }

		$payload = [
			'email'         => (string) ( $data['email']     ?? '' ),
			'firstname'     => (string) ( $data['firstname'] ?? '' ),
			'lastname'      => (string) ( $data['lastname']  ?? '' ),
			'phone'         => (string) ( $data['phone']     ?? '' ),
			'lang'          => (string) ( $data['lang']      ?? '' ),
			// Contest terms explicitly cover marketing use (« Votre adresse
			// e-mail pourra également être utilisée pour vous proposer
			// occasionnellement des offres... Vous pouvez vous y opposer à
			// tout moment. »), so submitting the form = opting IN to the
			// shop's newsletter list. Visitors can always opt out later
			// via the unsubscribe link on any newsletter send.
			'opt_out_promo' => 0,
			'source'        => 'contest',
			'is_order'      => false,
		];

		try {
			$customer_id = (int) call_user_func( [ '\\Pay4All\\Form\\Domain\\Customer', 'upsert' ], $payload );

			// Second-pass update for the address block. Customer::upsert()
			// only writes firstname/lastname/phone/lang/opt_out ; every
			// other column (address/npa/city/country) goes through
			// update_by_id() which whitelists them AND silently skips any
			// column that doesn't exist in the shop's schema (standalone
			// free plugin ships without those columns).
			if ( $customer_id > 0 && method_exists( '\\Pay4All\\Form\\Domain\\Customer', 'update_by_id' ) ) {
				$address_payload = array_filter( [
					'address' => isset( $data['address'] ) ? (string) $data['address'] : null,
					'npa'     => isset( $data['npa'] )     ? (string) $data['npa']     : null,
					'city'    => isset( $data['city'] )    ? (string) $data['city']    : null,
					'country' => isset( $data['country'] ) ? (string) $data['country'] : null,
				], static function ( $v ) { return $v !== null && $v !== ''; } );
				if ( ! empty( $address_payload ) ) {
					call_user_func(
						[ '\\Pay4All\\Form\\Domain\\Customer', 'update_by_id' ],
						$customer_id,
						$address_payload
					);
				}
			}
		} catch ( \Throwable $e ) {
			// Never let a shop integration failure break the contest flow.
			if ( function_exists( 'error_log' ) && defined( '\\WP_DEBUG' ) && \WP_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- debug channel only.
				error_log( 'pay4all-win: shop customer upsert failed - ' . $e->getMessage() );
			}
		}
	}
}

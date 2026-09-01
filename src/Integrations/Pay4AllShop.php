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
			// The merchant asked for the contest terms text to carry an
			// opt-out clause on marketing. When the visitor unticked the
			// checkbox we flag opt_out_promo = 1 so the shop's newsletter
			// module skips them by default.
			'opt_out_promo' => empty( $data['marketing_consent'] ) ? 1 : 0,
			'source'        => 'contest',
			'is_order'      => false,
		];

		try {
			call_user_func( [ '\\Pay4All\\Form\\Domain\\Customer', 'upsert' ], $payload );
		} catch ( \Throwable $e ) {
			// Never let a shop integration failure break the contest flow.
			if ( function_exists( 'error_log' ) && WP_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- debug channel only.
				error_log( 'pay4all-win: shop customer upsert failed - ' . $e->getMessage() );
			}
		}
	}
}

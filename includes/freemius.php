<?php
/**
 * Freemius (licensing, Pro trial, checkout) for Tadrik Stock Digest.
 *
 * Works with or without the SDK:
 * - No `freemius/` folder (or no product id yet): tadrik_stock_digest_fs() returns false and the plugin runs as the free build.
 * - SDK in `freemius/` and the product filled in below: tadrik_stock_digest_fs() returns the Freemius object.
 *
 * Where the SDK goes: download it from the Freemius dashboard (or github.com/Freemius/wordpress-sdk)
 * and put it in `tadrik-stock-digest/freemius/` so that `tadrik-stock-digest/freemius/start.php` exists. Then set
 * the id and public key below from the product's Settings > Keys in the Freemius dashboard.
 *
 * @package Tadrik_Stock_Digest
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'tadrik_stock_digest_fs' ) ) {

	/**
	 * The Freemius object, or false when the SDK is not there or not configured.
	 *
	 * @return object|false
	 */
	function tadrik_stock_digest_fs() {
		global $tadrik_stock_digest_fs_instance;

		if ( isset( $tadrik_stock_digest_fs_instance ) ) {
			return $tadrik_stock_digest_fs_instance;
		}

		$tadrik_stock_digest_fs_instance = false;

		// Fill these two from the Freemius dashboard. While they are placeholders, Freemius stays off.
		$product_id = '0';
		$public_key = 'pk_REPLACE_ME';

		$sdk = TADRIK_STOCK_DIGEST_DIR . 'freemius/start.php';
		if ( '0' === $product_id || ! file_exists( $sdk ) ) {
			return $tadrik_stock_digest_fs_instance;
		}

		require_once $sdk;

		if ( ! function_exists( 'fs_dynamic_init' ) ) {
			return $tadrik_stock_digest_fs_instance;
		}

		$tadrik_stock_digest_fs_instance = fs_dynamic_init(
			array(
				'id'                  => $product_id,
				'slug'                => 'tadrik-stock-digest',
				'type'                => 'plugin',
				'public_key'          => $public_key,
				'is_premium'          => false,
				'premium_suffix'      => 'Pro',
				'has_premium_version' => true,
				'has_addons'          => false,
				'has_paid_plans'      => true,
				'trial'               => array(
					'days'               => 14,
					'is_require_payment' => false,
				),
				'menu'                => array(
					'slug'    => 'tadrik-stock-digest',
					'parent'  => array(
						'slug' => 'woocommerce',
					),
					'contact' => false,
					'support' => false,
				),
			)
		);

		do_action( 'tadrik_stock_digest_fs_loaded' );

		return $tadrik_stock_digest_fs_instance;
	}

	// Start it now, before anything else, as Freemius expects.
	tadrik_stock_digest_fs();
}

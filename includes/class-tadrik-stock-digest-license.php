<?php
/**
 * Licence state. The plugin only reads it; Pro code is not in the free build at all.
 *
 * @package Tadrik_Stock_Digest
 */

defined( 'ABSPATH' ) || exit;

/**
 * Licence helpers.
 */
final class Tadrik_Stock_Digest_License {

	/**
	 * The Freemius object, or false.
	 *
	 * @return object|false
	 */
	private static function fs() {
		return function_exists( 'tadrik_stock_digest_fs' ) ? tadrik_stock_digest_fs() : false;
	}

	/**
	 * True when this site may use Pro code.
	 *
	 * @return bool
	 */
	public static function is_pro() {
		try {
			$fs = self::fs();
			if ( $fs && method_exists( $fs, 'can_use_premium_code' ) ) {
				return (bool) $fs->can_use_premium_code();
			}
		} catch ( \Throwable $e ) {
			return false;
		}
		return false;
	}

	/**
	 * Where the Pro link goes.
	 *
	 * @return string
	 */
	public static function upgrade_url() {
		try {
			$fs = self::fs();
			if ( $fs && method_exists( $fs, 'get_upgrade_url' ) ) {
				return (string) $fs->get_upgrade_url();
			}
		} catch ( \Throwable $e ) {
			return 'https://tadrik.com/stock-digest/';
		}
		return 'https://tadrik.com/stock-digest/';
	}

	/**
	 * Where "Try Pro free" goes.
	 *
	 * @return string
	 */
	public static function trial_url() {
		try {
			$fs = self::fs();
			if ( $fs && method_exists( $fs, 'get_trial_url' ) ) {
				return (string) $fs->get_trial_url();
			}
		} catch ( \Throwable $e ) {
			return self::upgrade_url();
		}
		return self::upgrade_url();
	}
}

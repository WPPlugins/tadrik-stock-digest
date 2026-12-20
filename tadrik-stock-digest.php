<?php
/**
 * Plugin Name:          Tadrik Restock – Low Stock & Dead Stock Email Report for WooCommerce
 * Description:          One daily or weekly email with what is out, low, selling fast or not selling, and what your stock is worth.
 * Version:              1.0.2
 * Requires at least:    6.5
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * Author:               Tadrik
 * Author URI:           https://tadrik.com/
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          tadrik-stock-digest
 * Domain Path:          /languages
 * WC requires at least: 8.6
 * WC tested up to:      11.4
 *
 * @package Tadrik_Stock_Digest
 */

defined( 'ABSPATH' ) || exit;

// A second copy of this plugin (for example the free and the Pro folder both active) does nothing.
if ( defined( 'TADRIK_STOCK_DIGEST_VERSION' ) ) {
	return;
}

define( 'TADRIK_STOCK_DIGEST_VERSION', '1.0.2' );
define( 'TADRIK_STOCK_DIGEST_FILE', __FILE__ );
define( 'TADRIK_STOCK_DIGEST_DIR', plugin_dir_path( __FILE__ ) );
define( 'TADRIK_STOCK_DIGEST_URL', plugin_dir_url( __FILE__ ) );

// Freemius first, before anything else runs. Works with or without the freemius/ folder.
require_once TADRIK_STOCK_DIGEST_DIR . 'includes/freemius.php';
require_once TADRIK_STOCK_DIGEST_DIR . 'includes/class-tadrik-stock-digest-uninstall.php';

/*
 * Clean-up when the plugin is deleted. With Freemius active it runs on Freemius's own
 * "after_uninstall" event (Freemius needs that slot, so there is no uninstall.php).
 * Without it, WordPress's uninstall hook does the same.
 */
if ( function_exists( 'tadrik_stock_digest_fs' ) && tadrik_stock_digest_fs() ) {
	tadrik_stock_digest_fs()->add_action( 'after_uninstall', array( 'Tadrik_Stock_Digest_Uninstall', 'run' ) );
} else {
	register_uninstall_hook( __FILE__, array( 'Tadrik_Stock_Digest_Uninstall', 'run' ) );
}

add_action( 'before_woocommerce_init', 'tadrik_stock_digest_declare_compatibility' );

/**
 * Tell WooCommerce this plugin works with order storage in its own tables (HPOS)
 * and with the block cart and checkout.
 */
function tadrik_stock_digest_declare_compatibility() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', TADRIK_STOCK_DIGEST_FILE, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', TADRIK_STOCK_DIGEST_FILE, true );
	}
}

add_action( 'plugins_loaded', 'tadrik_stock_digest_boot' );

/**
 * Load the plugin once WooCommerce is available.
 */
function tadrik_stock_digest_boot() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'tadrik_stock_digest_missing_woocommerce_notice' );
		return;
	}

	require_once TADRIK_STOCK_DIGEST_DIR . 'includes/class-tadrik-stock-digest.php';

	Tadrik_Stock_Digest::instance()->init();
}

/**
 * Shown when WooCommerce is missing. The plugin then loads nothing else.
 */
function tadrik_stock_digest_missing_woocommerce_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	echo '<div class="notice notice-error"><p>';
	echo esc_html__( 'Tadrik Stock Digest needs WooCommerce. Install and activate WooCommerce to use it.', 'tadrik-stock-digest' );
	echo '</p></div>';
}

register_activation_hook( __FILE__, 'tadrik_stock_digest_activate' );
register_deactivation_hook( __FILE__, 'tadrik_stock_digest_deactivate' );

/**
 * Activation: schedule the first cron run.
 */
function tadrik_stock_digest_activate() {
	if ( class_exists( 'WooCommerce' ) ) {
		require_once TADRIK_STOCK_DIGEST_DIR . 'includes/class-tadrik-stock-digest.php';
		require_once TADRIK_STOCK_DIGEST_DIR . 'includes/class-tadrik-stock-digest-sender.php';
		require_once TADRIK_STOCK_DIGEST_DIR . 'includes/class-tadrik-stock-digest-collector.php';
		require_once TADRIK_STOCK_DIGEST_DIR . 'includes/engine/class-tadrik-stock-digest-settings.php';
		require_once TADRIK_STOCK_DIGEST_DIR . 'includes/engine/class-tadrik-stock-digest-schedule.php';
		require_once TADRIK_STOCK_DIGEST_DIR . 'includes/engine/class-tadrik-stock-digest-report.php';

		Tadrik_Stock_Digest_Sender::reschedule();
	}
}

/**
 * Deactivation: clear the cron hook.
 */
function tadrik_stock_digest_deactivate() {
	wp_clear_scheduled_hook( 'tadrik_stock_digest_send' );
}

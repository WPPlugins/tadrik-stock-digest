<?php
/**
 * Wires the plugin's parts together.
 *
 * Every part is optional: a file that isn't there, or a class that doesn't exist, is skipped.
 * That is what lets the free build (no `pro__premium_only/` folder) and a build with only
 * some parts written both load without a fatal error.
 *
 * @package Tadrik_Stock_Digest
 */

defined( 'ABSPATH' ) || exit;

/**
 * Main plugin class.
 */
final class Tadrik_Stock_Digest {

	/**
	 * Files to load, relative to includes/, in this order. PRODUCT-SPECIFIC.
	 */
	const FILES = array(
		'class-tadrik-stock-digest-collector.php',
		'class-tadrik-stock-digest-sender.php',
		'class-tadrik-stock-digest-admin.php',
	);

	/**
	 * Folders of plain PHP (no WordPress calls) to load, relative to includes/.
	 * Within each: interface-*.php, then class-*.php, then conditions/ and actions/.
	 * PRODUCT-SPECIFIC.
	 */
	const PURE_DIRS = array( 'engine' );

	/**
	 * Parts to start, by name: 'always' on every request, 'admin' only in wp-admin.
	 * The class is Tadrik_Stock_Digest_ plus the name in Title_Case ('admin-page' becomes Admin_Page).
	 * A part's init() registers its hooks. PRODUCT-SPECIFIC.
	 */
	const PARTS = array(
		'sender' => 'always',
		'admin'  => 'admin',
	);

	/**
	 * The one instance.
	 *
	 * @var Tadrik_Stock_Digest|null
	 */
	private static $instance = null;

	/**
	 * Started parts, by name.
	 *
	 * @var array
	 */
	private $parts = array();

	/**
	 * Get the one instance.
	 *
	 * @return Tadrik_Stock_Digest
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * A started part, or null when it isn't there (yet).
	 *
	 * @param string $name Part name, for example 'admin-page'.
	 * @return object|null
	 */
	public function part( $name ) {
		return isset( $this->parts[ $name ] ) ? $this->parts[ $name ] : null;
	}

	/**
	 * Load the files and register the hooks.
	 */
	public function init() {
		$this->load_files();
		$this->boot_pro();
		$this->start_parts();

		if ( is_admin() ) {
			require_once TADRIK_STOCK_DIGEST_DIR . 'includes/tadrik/class-tadrik-stock-digest-more-tools.php';
			require_once TADRIK_STOCK_DIGEST_DIR . 'includes/class-tadrik-stock-digest-menu.php';
			require_once TADRIK_STOCK_DIGEST_DIR . 'includes/class-tadrik-stock-digest-review-ask.php';
			require_once TADRIK_STOCK_DIGEST_DIR . 'includes/class-tadrik-stock-digest-survey.php';

			( new Tadrik_Stock_Digest_Menu() )->init();
			( new Tadrik_Stock_Digest_Review_Ask() )->init();
			( new Tadrik_Stock_Digest_Survey() )->init();

			add_filter( 'plugin_action_links_' . plugin_basename( TADRIK_STOCK_DIGEST_FILE ), array( $this, 'action_links' ) );
		}
	}

	/**
	 * Add a link to the plugin's page on the Plugins screen.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public function action_links( $links ) {
		$link = '<a href="' . esc_url( Tadrik_Stock_Digest_Menu::url() ) . '">' . esc_html__( 'Stock Digest', 'tadrik-stock-digest' ) . '</a>';
		array_unshift( $links, $link );
		return $links;
	}

	/**
	 * Require the product's files, then the Pro loader if it's in this build.
	 */
	private function load_files() {
		// The licence class is needed on every request (Pro check), not only in wp-admin.
		require_once TADRIK_STOCK_DIGEST_DIR . 'includes/class-tadrik-stock-digest-license.php';

		$dir = TADRIK_STOCK_DIGEST_DIR . 'includes/';

		foreach ( self::PURE_DIRS as $pure ) {
			$this->require_pure_dir( $dir . trailingslashit( $pure ) );
		}
		foreach ( self::FILES as $file ) {
			if ( file_exists( $dir . $file ) ) {
				require_once $dir . $file;
			}
		}

		// Pro code exists only in the Pro build. Its pure PHP folder follows the free one.
		$pro_dir = $dir . 'pro__premium_only/';
		if ( is_dir( $pro_dir ) ) {
			$this->require_pure_dir( $pro_dir . 'engine/' );
			$pro_files = glob( $pro_dir . 'class-*.php' );
			if ( $pro_files ) {
				sort( $pro_files );
				foreach ( $pro_files as $file ) {
					require_once $file;
				}
			}
		}
	}

	/**
	 * Load a folder of plain PHP in dependency order.
	 *
	 * @param string $base Folder path with a trailing slash.
	 */
	private function require_pure_dir( $base ) {
		if ( ! is_dir( $base ) ) {
			return;
		}
		foreach ( array( 'interface-*.php', 'class-*.php', 'conditions/*.php', 'actions/*.php' ) as $pattern ) {
			$files = glob( $base . $pattern );
			if ( ! $files ) {
				continue;
			}
			sort( $files );
			foreach ( $files as $file ) {
				require_once $file;
			}
		}
	}

	/**
	 * Let the Pro loader register itself (Pro build only).
	 */
	private function boot_pro() {
		if ( class_exists( 'Tadrik_Stock_Digest_Pro' ) && method_exists( 'Tadrik_Stock_Digest_Pro', 'boot' ) ) {
			Tadrik_Stock_Digest_Pro::boot();
		}
	}

	/**
	 * Create each part and let it register its hooks.
	 */
	private function start_parts() {
		foreach ( self::PARTS as $name => $where ) {
			if ( 'admin' === $where && ! is_admin() ) {
				continue;
			}
			$class = 'Tadrik_Stock_Digest_' . str_replace( ' ', '_', ucwords( str_replace( '-', ' ', $name ) ) );
			if ( ! class_exists( $class ) ) {
				continue;
			}
			$part = new $class();
			if ( method_exists( $part, 'init' ) ) {
				$part->init();
			}
			$this->parts[ $name ] = $part;
		}
	}
}

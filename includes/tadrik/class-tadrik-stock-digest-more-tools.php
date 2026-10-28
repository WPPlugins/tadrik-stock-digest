<?php
/**
 * The "More Tadrik tools" page: the shared template page, the same in every Tadrik plugin.
 *
 * Static list (stamped from product/wp-template/tools.json). No remote request, no tracking,
 * and no notice or banner anywhere outside this page.
 *
 * @package Tadrik_Stock_Digest
 */

defined( 'ABSPATH' ) || exit;

/**
 * Lists the other Tadrik plugins.
 */
final class Tadrik_Stock_Digest_More_Tools {

	/**
	 * The tools: slug, name, one line, page on tadrik.com, the constant that is defined when
	 * the tool is active, and whether it is listed on WordPress.org.
	 *
	 * @return array
	 */
	public static function tools() {
		return array(
			array(
				'slug'     => 'tadrik-po-inbox',
				'name'     => 'Tadrik Inbox',
				'line'     => __( 'Orders your trade customers email you become draft WooCommerce orders at their wholesale prices.', 'tadrik-stock-digest' ),
				'url'      => 'https://tadrik.com/',
				'constant' => 'TADRIK_PO_INBOX_VERSION',
				'listed'   => true,
			),
			array(
				'slug'     => 'tadrik-checkout-rules',
				'name'     => 'Tadrik Checkout Rules',
				'line'     => __( 'Show each customer only the payment and shipping methods that fit, and stop the orders you can\'t take.', 'tadrik-stock-digest' ),
				'url'      => 'https://tadrik.com/checkout-rules/',
				'constant' => 'TADRIK_CHECKOUT_RULES_VERSION',
				'listed'   => true,
			),
		);
	}

	/**
	 * Print the page content (inside the plugin's tab).
	 */
	public static function render() {
		add_thickbox();
		wp_register_style( 'tadrik-stock-digest-more-tools', false, array(), TADRIK_STOCK_DIGEST_VERSION );
		wp_enqueue_style( 'tadrik-stock-digest-more-tools' );
		wp_add_inline_style(
			'tadrik-stock-digest-more-tools',
			'.tadrik-tools{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px;margin:16px 0}'
			. '.tadrik-tools .card{margin:0;max-width:none;display:flex;flex-direction:column;gap:8px}'
			. '.tadrik-tools .card h3{margin:0}.tadrik-tools .card p{margin:0;flex:1}'
			. '.tadrik-tools .tadrik-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}'
		);

		echo '<p>' . esc_html__( 'Small tools for WooCommerce stores, one job each. One support address for all of them: hello@tadrik.com.', 'tadrik-stock-digest' ) . '</p>';
		echo '<div class="tadrik-tools">';

		foreach ( self::tools() as $tool ) {
			self::render_tool( $tool );
		}

		echo '</div>';
		echo '<p><a href="' . esc_url( 'https://tadrik.com/' ) . '" target="_blank" rel="noopener">' . esc_html__( 'tadrik.com', 'tadrik-stock-digest' ) . '</a></p>';
	}

	/**
	 * Print one tool card.
	 *
	 * @param array $tool One entry of tools().
	 */
	private static function render_tool( $tool ) {
		$is_self   = 'tadrik-stock-digest' === $tool['slug'];
		$installed = defined( $tool['constant'] );

		echo '<div class="card"><h3>' . esc_html( $tool['name'] ) . '</h3>';
		echo '<p>' . esc_html( $tool['line'] ) . '</p>';
		echo '<div class="tadrik-actions">';

		if ( $is_self ) {
			echo '<strong>' . esc_html__( "You're using it", 'tadrik-stock-digest' ) . '</strong>';
		} elseif ( $installed ) {
			echo '<strong>' . esc_html__( 'Installed', 'tadrik-stock-digest' ) . '</strong>';
		} elseif ( $tool['listed'] && current_user_can( 'install_plugins' ) ) {
			$modal = add_query_arg(
				array(
					'tab'       => 'plugin-information',
					'plugin'    => $tool['slug'],
					'TB_iframe' => 'true',
					'width'     => 600,
					'height'    => 550,
				),
				admin_url( 'plugin-install.php' )
			);
			echo '<a class="button button-primary thickbox open-plugin-details-modal" href="' . esc_url( $modal ) . '" aria-label="' . esc_attr(
				/* translators: %s: plugin name. */
				sprintf( __( 'Get %s free', 'tadrik-stock-digest' ), $tool['name'] )
			) . '">' . esc_html__( 'Get it free', 'tadrik-stock-digest' ) . '</a>';
		}

		if ( ! $is_self ) {
			echo '<a href="' . esc_url( $tool['url'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Learn more', 'tadrik-stock-digest' ) . '</a>';
		}

		echo '</div></div>';
	}
}

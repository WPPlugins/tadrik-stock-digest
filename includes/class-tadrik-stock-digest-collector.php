<?php
/**
 * Collects product and sales data from WooCommerce for the stock digest.
 *
 * @package Tadrik_Stock_Digest
 */

defined( 'ABSPATH' ) || exit;

/**
 * Product data collector.
 */
final class Tadrik_Stock_Digest_Collector {

	/**
	 * Collect product rows for the report.
	 *
	 * @param int   $now      Current Unix timestamp.
	 * @param array $settings Sanitized settings array.
	 * @return array List of product rows for Tadrik_Stock_Digest_Report::build().
	 */
	public static function collect( $now, array $settings ) {
		$window_days = isset( $settings['window_days'] ) ? (int) $settings['window_days'] : 30;
		$dead_days   = isset( $settings['dead_days'] ) ? (int) $settings['dead_days'] : 90;
		$max_days    = max( $window_days, $dead_days );

		// Get orders in completed or processing status within the lookback window.
		$orders = self::get_order_ids_in_window( $now, $max_days );

		// Aggregate units sold and last_sold per product/variation ID.
		$units_sold = array();
		$last_sold  = array();

		foreach ( $orders as $order_id ) {
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				continue;
			}
			$order_date = $order->get_date_created();
			$order_ts   = $order_date ? $order_date->getTimestamp() : 0;

			foreach ( $order->get_items() as $item ) {
				if ( ! $item->is_type( 'line_item' ) ) {
					continue;
				}
				$product_id = $item->get_product_id();
				$variation_id = $item->get_variation_id();
				$qty = (int) $item->get_quantity();
				$key = $variation_id ? $variation_id : $product_id;

				if ( $key <= 0 ) {
					continue;
				}

				// units_sold: only within window_days.
				if ( $order_ts >= $now - ( $window_days * 86400 ) ) {
					$units_sold[ $key ] = isset( $units_sold[ $key ] ) ? $units_sold[ $key ] + $qty : $qty;
				}

				// last_sold: latest order timestamp across the full lookback.
				if ( ! isset( $last_sold[ $key ] ) || $order_ts > $last_sold[ $key ] ) {
					$last_sold[ $key ] = $order_ts;
				}
			}
		}

		// Products with stock management on (simple and variation), 200 at a time: each page becomes rows
		// before the next loads, so a big catalogue never holds every product object at once.
		$rows     = array();
		$page     = 1;
		$per_page = 200;

		do {
			$products = wc_get_products(
				array(
					'type'         => array( 'simple', 'variation' ),
					'manage_stock' => true,
					'limit'        => $per_page,
					'page'         => $page,
					'return'       => 'objects',
				)
			);

			foreach ( $products as $product ) {
				// Skip variations whose stock is managed by the parent.
				if ( 'variation' === $product->get_type() ) {
					$manage_stock = $product->get_manage_stock();
					if ( 'parent' === $manage_stock ) {
						continue;
					}
				}

				$stock = $product->get_stock_quantity();
				if ( null === $stock ) {
					continue;
				}

				$id = $product->get_id();
				$variation_id = $product->get_parent_id() ? $id : 0;
				$key = $variation_id ? $variation_id : $id;

				$low_threshold = $product->get_low_stock_amount();
				if ( '' === $low_threshold ) {
					$low_threshold = null;
				} else {
					$low_threshold = (int) $low_threshold;
				}

				// Cost: first non-empty of get_cogs_value(), _wc_cog_cost, _alg_wc_cog_cost.
				$cost = null;
				if ( method_exists( $product, 'get_cogs_value' ) ) {
					$cogs = $product->get_cogs_value();
					if ( '' !== $cogs && null !== $cogs ) {
						$cost = (float) $cogs;
					}
				}
				if ( null === $cost ) {
					$meta_cost = $product->get_meta( '_wc_cog_cost', true );
					if ( '' !== $meta_cost && null !== $meta_cost ) {
						$cost = (float) $meta_cost;
					}
				}
				if ( null === $cost ) {
					$meta_cost = $product->get_meta( '_alg_wc_cog_cost', true );
					if ( '' !== $meta_cost && null !== $meta_cost ) {
						$cost = (float) $meta_cost;
					}
				}

				$price = $product->get_price();
				$price = ( '' !== $price && null !== $price ) ? (float) $price : null;

				$created = $product->get_date_created();
				$created_ts = $created ? $created->getTimestamp() : 0;

				// Categories: product_cat term IDs (variation uses parent's categories).
				// wc_get_product_cat_ids() reads the term cache that wc_get_products() primed: no query per product.
				$cat_owner = ( 'variation' === $product->get_type() && $product->get_parent_id() ) ? $product->get_parent_id() : $id;
				$cat_ids   = array_map( 'intval', (array) wc_get_product_cat_ids( $cat_owner ) );

				$rows[] = array(
					'id'             => $id,
					'name'           => $product->get_name(),
					'sku'            => $product->get_sku(),
					'type'           => $product->get_type(),
					'manage_stock'   => true,
					'stock'          => wc_stock_amount( $stock ),
					'low_threshold'  => $low_threshold,
					'cost'           => $cost,
					'price'          => $price,
					'units_sold'     => isset( $units_sold[ $key ] ) ? $units_sold[ $key ] : 0,
					'last_sold'      => isset( $last_sold[ $key ] ) ? $last_sold[ $key ] : null,
					'created'        => $created_ts,
					'categories'     => $cat_ids,
				);
			}
			$page++;
		} while ( count( $products ) === $per_page );

		return $rows;
	}

	/**
	 * Get order IDs in the given window, paginated.
	 *
	 * @param int $now      Current Unix timestamp.
	 * @param int $max_days Maximum days to look back.
	 * @return array Order IDs.
	 */
	private static function get_order_ids_in_window( $now, $max_days ) {
		$after_ts = $now - ( $max_days * DAY_IN_SECONDS );

		$order_ids = array();
		$page     = 1;
		$per_page = 200;

		while ( true ) {
			$orders = wc_get_orders(
				array(
					'status'       => array( 'wc-completed', 'wc-processing' ),
					'date_created' => '>=' . $after_ts,
					'limit'        => $per_page,
					'page'         => $page,
					'return'       => 'ids',
				)
			);

			if ( empty( $orders ) ) {
				break;
			}

			$order_ids = array_merge( $order_ids, $orders );

			if ( count( $orders ) < $per_page ) {
				break;
			}

			$page++;
		}

		return $order_ids;
	}
}
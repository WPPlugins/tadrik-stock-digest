<?php
defined( 'ABSPATH' ) || exit;

/**
 * Report builder for the Stock Digest plugin.
 *
 * @package Tadrik_Stock_Digest
 */
final class Tadrik_Stock_Digest_Report {

	/**
	 * Build the stock report.
	 *
	 * @param array $products List of product rows.
	 * @param array $settings Sanitized settings.
	 * @param int   $now      Current Unix timestamp.
	 * @return array Report data.
	 */
	public static function build( array $products, array $settings, $now ) {
		$tracked      = array();
		$out_of_stock = array();
		$low_stock    = array();
		$reorder      = array();
		$dead_stock   = array();

		$dead_cutoff   = $now - ( $settings['dead_days'] * 86400 );
		$window_days   = $settings['window_days'];
		$cover_days    = $settings['cover_days'];
		$value_basis   = $settings['value_basis'];
		$low_threshold = $settings['low_threshold'];

		foreach ( $products as $product ) {
			// Rule 1: Tracked = manage_stock is true and type is not 'variable' and stock is not null
			if ( ! $product['manage_stock'] || 'variable' === $product['type'] || null === $product['stock'] ) {
				continue;
			}

			$tracked[] = $product;

			// Rule 2: threshold
			$threshold = null !== $product['low_threshold'] ? $product['low_threshold'] : $low_threshold;

			$stock         = $product['stock'];
			$units_sold    = isset( $product['units_sold'] ) ? $product['units_sold'] : 0;
			$last_sold     = isset( $product['last_sold'] ) ? $product['last_sold'] : null;
			$created       = isset( $product['created'] ) ? $product['created'] : 0;
			$cost          = isset( $product['cost'] ) ? $product['cost'] : null;
			$price         = isset( $product['price'] ) ? $product['price'] : null;
			$name          = $product['name'];
			$sku           = $product['sku'];
			$id            = $product['id'];

			// Pace and days_of_cover
			$pace = 0;
			if ( $window_days > 0 ) {
				$pace = $units_sold / $window_days;
			}

			$days_of_cover_unrounded = null;
			$days_of_cover = null;
			if ( $pace > 0 && $stock > 0 ) {
				$days_of_cover_unrounded = $stock / $pace;
				$days_of_cover = round( $days_of_cover_unrounded, 1 );
			}

			// Unit value and row value
			$unit_value = 'price' === $value_basis ? $price : $cost;

			$row_value = null;
			if ( $stock > 0 ) {
				if ( null !== $unit_value ) {
					$row_value = round( $stock * $unit_value, 2 );
				}
			} else {
				$row_value = 0.0;
			}

			$base_row = array(
				'id'             => (int) $id,
				'name'           => $name,
				'sku'            => $sku,
				'stock'          => $stock,
				'threshold'      => (int) $threshold,
				'units_sold'     => (int) $units_sold,
				'days_of_cover'  => $days_of_cover,
				'value'          => $row_value,
				'_days_of_cover_unrounded' => $days_of_cover_unrounded,
			);

			// Rule 3: Out of stock
			if ( $stock <= 0 ) {
				$out_of_stock[] = $base_row;
				continue;
			}

			// Rule 4: Low stock
			if ( $stock <= $threshold ) {
				$low_stock[] = $base_row;
			}

			// Rule 6: Reorder
			if ( $pace > 0 && null !== $days_of_cover_unrounded && $days_of_cover_unrounded < $cover_days ) {
				$reorder[] = $base_row;
			}

			// Rule 7: Dead stock
			if ( $created <= $dead_cutoff && ( null === $last_sold || $last_sold <= $dead_cutoff ) ) {
				$dead_stock[] = $base_row;
			}
		}

		// Sort out_of_stock: units_sold desc, name asc (strcasecmp), id asc
		usort( $out_of_stock, array( __CLASS__, 'sort_out_of_stock' ) );

		// Sort low_stock: stock asc, name asc, id asc
		usort( $low_stock, array( __CLASS__, 'sort_low_stock' ) );

		// Sort reorder: days_of_cover asc (unrounded), name asc, id asc
		usort( $reorder, array( __CLASS__, 'sort_reorder' ) );

		// Sort dead_stock: value desc (null = 0), name asc, id asc
		usort( $dead_stock, array( __CLASS__, 'sort_dead_stock' ) );

		// Value calculation
		$total_value    = 0.0;
		$missing_cost   = 0;

		foreach ( $tracked as $product ) {
			if ( null === $product['stock'] || $product['stock'] <= 0 ) {
				continue;
			}

			$unit_value = 'price' === $value_basis
				? ( isset( $product['price'] ) ? $product['price'] : null )
				: ( isset( $product['cost'] ) ? $product['cost'] : null );

			if ( null === $unit_value ) {
				$missing_cost++;
			} else {
				$total_value += $product['stock'] * $unit_value;
			}
		}

		$total_value = round( $total_value, 2 );

		// Strip internal fields from output rows
		$clean_row = function( $row ) {
			unset( $row['_days_of_cover_unrounded'] );
			return $row;
		};

		$out_of_stock = array_map( $clean_row, $out_of_stock );
		$low_stock    = array_map( $clean_row, $low_stock );
		$reorder      = array_map( $clean_row, $reorder );
		$dead_stock   = array_map( $clean_row, $dead_stock );

		return array(
			'generated_at' => $now,
			'counts'       => array(
				'tracked' => count( $tracked ),
				'out'     => count( $out_of_stock ),
				'low'     => count( $low_stock ),
				'reorder' => count( $reorder ),
				'dead'    => count( $dead_stock ),
			),
			'out_of_stock' => $out_of_stock,
			'low_stock'    => $low_stock,
			'reorder'      => $reorder,
			'dead_stock'   => $dead_stock,
			'value'        => array(
				'total'        => $total_value,
				'missing_cost' => $missing_cost,
				'basis'        => $value_basis,
			),
		);
	}

	/**
	 * Sort out of stock: units_sold desc, name asc (case-insensitive), id asc.
	 */
	public static function sort_out_of_stock( $a, $b ) {
		if ( $a['units_sold'] !== $b['units_sold'] ) {
			return $b['units_sold'] - $a['units_sold'];
		}
		$name_cmp = strcasecmp( $a['name'], $b['name'] );
		if ( 0 !== $name_cmp ) {
			return $name_cmp;
		}
		return $a['id'] - $b['id'];
	}

	/**
	 * Sort low stock: stock asc, name asc, id asc.
	 */
	public static function sort_low_stock( $a, $b ) {
		if ( $a['stock'] !== $b['stock'] ) {
			return $a['stock'] - $b['stock'];
		}
		$name_cmp = strcasecmp( $a['name'], $b['name'] );
		if ( 0 !== $name_cmp ) {
			return $name_cmp;
		}
		return $a['id'] - $b['id'];
	}

	/**
	 * Sort reorder: days_of_cover asc (unrounded), name asc, id asc.
	 */
	public static function sort_reorder( $a, $b ) {
		$a_cover = isset( $a['_days_of_cover_unrounded'] ) ? $a['_days_of_cover_unrounded'] : $a['days_of_cover'];
		$b_cover = isset( $b['_days_of_cover_unrounded'] ) ? $b['_days_of_cover_unrounded'] : $b['days_of_cover'];

		if ( null === $a_cover && null === $b_cover ) {
			$cmp = 0;
		} elseif ( null === $a_cover ) {
			$cmp = 1;
		} elseif ( null === $b_cover ) {
			$cmp = -1;
		} else {
			if ( $a_cover !== $b_cover ) {
				return $a_cover < $b_cover ? -1 : 1;
			}
			$cmp = 0;
		}

		if ( 0 !== $cmp ) {
			return $cmp;
		}

		$name_cmp = strcasecmp( $a['name'], $b['name'] );
		if ( 0 !== $name_cmp ) {
			return $name_cmp;
		}
		return $a['id'] - $b['id'];
	}

	/**
	 * Sort dead stock: value desc (null = 0), name asc, id asc.
	 */
	public static function sort_dead_stock( $a, $b ) {
		$a_val = null === $a['value'] ? 0.0 : $a['value'];
		$b_val = null === $b['value'] ? 0.0 : $b['value'];

		if ( $a_val !== $b_val ) {
			return $b_val < $a_val ? -1 : 1;
		}

		$name_cmp = strcasecmp( $a['name'], $b['name'] );
		if ( 0 !== $name_cmp ) {
			return $name_cmp;
		}
		return $a['id'] - $b['id'];
	}

	/**
	 * Check if report is empty (no items needing attention).
	 *
	 * @param array $report Report data.
	 * @return bool True if empty.
	 */
	public static function is_empty( array $report ) {
		$counts = isset( $report['counts'] ) ? $report['counts'] : array();
		$out    = isset( $counts['out'] ) ? $counts['out'] : 0;
		$low    = isset( $counts['low'] ) ? $counts['low'] : 0;
		$reorder = isset( $counts['reorder'] ) ? $counts['reorder'] : 0;
		$dead   = isset( $counts['dead'] ) ? $counts['dead'] : 0;

		return 0 === $out && 0 === $low && 0 === $reorder && 0 === $dead;
	}
}
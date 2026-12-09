<?php
defined( 'ABSPATH' ) || exit;

/**
 * Email rendering for the Stock Digest plugin.
 *
 * @package Tadrik_Stock_Digest
 */
final class Tadrik_Stock_Digest_Email {

	/**
	 * Generate email subject.
	 *
	 * @param array  $report     Report data.
	 * @param string $store_name Store name.
	 * @return string Email subject.
	 */
	public static function subject( array $report, $store_name ) {
		$store_name = self::plain( $store_name );
		if ( self::is_empty( $report ) ) {
			return 'Stock digest for ' . $store_name . ': all good';
		}

		$counts = isset( $report['counts'] ) ? $report['counts'] : array();
		$out    = isset( $counts['out'] ) ? $counts['out'] : 0;
		$low    = isset( $counts['low'] ) ? $counts['low'] : 0;
		$reorder = isset( $counts['reorder'] ) ? $counts['reorder'] : 0;
		$dead   = isset( $counts['dead'] ) ? $counts['dead'] : 0;

		return 'Stock digest for ' . $store_name . ': ' . $out . ' out, ' . $low . ' low, ' . $reorder . ' to reorder, ' . $dead . ' dead';
	}

	/**
	 * Generate HTML email body.
	 *
	 * @param array  $report     Report data.
	 * @param string $store_name Store name.
	 * @param string $currency   Currency symbol.
	 * @return string HTML email body.
	 */
	public static function html( array $report, $store_name, $currency ) {
		$store_name    = self::plain( $store_name );
		$currency      = self::plain( $currency );
		$store_escaped = htmlspecialchars( $store_name, ENT_QUOTES, 'UTF-8' );

		$html = '<html><head><meta charset="UTF-8"></head><body style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, sans-serif; line-height: 1.5; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">';

		$html .= '<h1 style="font-size: 24px; margin: 0 0 20px;">Stock digest for ' . $store_escaped . '</h1>';

		// Out of stock
		if ( ! empty( $report['out_of_stock'] ) ) {
			$html .= self::render_section( 'Out of stock', $report['out_of_stock'], array( 'name', 'sku', 'stock', 'threshold', 'units_sold' ), $currency );
		}

		// Low stock
		if ( ! empty( $report['low_stock'] ) ) {
			$html .= self::render_section( 'Low stock', $report['low_stock'], array( 'name', 'sku', 'stock', 'threshold' ), $currency );
		}

		// Reorder
		if ( ! empty( $report['reorder'] ) ) {
			$html .= self::render_section( 'Reorder soon', $report['reorder'], array( 'name', 'sku', 'stock', 'days_of_cover', 'value' ), $currency );
		}

		// Dead stock
		if ( ! empty( $report['dead_stock'] ) ) {
			$html .= self::render_section( 'Dead stock', $report['dead_stock'], array( 'name', 'sku', 'stock', 'value' ), $currency );
		}

		// Value line
		$value = isset( $report['value'] ) ? $report['value'] : array();
		$total = isset( $value['total'] ) ? $value['total'] : 0.0;
		$basis = isset( $value['basis'] ) ? $value['basis'] : 'cost';
		$missing = isset( $value['missing_cost'] ) ? $value['missing_cost'] : 0;

		$total_formatted = number_format( $total, 2, '.', ',' );
		$basis_escaped = htmlspecialchars( $basis, ENT_QUOTES, 'UTF-8' );
		$currency_escaped = htmlspecialchars( $currency, ENT_QUOTES, 'UTF-8' );

		$html .= '<p style="margin-top: 20px; font-weight: bold;">Stock value (' . $basis_escaped . '): ' . $currency_escaped . $total_formatted . '</p>';

		if ( $missing > 0 ) {
			$basis_escaped = htmlspecialchars( $basis, ENT_QUOTES, 'UTF-8' );
			$html .= '<p>' . $missing . ' products have no ' . $basis_escaped . ' set.</p>';
		}

		$html .= '</body></html>';

		return $html;
	}

	/**
	 * Generate plain text email body.
	 *
	 * @param array  $report     Report data.
	 * @param string $store_name Store name.
	 * @param string $currency   Currency symbol.
	 * @return string Plain text email body.
	 */
	public static function text( array $report, $store_name, $currency ) {
		$store_name = self::plain( $store_name );
		$currency   = self::plain( $currency );
		$lines      = array();

		$lines[] = 'Stock digest for ' . $store_name;
		$lines[] = '';

		// Out of stock
		if ( ! empty( $report['out_of_stock'] ) ) {
			$lines[] = 'Out of stock';
			foreach ( $report['out_of_stock'] as $row ) {
				$line = '- ' . self::plain( $row['name'] ) . ' (' . self::plain( $row['sku'] ) . '): ' . $row['stock'];
				if ( isset( $row['threshold'] ) ) {
					$line .= ' (threshold: ' . $row['threshold'] . ')';
				}
				if ( isset( $row['units_sold'] ) ) {
					$line .= ' (sold: ' . $row['units_sold'] . ')';
				}
				$lines[] = $line;
			}
			$lines[] = '';
		}

		// Low stock
		if ( ! empty( $report['low_stock'] ) ) {
			$lines[] = 'Low stock';
			foreach ( $report['low_stock'] as $row ) {
				$line = '- ' . self::plain( $row['name'] ) . ' (' . self::plain( $row['sku'] ) . '): ' . $row['stock'];
				if ( isset( $row['threshold'] ) ) {
					$line .= ' (threshold: ' . $row['threshold'] . ')';
				}
				$lines[] = $line;
			}
			$lines[] = '';
		}

		// Reorder
		if ( ! empty( $report['reorder'] ) ) {
			$lines[] = 'Reorder soon';
			foreach ( $report['reorder'] as $row ) {
				$line = '- ' . self::plain( $row['name'] ) . ' (' . self::plain( $row['sku'] ) . '): ' . $row['stock'];
				if ( isset( $row['days_of_cover'] ) && null !== $row['days_of_cover'] ) {
					$line .= ' (' . $row['days_of_cover'] . ' days cover)';
				}
				if ( isset( $row['value'] ) && null !== $row['value'] ) {
					$line .= ' (value: ' . $currency . number_format( $row['value'], 2, '.', ',' ) . ')';
				}
				$lines[] = $line;
			}
			$lines[] = '';
		}

		// Dead stock
		if ( ! empty( $report['dead_stock'] ) ) {
			$lines[] = 'Dead stock';
			foreach ( $report['dead_stock'] as $row ) {
				$line = '- ' . self::plain( $row['name'] ) . ' (' . self::plain( $row['sku'] ) . '): ' . $row['stock'];
				if ( isset( $row['value'] ) && null !== $row['value'] ) {
					$line .= ' (value: ' . $currency . number_format( $row['value'], 2, '.', ',' ) . ')';
				}
				$lines[] = $line;
			}
			$lines[] = '';
		}

		// Value line
		$value = isset( $report['value'] ) ? $report['value'] : array();
		$total = isset( $value['total'] ) ? $value['total'] : 0.0;
		$basis = isset( $value['basis'] ) ? $value['basis'] : 'cost';
		$missing = isset( $value['missing_cost'] ) ? $value['missing_cost'] : 0;

		$total_formatted = number_format( $total, 2, '.', ',' );
		$lines[] = 'Stock value (' . $basis . '): ' . $currency . $total_formatted;

		if ( $missing > 0 ) {
			$lines[] = $missing . ' products have no ' . $basis . ' set.';
		}

		return implode( "\n", $lines );
	}

	/**
	 * Render a section as an HTML table.
	 *
	 * @param string $title   Section title.
	 * @param array  $rows    Section rows.
	 * @param array  $columns Columns to show.
	 * @param string $currency Currency symbol.
	 * @return string HTML for the section.
	 */
	private static function render_section( $title, array $rows, array $columns, $currency ) {
		$title_escaped = htmlspecialchars( $title, ENT_QUOTES, 'UTF-8' );
		$currency_escaped = htmlspecialchars( $currency, ENT_QUOTES, 'UTF-8' );

		$html = '<h2 style="font-size: 18px; margin: 20px 0 10px; border-bottom: 1px solid #ddd; padding-bottom: 5px;">' . $title_escaped . '</h2>';
		$html .= '<table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">';
		$html .= '<thead><tr style="background: #f5f5f5;">';

		foreach ( $columns as $column ) {
			$col_title = self::column_title( $column );
			$col_title_escaped = htmlspecialchars( $col_title, ENT_QUOTES, 'UTF-8' );
			$html .= '<th style="padding: 8px; text-align: left; border-bottom: 1px solid #ddd;">' . $col_title_escaped . '</th>';
		}

		$html .= '</tr></thead><tbody>';

		foreach ( $rows as $row ) {
			$html .= '<tr>';
			foreach ( $columns as $column ) {
				$value = isset( $row[ $column ] ) ? $row[ $column ] : '';
				$display = self::plain( self::format_value( $column, $value, $currency ) );
				$display_escaped = htmlspecialchars( $display, ENT_QUOTES, 'UTF-8' );
				$html .= '<td style="padding: 8px; border-bottom: 1px solid #eee;">' . $display_escaped . '</td>';
			}
			$html .= '</tr>';
		}

		$html .= '</tbody></table>';

		return $html;
	}

	/**
	 * Get human-readable column title.
	 *
	 * @param string $column Column key.
	 * @return string Title.
	 */
	private static function column_title( $column ) {
		switch ( $column ) {
			case 'name':
				return 'Name';
			case 'sku':
				return 'SKU';
			case 'stock':
				return 'Stock';
			case 'threshold':
				return 'Threshold';
			case 'units_sold':
				return 'Units sold';
			case 'days_of_cover':
				return 'Days of cover';
			case 'value':
				return 'Value';
			default:
				return ucfirst( $column );
		}
	}

	/**
	 * Format a cell value for display.
	 *
	 * @param string $column  Column key.
	 * @param mixed  $value   Cell value.
	 * @param string $currency Currency symbol.
	 * @return string Formatted value.
	 */
	private static function format_value( $column, $value, $currency ) {
		switch ( $column ) {
			case 'days_of_cover':
				if ( null === $value ) {
					return '—';
				}
				return number_format( $value, 1, '.', '' );
			case 'value':
				if ( null === $value ) {
					return '—';
				}
				return $currency . number_format( $value, 2, '.', ',' );
			case 'stock':
				// Keep as-is (int or float)
				return (string) $value;
			default:
				return (string) $value;
		}
	}

	/**
	 * Text as the reader should see it. WordPress keeps the store name HTML-encoded and WooCommerce
	 * returns currency symbols as entities (&#36; for $), so decode before escaping, or the email shows &#36;.
	 *
	 * @param mixed $text Text that may hold HTML entities.
	 * @return string
	 */
	public static function plain( $text ) {
		return html_entity_decode( (string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}

	/**
	 * Check if report is empty (no items needing attention).
	 *
	 * @param array $report Report data.
	 * @return bool True if empty.
	 */
	private static function is_empty( array $report ) {
		$counts = isset( $report['counts'] ) ? $report['counts'] : array();
		$out    = isset( $counts['out'] ) ? $counts['out'] : 0;
		$low    = isset( $counts['low'] ) ? $counts['low'] : 0;
		$reorder = isset( $counts['reorder'] ) ? $counts['reorder'] : 0;
		$dead   = isset( $counts['dead'] ) ? $counts['dead'] : 0;

		return 0 === $out && 0 === $low && 0 === $reorder && 0 === $dead;
	}
}
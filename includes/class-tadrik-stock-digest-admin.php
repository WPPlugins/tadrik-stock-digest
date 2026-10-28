<?php
/**
 * Admin page for the Stock Digest plugin.
 *
 * @package Tadrik_Stock_Digest
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin screen handler.
 */
final class Tadrik_Stock_Digest_Admin {

	/**
	 * The option name.
	 */
	const OPTION_NAME = 'tadrik_stock_digest_settings';

	/**
	 * The nonce action.
	 */
	const NONCE_ACTION = 'tadrik_stock_digest_save_settings';

	/**
	 * Register hooks.
	 */
	public function init() {
		add_action( 'admin_post_tadrik_stock_digest_save_settings', array( $this, 'handle_save_settings' ) );
		add_action( 'admin_post_tadrik_stock_digest_send_test', array( $this, 'handle_send_test' ) );
	}

	/**
	 * Render the main settings tab.
	 */
	public function render_main_tab() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$settings = Tadrik_Stock_Digest_Sender::settings();
		$defaults = Tadrik_Stock_Digest_Settings::defaults();

		// Handle messages from redirects
		$message = '';
		$message_type = '';
		if ( isset( $_GET['message'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$msg = sanitize_text_field( wp_unslash( $_GET['message'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( 'settings_saved' === $msg ) {
				$message = __( 'Settings saved.', 'tadrik-stock-digest' );
				$message_type = 'updated';
			} elseif ( 'test_sent' === $msg ) {
				$message = __( 'Test digest sent successfully.', 'tadrik-stock-digest' );
				$message_type = 'updated';
			} elseif ( 'test_empty' === $msg ) {
				$message = __( 'Test digest not sent: nothing needs attention (use force to send anyway).', 'tadrik-stock-digest' );
				$message_type = 'notice';
			} elseif ( 'test_failed' === $msg ) {
				$message = __( 'Test digest failed to send.', 'tadrik-stock-digest' );
				$message_type = 'error';
			}
		}

		if ( $message ) {
			echo '<div class="notice notice-' . esc_attr( $message_type ) . ' is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
		}

		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( self::NONCE_ACTION ); ?>
			<input type="hidden" name="action" value="tadrik_stock_digest_save_settings">

			<table class="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row">
							<label for="frequency"><?php echo esc_html__( 'Frequency', 'tadrik-stock-digest' ); ?></label>
						</th>
						<td>
							<select name="settings[frequency]" id="frequency">
								<option value="daily" <?php selected( $settings['frequency'], 'daily' ); ?>><?php echo esc_html__( 'Daily', 'tadrik-stock-digest' ); ?></option>
								<option value="weekly" <?php selected( $settings['frequency'], 'weekly' ); ?>><?php echo esc_html__( 'Weekly', 'tadrik-stock-digest' ); ?></option>
							</select>
							<p class="description"><?php echo esc_html__( 'How often to send the digest.', 'tadrik-stock-digest' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="hour"><?php echo esc_html__( 'Hour', 'tadrik-stock-digest' ); ?></label>
						</th>
						<td>
							<input type="number" name="settings[hour]" id="hour" value="<?php echo esc_attr( $settings['hour'] ); ?>" min="0" max="23" class="small-text" />
							<p class="description"><?php echo esc_html__( 'Store-local hour (0-23) to send the digest.', 'tadrik-stock-digest' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="weekday"><?php echo esc_html__( 'Weekday', 'tadrik-stock-digest' ); ?></label>
						</th>
						<td>
							<select name="settings[weekday]" id="weekday">
								<?php
								$weekdays = array(
									1 => __( 'Monday', 'tadrik-stock-digest' ),
									2 => __( 'Tuesday', 'tadrik-stock-digest' ),
									3 => __( 'Wednesday', 'tadrik-stock-digest' ),
									4 => __( 'Thursday', 'tadrik-stock-digest' ),
									5 => __( 'Friday', 'tadrik-stock-digest' ),
									6 => __( 'Saturday', 'tadrik-stock-digest' ),
									7 => __( 'Sunday', 'tadrik-stock-digest' ),
								);
								foreach ( $weekdays as $num => $label ) {
									echo '<option value="' . esc_attr( $num ) . '" ' . selected( $settings['weekday'], $num, false ) . '>' . esc_html( $label ) . '</option>';
								}
								?>
							</select>
							<p class="description"><?php echo esc_html__( 'Day of the week for weekly digests (1=Monday).', 'tadrik-stock-digest' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="recipients"><?php echo esc_html__( 'Recipients', 'tadrik-stock-digest' ); ?></label>
						</th>
						<td>
							<textarea name="settings[recipients]" id="recipients" rows="5" cols="50" class="large-text"><?php echo esc_textarea( implode( "\n", $settings['recipients'] ) ); ?></textarea>
							<p class="description"><?php echo esc_html__( 'One email per line, or comma/semicolon separated. Maximum 10 recipients. Leave empty to use the admin email.', 'tadrik-stock-digest' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="low_threshold"><?php echo esc_html__( 'Low stock threshold', 'tadrik-stock-digest' ); ?></label>
						</th>
						<td>
							<input type="number" name="settings[low_threshold]" id="low_threshold" value="<?php echo esc_attr( $settings['low_threshold'] ); ?>" min="0" max="100000" class="small-text" />
							<p class="description"><?php echo esc_html__( 'Default low stock level (per-product threshold overrides this).', 'tadrik-stock-digest' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="dead_days"><?php echo esc_html__( 'Dead stock days', 'tadrik-stock-digest' ); ?></label>
						</th>
						<td>
							<input type="number" name="settings[dead_days]" id="dead_days" value="<?php echo esc_attr( $settings['dead_days'] ); ?>" min="7" max="3650" class="small-text" />
							<p class="description"><?php echo esc_html__( 'Products unsold for this many days are considered dead stock (7-3650).', 'tadrik-stock-digest' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="window_days"><?php echo esc_html__( 'Sales window (days)', 'tadrik-stock-digest' ); ?></label>
						</th>
						<td>
							<input type="number" name="settings[window_days]" id="window_days" value="<?php echo esc_attr( $settings['window_days'] ); ?>" min="1" max="365" class="small-text" />
							<p class="description"><?php echo esc_html__( 'Lookback window for calculating sales pace (1-365).', 'tadrik-stock-digest' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="cover_days"><?php echo esc_html__( 'Reorder cover days', 'tadrik-stock-digest' ); ?></label>
						</th>
						<td>
							<input type="number" name="settings[cover_days]" id="cover_days" value="<?php echo esc_attr( $settings['cover_days'] ); ?>" min="1" max="365" class="small-text" />
							<p class="description"><?php echo esc_html__( 'Warn when stock will run out in fewer days than this (1-365).', 'tadrik-stock-digest' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="value_basis"><?php echo esc_html__( 'Value basis', 'tadrik-stock-digest' ); ?></label>
						</th>
						<td>
							<select name="settings[value_basis]" id="value_basis">
								<option value="cost" <?php selected( $settings['value_basis'], 'cost' ); ?>><?php echo esc_html__( 'Cost', 'tadrik-stock-digest' ); ?></option>
								<option value="price" <?php selected( $settings['value_basis'], 'price' ); ?>><?php echo esc_html__( 'Price', 'tadrik-stock-digest' ); ?></option>
							</select>
							<p class="description"><?php echo esc_html__( 'Use cost or price for stock value calculation.', 'tadrik-stock-digest' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="skip_empty"><?php echo esc_html__( 'Skip empty digests', 'tadrik-stock-digest' ); ?></label>
						</th>
						<td>
							<input type="checkbox" name="settings[skip_empty]" id="skip_empty" value="1" <?php checked( $settings['skip_empty'], true ); ?> />
							<label for="skip_empty"><?php echo esc_html__( 'Do not send the digest when nothing needs attention.', 'tadrik-stock-digest' ); ?></label>
						</td>
					</tr>
				</tbody>
			</table>

			<?php submit_button( __( 'Save Changes', 'tadrik-stock-digest' ), 'primary', 'submit', false ); ?>
		</form>

		<hr />

		<!-- Send test digest button -->
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display: inline;">
			<?php wp_nonce_field( 'tadrik_stock_digest_send_test' ); ?>
			<input type="hidden" name="action" value="tadrik_stock_digest_send_test">
			<?php submit_button( __( 'Send a test digest now', 'tadrik-stock-digest' ), 'secondary', 'send_test', false ); ?>
		</form>

		<hr />

		<!-- Preview -->
		<h2><?php echo esc_html__( 'Preview', 'tadrik-stock-digest' ); ?></h2>
		<?php $this->render_preview( $settings ); ?>

		<?php
		// Extra settings from add-on code, when present.
		do_action( 'tadrik_stock_digest_after_main_tab' );
		?>
		<?php
	}

	/**
	 * Handle saving settings.
	 */
	public function handle_save_settings() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'tadrik-stock-digest' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( self::NONCE_ACTION );

		$input = isset( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$sanitized = Tadrik_Stock_Digest_Settings::sanitize( $input );

		update_option( self::OPTION_NAME, $sanitized );

		wp_safe_redirect( add_query_arg( 'message', 'settings_saved', Tadrik_Stock_Digest_Menu::url( 'main' ) ) );
		exit;
	}

	/**
	 * Handle sending a test digest.
	 */
	public function handle_send_test() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'tadrik-stock-digest' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'tadrik_stock_digest_send_test' );

		$result = Tadrik_Stock_Digest_Sender::send_now( true );

		$message = 'sent' === $result['reason'] ? 'test_sent' : $result['reason'];

		wp_safe_redirect( add_query_arg( 'message', $message, Tadrik_Stock_Digest_Menu::url( 'main' ) ) );
		exit;
	}

	/**
	 * Render the preview of the current report.
	 *
	 * @param array $settings Sanitized settings.
	 */
	private function render_preview( array $settings ) {
		$now   = time();
		$rows  = Tadrik_Stock_Digest_Collector::collect( $now, $settings );

		// Apply the same filters as Sender so preview matches the email.
		$rows = apply_filters( 'tadrik_stock_digest_rows', $rows, $settings );

		$report = Tadrik_Stock_Digest_Report::build( $rows, $settings, $now );

		$report = apply_filters( 'tadrik_stock_digest_report', $report, $settings );

		$counts = $report['counts'];
		echo '<p><strong>' . esc_html__( 'Counts:', 'tadrik-stock-digest' ) . '</strong> ';
		echo esc_html__( 'Tracked', 'tadrik-stock-digest' ) . ': ' . esc_html( $counts['tracked'] ) . ', ';
		echo esc_html__( 'Out of stock', 'tadrik-stock-digest' ) . ': ' . esc_html( $counts['out'] ) . ', ';
		echo esc_html__( 'Low stock', 'tadrik-stock-digest' ) . ': ' . esc_html( $counts['low'] ) . ', ';
		echo esc_html__( 'Reorder soon', 'tadrik-stock-digest' ) . ': ' . esc_html( $counts['reorder'] ) . ', ';
		echo esc_html__( 'Dead stock', 'tadrik-stock-digest' ) . ': ' . esc_html( $counts['dead'] );
		echo '</p>';

		$value = $report['value'];
		$total_formatted = number_format( $value['total'], 2, '.', ',' );
		$currency = get_woocommerce_currency_symbol();
		echo '<p><strong>' . esc_html__( 'Stock value', 'tadrik-stock-digest' ) . ' (' . esc_html( $value['basis'] ) . '):</strong> ' . esc_html( $currency ) . esc_html( $total_formatted ) . '</p>';

		if ( $value['missing_cost'] > 0 ) {
			/* translators: 1: number of products, 2: the value basis (cost or price). */
			echo '<p><em>' . sprintf( esc_html__( '%1$d products have no %2$s set.', 'tadrik-stock-digest' ), (int) $value['missing_cost'], esc_html( $value['basis'] ) ) . '</em></p>';
		}

		// Render each section as a table
		// Check if any rows have reorder_qty to show Suggested order column.
		$has_reorder_qty = $this->section_has_reorder_qty( $report['out_of_stock'] )
			|| $this->section_has_reorder_qty( $report['low_stock'] )
			|| $this->section_has_reorder_qty( $report['reorder'] );

		$this->render_section_table( 'Out of stock', $report['out_of_stock'], array( 'name', 'sku', 'stock', 'threshold', 'units_sold' ), $has_reorder_qty );
		$this->render_section_table( 'Low stock', $report['low_stock'], array( 'name', 'sku', 'stock', 'threshold' ), $has_reorder_qty );
		$this->render_section_table( 'Reorder soon', $report['reorder'], array( 'name', 'sku', 'stock', 'days_of_cover', 'value' ), $has_reorder_qty );
		$this->render_section_table( 'Dead stock', $report['dead_stock'], array( 'name', 'sku', 'stock', 'value' ), $has_reorder_qty );
	}

	/**
	 * Render a section as an HTML table.
	 *
	 * @param string $title   Section title.
	 * @param array  $rows    Section rows.
	 * @param array  $columns Columns to show.
	 */
	private function render_section_table( $title, array $rows, array $columns, $show_reorder_qty = false ) {
		if ( empty( $rows ) ) {
			echo '<p><strong>' . esc_html( $title ) . ':</strong> ' . esc_html__( 'None', 'tadrik-stock-digest' ) . '</p>';
			return;
		}

		echo '<h3>' . esc_html( $title ) . '</h3>';
		echo '<table class="widefat striped" style="max-width: 800px;">';
		echo '<thead><tr>';
		foreach ( $columns as $column ) {
			echo '<th>' . esc_html( $this->column_title( $column ) ) . '</th>';
		}
		if ( $show_reorder_qty ) {
			echo '<th>' . esc_html__( 'Suggested order', 'tadrik-stock-digest' ) . '</th>';
		}
		echo '</tr></thead><tbody>';

		$currency = get_woocommerce_currency_symbol();

		foreach ( $rows as $row ) {
			echo '<tr>';
			foreach ( $columns as $column ) {
				$value = isset( $row[ $column ] ) ? $row[ $column ] : '';
				$display = $this->format_value( $column, $value, $currency );
				echo '<td>' . esc_html( $display ) . '</td>';
			}
			if ( $show_reorder_qty ) {
				$reorder_qty = isset( $row['reorder_qty'] ) ? $row['reorder_qty'] : '';
				echo '<td>' . esc_html( $reorder_qty ) . '</td>';
			}
			echo '</tr>';
		}

		echo '</tbody></table>';
		echo '<br />';
	}

	/**
	 * Check if any row in a section has reorder_qty.
	 *
	 * @param array $rows Section rows.
	 * @return bool
	 */
	private function section_has_reorder_qty( array $rows ): bool {
		foreach ( $rows as $row ) {
			if ( isset( $row['reorder_qty'] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Get human-readable column title.
	 *
	 * @param string $column Column key.
	 * @return string Title.
	 */
	private function column_title( $column ) {
		switch ( $column ) {
			case 'name':
				return __( 'Name', 'tadrik-stock-digest' );
			case 'sku':
				return __( 'SKU', 'tadrik-stock-digest' );
			case 'stock':
				return __( 'Stock', 'tadrik-stock-digest' );
			case 'threshold':
				return __( 'Threshold', 'tadrik-stock-digest' );
			case 'units_sold':
				return __( 'Units sold', 'tadrik-stock-digest' );
			case 'days_of_cover':
				return __( 'Days of cover', 'tadrik-stock-digest' );
			case 'value':
				return __( 'Value', 'tadrik-stock-digest' );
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
	private function format_value( $column, $value, $currency ) {
		switch ( $column ) {
			case 'days_of_cover':
				if ( null === $value ) {
					return '&mdash;';
				}
				return number_format( $value, 1, '.', '' );
			case 'value':
				if ( null === $value ) {
					return '&mdash;';
				}
				return $currency . number_format( $value, 2, '.', ',' );
			case 'stock':
				return (string) $value;
			default:
				return (string) $value;
		}
	}
}
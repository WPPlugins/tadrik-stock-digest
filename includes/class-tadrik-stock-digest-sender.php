<?php
/**
 * Sends the stock digest email and manages the cron schedule.
 *
 * @package Tadrik_Stock_Digest
 */

defined( 'ABSPATH' ) || exit;

/**
 * Email sender and cron scheduler.
 */
final class Tadrik_Stock_Digest_Sender {

	/**
	 * The cron hook name.
	 */
	const CRON_HOOK = 'tadrik_stock_digest_send';

	/**
	 * The option name.
	 */
	const OPTION_NAME = 'tadrik_stock_digest_settings';

	/**
	 * Count of scheduled digests delivered (test sends don't count). Read by the review ask.
	 */
	const SENT_OPTION = 'tadrik_stock_digest_sent';

	/**
	 * Get sanitized settings from the database.
	 *
	 * @return array Sanitized settings.
	 */
	public static function settings() {
		$raw = get_option( self::OPTION_NAME, array() );
		return Tadrik_Stock_Digest_Settings::sanitize( $raw );
	}

	/**
	 * Send the digest now (or force send even if empty).
	 *
	 * @param bool $force Send even if report is empty.
	 * @return array Result with 'sent' (bool), 'reason' (string), 'report' (array).
	 */
	public static function send_now( $force = false ) {
		$now       = time();
		$settings  = self::settings();
		$rows      = Tadrik_Stock_Digest_Collector::collect( $now, $settings );

		// Apply tadrik_stock_digest_rows filter before building the report.
		$rows = apply_filters( 'tadrik_stock_digest_rows', $rows, $settings );

		$report    = Tadrik_Stock_Digest_Report::build( $rows, $settings, $now );

		// Apply tadrik_stock_digest_report filter after building the report.
		$report = apply_filters( 'tadrik_stock_digest_report', $report, $settings );

		$is_empty  = Tadrik_Stock_Digest_Report::is_empty( $report );

		if ( $is_empty && ! $force ) {
			return array( 'sent' => false, 'reason' => 'empty', 'report' => $report );
		}

		$recipients = $settings['recipients'];
		if ( empty( $recipients ) ) {
			$recipients = array( get_option( 'admin_email' ) );
		}

		$store_name = get_option( 'blogname' );
		$currency   = get_woocommerce_currency_symbol();

		$from_name  = get_option( 'woocommerce_email_from_name' );
		if ( empty( $from_name ) ) {
			$from_name = $store_name;
		}
		$from_email = get_option( 'woocommerce_email_from_address' );
		if ( empty( $from_email ) ) {
			$from_email = get_option( 'admin_email' );
		}

		$subject = Tadrik_Stock_Digest_Email::subject( $report, $store_name );
		$message = Tadrik_Stock_Digest_Email::html( $report, $store_name, $currency );

		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
			'From: ' . $from_name . ' <' . $from_email . '>',
		);

		// Apply tadrik_stock_digest_attachments filter for the 5th argument of wp_mail.
		$attachments = apply_filters( 'tadrik_stock_digest_attachments', array(), $report, $settings );

		$sent = wp_mail( $recipients, $subject, $message, $headers, $attachments );

		// Delete temporary attachments in {uploads}/tadrik-stock-digest/ after sending.
		if ( ! empty( $attachments ) ) {
			$upload_dir = wp_upload_dir();
			$base_dir   = trailingslashit( $upload_dir['basedir'] ) . 'tadrik-stock-digest/';
			foreach ( $attachments as $attachment ) {
				if ( 0 === strpos( $attachment, $base_dir ) && file_exists( $attachment ) ) {
					wp_delete_file( $attachment );
				}
			}
		}

		return array(
			'sent'   => $sent,
			'reason' => $sent ? 'sent' : 'mail_failed',
			'report' => $report,
		);
	}

	/**
	 * Reschedule the cron event based on current settings.
	 *
	 * @return int The scheduled timestamp, or 0 on failure.
	 */
	public static function reschedule() {
		wp_clear_scheduled_hook( self::CRON_HOOK );

		$settings   = self::settings();
		$now        = time();
		$gmt_offset = get_option( 'gmt_offset', 0 );
		$utc_offset = (int) ( $gmt_offset * 3600 );

		$next_run = Tadrik_Stock_Digest_Schedule::next_run(
			$settings['frequency'],
			$settings['hour'],
			$settings['weekday'],
			$now,
			$utc_offset
		);

		wp_schedule_single_event( $next_run, self::CRON_HOOK );

		return $next_run;
	}

	/**
	 * Run the scheduled digest send, then reschedule.
	 */
	public function run_scheduled() {
		$result = self::send_now();
		if ( ! empty( $result['sent'] ) ) {
			update_option( self::SENT_OPTION, (int) get_option( self::SENT_OPTION, 0 ) + 1, false );
		}
		self::reschedule();
	}

	/**
	 * Register hooks.
	 */
	public function init() {
		add_action( self::CRON_HOOK, array( $this, 'run_scheduled' ) );
		add_action( 'update_option_' . self::OPTION_NAME, array( __CLASS__, 'reschedule' ) );
	}
}
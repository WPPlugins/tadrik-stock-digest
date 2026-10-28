<?php
defined( 'ABSPATH' ) || exit;

/**
 * Settings for the Stock Digest plugin.
 *
 * @package Tadrik_Stock_Digest
 */
final class Tadrik_Stock_Digest_Settings {

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'frequency'     => 'daily',
			'hour'          => 8,
			'weekday'       => 1,
			'recipients'    => array(),
			'low_threshold' => 5,
			'dead_days'     => 90,
			'window_days'   => 30,
			'cover_days'    => 14,
			'value_basis'   => 'cost',
			'skip_empty'    => true,
		);
	}

	/**
	 * Sanitize and validate input settings.
	 *
	 * @param mixed $input Input settings array or other.
	 * @return array Sanitized settings.
	 */
	public static function sanitize( $input ) {
		$defaults = self::defaults();

		if ( ! is_array( $input ) ) {
			return $defaults;
		}

		$sanitized = array();

		// frequency
		$frequency = isset( $input['frequency'] ) ? $input['frequency'] : $defaults['frequency'];
		if ( 'daily' !== $frequency && 'weekly' !== $frequency ) {
			$frequency = $defaults['frequency'];
		}
		$sanitized['frequency'] = $frequency;

		// hour
		$hour = isset( $input['hour'] ) ? $input['hour'] : $defaults['hour'];
		if ( is_numeric( $hour ) ) {
			$hour = (int) $hour;
		} else {
			$hour = $defaults['hour'];
		}
		if ( $hour < 0 ) {
			$hour = 0;
		} elseif ( $hour > 23 ) {
			$hour = 23;
		}
		$sanitized['hour'] = $hour;

		// weekday
		$weekday = isset( $input['weekday'] ) ? $input['weekday'] : $defaults['weekday'];
		if ( is_numeric( $weekday ) ) {
			$weekday = (int) $weekday;
		} else {
			$weekday = $defaults['weekday'];
		}
		if ( $weekday < 1 ) {
			$weekday = 1;
		} elseif ( $weekday > 7 ) {
			$weekday = 7;
		}
		$sanitized['weekday'] = $weekday;

		// recipients
		$recipients = isset( $input['recipients'] ) ? $input['recipients'] : $defaults['recipients'];
		$sanitized['recipients'] = self::clean_recipients( $recipients );

		// low_threshold
		$low_threshold = isset( $input['low_threshold'] ) ? $input['low_threshold'] : $defaults['low_threshold'];
		if ( is_numeric( $low_threshold ) ) {
			$low_threshold = (int) $low_threshold;
		} else {
			$low_threshold = $defaults['low_threshold'];
		}
		if ( $low_threshold < 0 ) {
			$low_threshold = 0;
		} elseif ( $low_threshold > 100000 ) {
			$low_threshold = 100000;
		}
		$sanitized['low_threshold'] = $low_threshold;

		// dead_days
		$dead_days = isset( $input['dead_days'] ) ? $input['dead_days'] : $defaults['dead_days'];
		if ( is_numeric( $dead_days ) ) {
			$dead_days = (int) $dead_days;
		} else {
			$dead_days = $defaults['dead_days'];
		}
		if ( $dead_days < 7 ) {
			$dead_days = 7;
		} elseif ( $dead_days > 3650 ) {
			$dead_days = 3650;
		}
		$sanitized['dead_days'] = $dead_days;

		// window_days
		$window_days = isset( $input['window_days'] ) ? $input['window_days'] : $defaults['window_days'];
		if ( is_numeric( $window_days ) ) {
			$window_days = (int) $window_days;
		} else {
			$window_days = $defaults['window_days'];
		}
		if ( $window_days < 1 ) {
			$window_days = 1;
		} elseif ( $window_days > 365 ) {
			$window_days = 365;
		}
		$sanitized['window_days'] = $window_days;

		// cover_days
		$cover_days = isset( $input['cover_days'] ) ? $input['cover_days'] : $defaults['cover_days'];
		if ( is_numeric( $cover_days ) ) {
			$cover_days = (int) $cover_days;
		} else {
			$cover_days = $defaults['cover_days'];
		}
		if ( $cover_days < 1 ) {
			$cover_days = 1;
		} elseif ( $cover_days > 365 ) {
			$cover_days = 365;
		}
		$sanitized['cover_days'] = $cover_days;

		// value_basis
		$value_basis = isset( $input['value_basis'] ) ? $input['value_basis'] : $defaults['value_basis'];
		if ( 'cost' !== $value_basis && 'price' !== $value_basis ) {
			$value_basis = $defaults['value_basis'];
		}
		$sanitized['value_basis'] = $value_basis;

		// skip_empty
		$skip_empty = isset( $input['skip_empty'] ) ? $input['skip_empty'] : $defaults['skip_empty'];
		$truthy_values = array( true, 1, '1', 'yes', 'on', 'true' );
		$sanitized['skip_empty'] = in_array( $skip_empty, $truthy_values, true );

		return $sanitized;
	}

	/**
	 * Clean and validate recipients list.
	 *
	 * @param mixed $recipients Recipients input.
	 * @return array Sanitized email list.
	 */
	private static function clean_recipients( $recipients ) {
		$emails = array();

		if ( is_string( $recipients ) ) {
			// Split by comma, semicolon, space, or newline
			$parts = preg_split( '/[,\s;]+/', $recipients );
		} elseif ( is_array( $recipients ) ) {
			$parts = $recipients;
		} else {
			return array();
		}

		foreach ( $parts as $part ) {
			$email = strtolower( trim( $part ) );
			if ( '' === $email ) {
				continue;
			}
			if ( filter_var( $email, FILTER_VALIDATE_EMAIL ) ) {
				if ( ! in_array( $email, $emails, true ) ) {
					$emails[] = $email;
					if ( count( $emails ) >= 10 ) {
						break;
					}
				}
			}
		}

		return $emails;
	}
}
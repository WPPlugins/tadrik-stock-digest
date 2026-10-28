<?php
defined( 'ABSPATH' ) || exit;

/**
 * Schedule calculation for the Stock Digest plugin.
 *
 * @package Tadrik_Stock_Digest
 */
final class Tadrik_Stock_Digest_Schedule {

	/**
	 * Calculate the next run timestamp.
	 *
	 * @param string $frequency 'daily' or 'weekly'.
	 * @param int    $hour      Store-local hour (0-23).
	 * @param int    $weekday   Store-local ISO weekday (1=Monday, 7=Sunday).
	 * @param int    $now       Current Unix timestamp.
	 * @param int    $utc_offset Store's UTC offset in seconds.
	 * @return int Next run Unix timestamp (strictly after $now).
	 */
	public static function next_run( $frequency, $hour, $weekday, $now, $utc_offset ) {
		// Treat unknown frequency as daily
		if ( 'weekly' !== $frequency ) {
			$frequency = 'daily';
		}

		// Store-local time of $now
		$local_now = $now + $utc_offset;

		// Calculate the target time today in store-local time
		$local_today_start = $local_now - ( $local_now % 86400 );
		$target_local_today = $local_today_start + ( $hour * 3600 );

		// Convert target back to UTC
		$target_utc_today = $target_local_today - $utc_offset;

		// If target is strictly after now, use it
		if ( $target_utc_today > $now ) {
			$candidate = $target_utc_today;
		} else {
			// Otherwise, next day
			$candidate = $target_utc_today + 86400;
		}

		if ( 'daily' === $frequency ) {
			return (int) $candidate;
		}

		// Weekly: find the next occurrence of the target weekday
		// $weekday is 1=Monday .. 7=Sunday
		// PHP's date('N') gives 1=Monday .. 7=Sunday

		// Get the store-local time of the candidate
		$candidate_local = $candidate + $utc_offset;
		$candidate_weekday = (int) gmdate( 'N', $candidate_local );

		if ( $candidate_weekday === $weekday ) {
			return (int) $candidate;
		}

		// Calculate days to add to reach the target weekday
		$days_to_add = $weekday - $candidate_weekday;
		if ( $days_to_add <= 0 ) {
			$days_to_add += 7;
		}

		return (int) ( $candidate + ( $days_to_add * 86400 ) );
	}
}
<?php

namespace DWAP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WP Cron integration for scheduled article generation.
 */
class Scheduler {

	private const HOOK = 'dwap_scheduled_generation';

	/**
	 * Update cron schedule based on current settings.
	 */
	public function maybe_update_schedule(): void {
		$options = wp_parse_args( get_option( 'dwap_options', array() ), Admin::get_defaults() );

		if ( $options['schedule_enabled'] ) {
			$this->ensure_scheduled( $options['schedule_frequency'] );
		} else {
			$this->clear_schedule();
		}
	}

	/**
	 * Run scheduled generation.
	 */
	public function run_scheduled_generation(): void {
		$options = wp_parse_args( get_option( 'dwap_options', array() ), Admin::get_defaults() );

		if ( ! $options['schedule_enabled'] ) {
			return;
		}

		$count     = max( 1, (int) $options['schedule_count'] );
		$prompt_id = (int) $options['schedule_prompt_id'];
		$generator = new Generator();

		for ( $i = 0; $i < $count; $i++ ) {
			try {
				$generator->generate( $prompt_id, array(
					'topic'    => '',
					'keywords' => '',
					'language' => get_locale() === 'ru_RU' ? 'Russian' : 'English',
				) );
			} catch ( \Exception $e ) {
				// Logged inside Generator. Continue to next article.
				continue;
			}
		}
	}

	private function ensure_scheduled( string $frequency ): void {
		$next = wp_next_scheduled( self::HOOK );

		if ( $next ) {
			// Check if frequency changed.
			$current_schedule = wp_get_schedule( self::HOOK );
			if ( $current_schedule === $frequency ) {
				return;
			}
			wp_clear_scheduled_hook( self::HOOK );
		}

		wp_schedule_event( time(), $frequency, self::HOOK );
	}

	private function clear_schedule(): void {
		wp_clear_scheduled_hook( self::HOOK );
	}
}

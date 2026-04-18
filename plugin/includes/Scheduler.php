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

	public function __construct() {
	        add_filter( 'cron_schedules', array( $this, 'add_custom_cron_schedules' ) );
	}

	public function add_custom_cron_schedules( array $schedules ): array {
	        $schedules['10min'] = array(
	                'interval' => 600,
	                'display'  => __( 'Every 10 minutes', 'dwap-ai-content' ),
	        );
	        return $schedules;
	}

	/**
	 * Update cron schedule based on current settings.
	 */	public function maybe_update_schedule(): void {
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
		// Generation can take a while (text + image + retries per article).
		set_time_limit( 600 );

		$options = wp_parse_args( get_option( 'dwap_options', array() ), Admin::get_defaults() );

		if ( ! $options['schedule_enabled'] ) {
			return;
		}

		$count     = max( 1, (int) $options['schedule_count'] );
		$prompt_id = (int) $options['schedule_prompt_id'];
		$generator = new Generator();

		$urls = $this->collect_rss_urls( $options );

		for ( $i = 0; $i < $count; $i++ ) {
			try {
				$news = null;
				foreach ( $urls as $url ) {
					$news = RSS_Reader::get_next_topic( $url );
					if ( $news ) {
						break;
					}
				}

				$variables = array(
					'topic'       => $news ? $news['topic'] : '',
					'description' => $news ? $news['description'] : '',
					'source_url'  => $news ? $news['link'] : '',
					'keywords'    => '',
					'language'    => get_locale() === 'ru_RU' ? 'Russian' : 'English',
				);

				$result = $generator->generate( $prompt_id, $variables );

				if ( $news && $result['post_id'] ) {
					RSS_Reader::mark_as_published( $news['guid'] );
				}
			} catch ( \Exception $e ) {
				// Logged inside Generator. Continue to next article.
				continue;
			}
		}	}

	/**
	 * Collect RSS URLs from options. Prefers multi-line `rss_feed_urls`,
	 * falls back to legacy single `rss_feed_url` for back-compat.
	 *
	 * @return string[]
	 */
	private function collect_rss_urls( array $options ): array {
		$raw = '';
		if ( ! empty( $options['rss_feed_urls'] ) ) {
			$raw = (string) $options['rss_feed_urls'];
		} elseif ( ! empty( $options['rss_feed_url'] ) ) {
			$raw = (string) $options['rss_feed_url'];
		}

		if ( '' === $raw ) {
			return array();
		}

		$urls = array();
		foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
			$line = trim( $line );
			if ( '' !== $line ) {
				$urls[] = $line;
			}
		}
		return $urls;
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

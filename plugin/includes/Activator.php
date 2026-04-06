<?php

namespace DWAP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles plugin activation: creates DB tables and default options.
 */
class Activator {

	public static function activate(): void {
		self::create_tables();
		self::create_default_options();
		self::create_default_prompt();
	}

	private static function create_tables(): void {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();

		$sql_prompts = "CREATE TABLE {$wpdb->prefix}dwap_prompts (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(255) NOT NULL,
			system_prompt text NOT NULL,
			article_prompt_template text NOT NULL,
			image_prompt_template text NOT NULL,
			image_prompt_simplify tinyint(1) NOT NULL DEFAULT 1,
			settings longtext DEFAULT NULL,
			is_default tinyint(1) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY  (id)
		) {$charset_collate};";

		$sql_log = "CREATE TABLE {$wpdb->prefix}dwap_generation_log (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			prompt_id bigint(20) unsigned DEFAULT NULL,
			post_id bigint(20) unsigned DEFAULT NULL,
			status varchar(20) NOT NULL DEFAULT 'pending',
			text_provider varchar(50) DEFAULT NULL,
			text_model varchar(100) DEFAULT NULL,
			image_provider varchar(50) DEFAULT NULL,
			image_model varchar(100) DEFAULT NULL,
			tokens_used int(11) NOT NULL DEFAULT 0,
			error_message text DEFAULT NULL,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			completed_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY idx_status (status),
			KEY idx_post_id (post_id)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql_prompts );
		dbDelta( $sql_log );
	}

	private static function create_default_options(): void {
		if ( false !== get_option( 'dwap_options' ) ) {
			return;
		}

		add_option( 'dwap_options', array(
			'text_provider'      => 'openrouter',
			'text_api_key'       => '',
			'text_custom_url'    => '',
			'text_model'         => '',
			'image_provider'     => 'pixazo',
			'image_api_key'      => '',
			'image_custom_url'   => '',
			'image_model'        => 'flux-schnell',
			'schedule_enabled'   => 0,
			'schedule_frequency' => 'daily',
			'schedule_count'     => 1,
			'schedule_prompt_id' => 0,
			'publish_status'     => 'draft',
		) );
	}

	private static function create_default_prompt(): void {
		global $wpdb;

		$table = $wpdb->prefix . 'dwap_prompts';

		// Only insert if table is empty.
		$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( $count > 0 ) {
			return;
		}

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$table,
			array(
				'name'                    => __( 'Default SEO Article', 'dwap-ai-content' ),
				'system_prompt'           => 'You are an experienced SEO copywriter. Write well-structured, informative articles optimized for search engines. Use HTML formatting with h2, h3 headings, paragraphs, and lists where appropriate.',
				'article_prompt_template' => "Write an SEO-optimized article about: {topic}\n\nKeywords to include: {keywords}\nLanguage: {language}\n\nReturn the result in this format:\nTITLE: <article title>\nBODY:\n<article body in HTML>",
				'image_prompt_template'   => "Based on the following article title, create a short image generation prompt (max 50 words) describing a relevant, visually appealing image:\n\nTitle: {title}\n\nReturn ONLY the image prompt, nothing else.",
				'image_prompt_simplify'   => 1,
				'settings'                => wp_json_encode( array(
					'max_tokens'  => 2000,
					'temperature' => 0.7,
				) ),
				'is_default'              => 1,
			),
			array( '%s', '%s', '%s', '%s', '%d', '%s', '%d' )
		);
	}
}

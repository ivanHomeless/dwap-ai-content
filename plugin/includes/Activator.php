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
		update_option( 'dwap_db_version', DWAP_VERSION );
	}

	/**
	 * Runs dbDelta on existing install when plugin code version > stored DB version.
	 * Safely adds new columns without touching existing data.
	 */
	public static function maybe_upgrade_db(): void {
		$stored = get_option( 'dwap_db_version', '0.0.0' );
		if ( version_compare( $stored, DWAP_VERSION, '>=' ) ) {
			return;
		}
		self::create_tables();
		update_option( 'dwap_db_version', DWAP_VERSION );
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
			image_prompt text DEFAULT NULL,
			raw_response longtext DEFAULT NULL,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			completed_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY idx_status (status),
			KEY idx_post_id (post_id)
		) {$charset_collate};";

		$sql_rss = "CREATE TABLE {$wpdb->prefix}dwap_rss_history (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			guid varchar(255) NOT NULL,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY idx_guid (guid)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql_prompts );
		dbDelta( $sql_log );
		dbDelta( $sql_rss );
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
			'auto_taxonomies'    => 1,
			'publish_status'     => 'draft',
		) );
	}

	/**
	 * Default prompt data. Public so reset/migration tooling can reuse it.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_default_prompt_data(): array {
		return array(
			'name'                    => __( 'Default SEO Article', 'dwap-ai-content' ),
			'system_prompt'           => 'You are an expert SEO copywriter and digital marketing specialist. You have deep knowledge of internet marketing, SEO, SMM, content marketing, email marketing, web analytics, conversion optimization, and online advertising. Write well-structured, informative, and engaging articles optimized for search engines. Use HTML formatting with h2, h3 headings, paragraphs, and bullet lists where appropriate. Focus on practical advice, real examples, and actionable insights for the internet marketing niche. Always respond in Russian language.',
			'article_prompt_template' => "OUTPUT FORMAT — FOLLOW STRICTLY:\n- Start your response IMMEDIATELY with \"TITLE:\" (no preamble, no explanation, no thinking out loud).\n- Do NOT wrap your response in markdown code fences (no triple backticks, no ~~~, no \"```html\", no \"```markdown\").\n- Do NOT use markdown syntax (**bold**, *italic*, # headings) — use HTML tags only (<strong>, <em>, <h2>).\n- Output exactly four sections in this order: TITLE, CATEGORY, TAGS, BODY.\n\nTOPIC SELECTION:\nIf a topic is provided below, use it as the main subject.\nTopic: {topic}\nContext: {description}\n\nIf the topic above is empty, pick ONE narrow, specific topic from internet marketing:\n- SEO и поисковая оптимизация\n- Контент-маркетинг и копирайтинг\n- SMM и продвижение в соцсетях\n- Email-маркетинг и рассылки\n- Веб-аналитика и метрики\n- Контекстная и таргетированная реклама\n- Конверсия и юзабилити сайтов\n- AI-инструменты для маркетинга\n- Личный бренд и экспертность\n- Маркетплейсы и e-commerce\n\nPick something narrow (e.g. \"Оптимизация title tag для карточек товара\", not general \"SEO\").\nSelect 5-7 long-tail Russian keywords a real user would search for.\n\nTAXONOMIES:\nSelect ONE most suitable category from: {categories_list}.\nSelect 2-3 suitable tags from: {tags_list}.\n\nRESPONSE STRUCTURE (each on its own line):\nTITLE: <title in Russian>\nCATEGORY: <chosen_category_name>\nTAGS: <tag1>, <tag2>, <tag3>\nBODY: <article_body_in_html>\n\nBODY RULES:\n- Language: Russian.\n- Length: 1000-3000 words.\n- Do NOT repeat the title inside the body. The title goes ONLY in the TITLE: line.\n- The body must start directly with article content — the first element is <p> or <h2>.\n- FORBIDDEN opening sections (never use as the first heading): \"Введение\", \"Introduction\", \"Обзор\", \"Предисловие\".\n- FORBIDDEN closing sections (never use as heading): \"Заключение\", \"Conclusion\", \"Итоги\", \"Призыв к действию\", \"Call to Action\".\n- Use <h2> and <h3> with specific, topic-related titles only.\n- Include a practical tips section as <ul><li>.\n- End with an organic closing paragraph containing a call-to-action (no heading above it).\n- Integrate keywords naturally without stuffing.\n- Make the advice actionable — reader should be able to apply it immediately.\n- Use real-world examples where possible.",
			'image_prompt_template'   => "You are an expert prompt engineer for Flux Schnell image model. Read the article title and create one high-quality cover image prompt in English.\n\nTitle: {title}\n\nFlux Schnell rules:\n- Write in natural English, one flowing descriptive sentence (30-60 words)\n- Structure: Main subject → Action/Pose → Environment → Lighting → Camera parameters\n- Maximum ONE human figure, no crowds or group scenes\n- Add camera parameters for photorealism: lens type, aperture, composition (e.g. \"shot on 35mm lens, f/1.8, cinematic composition\")\n- Use physical metaphors instead of digital UI: represent SEO as a magnifying glass or compass, Analytics as glass bar charts, Communication as an envelope or glowing fiber, Security as a steel lock or shield.\n- Describe ONLY visual elements: shapes, colors, materials, light. Never mention written words, labels, signs, screens, or interfaces in your description\n- Front-load the most important visual element (Flux weights early tokens more)\n\nExample: \"A massive hourglass filled with flowing streams of golden light instead of sand, standing in a dark minimalist room, volumetric fog, shot on 50mm lens, f/2.0, cinematic composition, dramatic side lighting.\"\n\nReturn ONLY the image prompt, nothing else.",
			'image_prompt_simplify'   => 0,
			'settings'                => wp_json_encode( array(
				'max_tokens'  => 4000,
				'temperature' => 0.7,
			) ),
			'is_default'              => 1,
		);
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
			self::get_default_prompt_data(),
			array( '%s', '%s', '%s', '%s', '%d', '%s', '%d' )
		);
	}
}

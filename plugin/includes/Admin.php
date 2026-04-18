<?php

namespace DWAP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin area: menu pages, settings registration, asset enqueueing.
 */
class Admin {

	private string $plugin_name;
	private string $version;
	private string $option_name = 'dwap_options';

	public function __construct( string $plugin_name, string $version ) {
		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	public function enqueue_styles( string $hook ): void {
		if ( ! $this->is_plugin_page( $hook ) ) {
			return;
		}

		wp_enqueue_style(
			$this->plugin_name,
			DWAP_URL . 'admin/css/admin.css',
			array(),
			defined( 'WP_DEBUG' ) && WP_DEBUG ? filemtime( DWAP_DIR . 'admin/css/admin.css' ) : $this->version,
			'all'
		);
	}

	public function enqueue_scripts( string $hook ): void {
		if ( ! $this->is_plugin_page( $hook ) ) {
			return;
		}

		wp_enqueue_script(
			$this->plugin_name,
			DWAP_URL . 'admin/js/admin.js',
			array( 'jquery' ),
			defined( 'WP_DEBUG' ) && WP_DEBUG ? filemtime( DWAP_DIR . 'admin/js/admin.js' ) : $this->version,
			true
		);

		wp_localize_script( $this->plugin_name, 'dwapAjax', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'dwap_ajax_nonce' ),
		) );
	}

	/**
	 * Register top-level menu and subpages.
	 */
	public function add_menu_pages(): void {
		add_menu_page(
			__( 'DWAP AI Content', 'dwap-ai-content' ),
			__( 'AI Content', 'dwap-ai-content' ),
			'manage_options',
			'dwap-dashboard',
			array( $this, 'render_dashboard' ),
			'dashicons-admin-post',
			30
		);

		add_submenu_page(
			'dwap-dashboard',
			__( 'Dashboard', 'dwap-ai-content' ),
			__( 'Dashboard', 'dwap-ai-content' ),
			'manage_options',
			'dwap-dashboard',
			array( $this, 'render_dashboard' )
		);

		add_submenu_page(
			'dwap-dashboard',
			__( 'Text Settings', 'dwap-ai-content' ),
			__( 'Text Settings', 'dwap-ai-content' ),
			'manage_options',
			'dwap-text-settings',
			array( $this, 'render_text_settings' )
		);

		add_submenu_page(
			'dwap-dashboard',
			__( 'Image Settings', 'dwap-ai-content' ),
			__( 'Image Settings', 'dwap-ai-content' ),
			'manage_options',
			'dwap-image-settings',
			array( $this, 'render_image_settings' )
		);

		add_submenu_page(
			'dwap-dashboard',
			__( 'Prompts', 'dwap-ai-content' ),
			__( 'Prompts', 'dwap-ai-content' ),
			'manage_options',
			'dwap-prompts',
			array( $this, 'render_prompts' )
		);

		add_submenu_page(
			'dwap-dashboard',
			__( 'Schedule', 'dwap-ai-content' ),
			__( 'Schedule', 'dwap-ai-content' ),
			'manage_options',
			'dwap-schedule',
			array( $this, 'render_schedule' )
		);

		add_submenu_page(
			'dwap-dashboard',
			__( 'Generation Log', 'dwap-ai-content' ),
			__( 'Log', 'dwap-ai-content' ),
			'manage_options',
			'dwap-log',
			array( $this, 'render_log' )
		);
	}

	/**
	 * Register settings with WordPress Settings API.
	 */
	public function register_settings(): void {
		register_setting(
			'dwap_text_settings',
			$this->option_name,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_options' ),
				'default'           => self::get_defaults(),
			)
		);

		register_setting(
			'dwap_image_settings',
			$this->option_name,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_options' ),
				'default'           => self::get_defaults(),
			)
		);

		register_setting(
			'dwap_schedule_settings',
			$this->option_name,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_options' ),
				'default'           => self::get_defaults(),
			)
		);
	}

	/**
	 * Sanitize all plugin options.
	 */
	public function sanitize_options( array $input ): array {
		$current   = get_option( $this->option_name, self::get_defaults() );
		$sanitized = $current;

		// Text settings.
		if ( isset( $input['text_provider'] ) ) {
			$sanitized['text_provider'] = sanitize_text_field( $input['text_provider'] );
		}
		if ( isset( $input['text_api_key'] ) ) {
			$sanitized['text_api_key'] = sanitize_text_field( $input['text_api_key'] );
		}
		if ( isset( $input['text_custom_url'] ) ) {
			$sanitized['text_custom_url'] = esc_url_raw( $input['text_custom_url'] );
		}
		if ( isset( $input['text_model'] ) ) {
			$sanitized['text_model'] = sanitize_text_field( $input['text_model'] );
		}

		// Image settings.
		if ( isset( $input['image_provider'] ) ) {
			$sanitized['image_provider'] = sanitize_text_field( $input['image_provider'] );
		}
		if ( isset( $input['image_api_key'] ) ) {
			$sanitized['image_api_key'] = sanitize_text_field( $input['image_api_key'] );
		}
		if ( isset( $input['image_custom_url'] ) ) {
			$sanitized['image_custom_url'] = esc_url_raw( $input['image_custom_url'] );
		}
		if ( isset( $input['image_model'] ) ) {
			$sanitized['image_model'] = sanitize_text_field( $input['image_model'] );
		}

		// Schedule settings.
		if ( isset( $input['schedule_enabled'] ) ) {
			$sanitized['schedule_enabled'] = (int) $input['schedule_enabled'];
		}
		if ( isset( $input['schedule_frequency'] ) ) {
		        $allowed = array( '10min', 'hourly', 'twicedaily', 'daily', 'weekly' );
		        $value   = sanitize_text_field( $input['schedule_frequency'] );
		        $sanitized['schedule_frequency'] = in_array( $value, $allowed, true ) ? $value : 'daily';
		}		if ( isset( $input['schedule_count'] ) ) {
			$sanitized['schedule_count'] = max( 1, absint( $input['schedule_count'] ) );
		}
		if ( isset( $input['schedule_prompt_id'] ) ) {
		        $sanitized['schedule_prompt_id'] = absint( $input['schedule_prompt_id'] );
		}
		if ( isset( $input['auto_taxonomies'] ) ) {
		        $sanitized['auto_taxonomies'] = (int) $input['auto_taxonomies'];
		}
		if ( isset( $input['tags_auto_create'] ) ) {
		        $sanitized['tags_auto_create'] = (int) $input['tags_auto_create'];
		}
		if ( isset( $input['rss_feed_url'] ) ) {
		        $sanitized['rss_feed_url'] = esc_url_raw( $input['rss_feed_url'] );
		}
		if ( isset( $input['rss_feed_urls'] ) ) {
		        $lines = preg_split( '/\r\n|\r|\n/', (string) $input['rss_feed_urls'] );
		        $clean = array();
		        foreach ( $lines as $line ) {
		                $url = esc_url_raw( trim( $line ) );
		                if ( $url ) {
		                        $clean[] = $url;
		                }
		        }
		        $sanitized['rss_feed_urls'] = implode( "\n", $clean );
		}
		if ( isset( $input['publish_status'] ) ) {			$sanitized['publish_status'] = in_array( $input['publish_status'], array( 'draft', 'publish' ), true )
				? $input['publish_status']
				: 'draft';
		}

		return $sanitized;
	}

	/**
	 * Get default option values.
	 */
	public static function get_defaults(): array {
		return array(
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
			'tags_auto_create'   => 0,
			'rss_feed_url'       => '',
			'rss_feed_urls'      => '',
			'publish_status'     => 'draft',
			);
			}
	/**
	 * Get current options merged with defaults.
	 */
	public function get_options(): array {
		return wp_parse_args( get_option( $this->option_name, array() ), self::get_defaults() );
	}

	// Page renderers.

	public function render_dashboard(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		include DWAP_DIR . 'admin/views/dashboard.php';
	}

	public function render_text_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		include DWAP_DIR . 'admin/views/text-settings.php';
	}

	public function render_image_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		include DWAP_DIR . 'admin/views/image-settings.php';
	}

	public function render_prompts(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		include DWAP_DIR . 'admin/views/prompts.php';
	}

	public function render_schedule(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		include DWAP_DIR . 'admin/views/schedule.php';
	}

	public function render_log(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		include DWAP_DIR . 'admin/views/log.php';
	}

	// AJAX handlers (stubs for now).

	public function ajax_generate_article(): void {
		check_ajax_referer( 'dwap_ajax_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Unauthorized.', 'dwap-ai-content' ), 403 );
		}

		$prompt_id = absint( $_POST['prompt_id'] ?? 0 );
		$topic     = sanitize_text_field( $_POST['topic'] ?? '' );
		$keywords  = sanitize_text_field( $_POST['keywords'] ?? '' );
		$language  = sanitize_text_field( $_POST['language'] ?? 'en' );

		// Empty topic is intentional — the default prompt has a built-in topic-picker fallback.
		$variables = array(
			'topic'    => $topic,
			'keywords' => $keywords,
			'language' => $language,
		);

		try {
			$generator = new Generator();
			$result    = $generator->generate( $prompt_id, $variables );

			wp_send_json_success( array(
				'post_id'  => $result['post_id'],
				'edit_url' => get_edit_post_link( $result['post_id'], 'raw' ),
				'message'  => __( 'Article generated successfully!', 'dwap-ai-content' ),
			) );
		} catch ( \Exception $e ) {
			wp_send_json_error( $e->getMessage() );
		}
	}

	public function ajax_fetch_models(): void {
		check_ajax_referer( 'dwap_ajax_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Unauthorized.', 'dwap-ai-content' ), 403 );
		}

		$options = $this->get_options();

		if ( empty( $options['text_api_key'] ) ) {
			wp_send_json_error( __( 'API key is required to fetch models.', 'dwap-ai-content' ) );
		}

		// Check transient cache first.
		$cached = get_transient( 'dwap_openrouter_models' );
		if ( false !== $cached ) {
			wp_send_json_success( $cached );
		}

		try {
			$models = Providers\Provider_Factory::fetch_openrouter_free_models( $options['text_api_key'] );
			set_transient( 'dwap_openrouter_models', $models, HOUR_IN_SECONDS );
			wp_send_json_success( $models );
		} catch ( \Exception $e ) {
			wp_send_json_error( $e->getMessage() );
		}
	}

	/**
	 * Check if current admin page belongs to this plugin.
	 */
	private function is_plugin_page( string $hook ): bool {
		$pages = array(
			'toplevel_page_dwap-dashboard',
			'ai-content_page_dwap-text-settings',
			'ai-content_page_dwap-image-settings',
			'ai-content_page_dwap-prompts',
			'ai-content_page_dwap-schedule',
			'ai-content_page_dwap-log',
		);

		return in_array( $hook, $pages, true );
	}
}

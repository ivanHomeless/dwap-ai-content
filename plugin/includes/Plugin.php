<?php

namespace DWAP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main plugin class. Registers all hooks and initializes components.
 */
class Plugin {

	private string $version;
	private string $plugin_name;

	public function __construct() {
		$this->version     = DWAP_VERSION;
		$this->plugin_name = 'dwap-ai-content';
	}

	/**
	 * Register all hooks and initialize plugin.
	 */
	public function run(): void {
		add_action( 'plugins_loaded', array( Activator::class, 'maybe_upgrade_db' ) );
		$this->set_locale();
		$this->define_admin_hooks();
		$this->define_scheduler();
	}

	private function set_locale(): void {
		$i18n = new I18n();
		add_action( 'plugins_loaded', array( $i18n, 'load_plugin_textdomain' ) );
	}

	private function define_admin_hooks(): void {
		$admin = new Admin( $this->plugin_name, $this->version );

		add_action( 'admin_enqueue_scripts', array( $admin, 'enqueue_styles' ) );
		add_action( 'admin_enqueue_scripts', array( $admin, 'enqueue_scripts' ) );
		add_action( 'admin_menu', array( $admin, 'add_menu_pages' ) );
		add_action( 'admin_init', array( $admin, 'register_settings' ) );

		// AJAX handlers.
		add_action( 'wp_ajax_dwap_generate_article', array( $admin, 'ajax_generate_article' ) );
		add_action( 'wp_ajax_dwap_fetch_models', array( $admin, 'ajax_fetch_models' ) );
	}

	private function define_scheduler(): void {
		$scheduler = new Scheduler();
		add_action( 'dwap_scheduled_generation', array( $scheduler, 'run_scheduled_generation' ) );
		add_action( 'admin_init', array( $scheduler, 'maybe_update_schedule' ) );
	}

	public function get_plugin_name(): string {
		return $this->plugin_name;
	}

	public function get_version(): string {
		return $this->version;
	}
}

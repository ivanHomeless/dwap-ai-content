<?php
/**
 * Plugin Name:       DWAP AI Content
 * Plugin URI:        https://github.com/ivanHomeless/dwap-ai-content
 * Description:       AI-powered SEO article generator with automatic image creation. Supports OpenRouter, Polza.ai, Pixazo and custom OpenAI-compatible providers.
 * Version:           1.0.0
 * Requires at least: 5.0
 * Requires PHP:      8.2
 * Author:            Dmitry Ilyin
 * Author URI:        https://github.com/ivanHomeless/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       dwap-ai-content
 * Domain Path:       /languages
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin constants.
define( 'DWAP_VERSION', '1.1.0' );
define( 'DWAP_FILE', __FILE__ );
define( 'DWAP_DIR', plugin_dir_path( __FILE__ ) );
define( 'DWAP_URL', plugin_dir_url( __FILE__ ) );
define( 'DWAP_BASENAME', plugin_basename( __FILE__ ) );

// Composer autoload.
if ( file_exists( DWAP_DIR . 'vendor/autoload.php' ) ) {
	require_once DWAP_DIR . 'vendor/autoload.php';
}

// Activation / Deactivation.
register_activation_hook( __FILE__, array( 'DWAP\\Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'DWAP\\Deactivator', 'deactivate' ) );

/**
 * Bootstrap the plugin.
 */
function dwap_run() {
	$plugin = new DWAP\Plugin();
	$plugin->run();
}

dwap_run();

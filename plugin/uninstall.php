<?php
/**
 * Fired when the plugin is uninstalled.
 * Removes all plugin data: options, database tables, scheduled events.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Remove options.
delete_option( 'dwap_options' );

// Remove database tables.
global $wpdb;
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}dwap_prompts" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}dwap_generation_log" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

// Clear any remaining scheduled events.
wp_clear_scheduled_hook( 'dwap_scheduled_generation' );

// Clean up transients.
delete_transient( 'dwap_openrouter_models' );

<?php
/**
 * One-off helper: reset the default prompt in DB to match Activator's current defaults.
 * Usage (in container):
 *   docker exec dmitra_i-wp-ai-plugin-wordpress-1 php /var/www/html/wp-content/plugins/dwap-ai-content/tools/reset-default-prompt.php
 */

if ( PHP_SAPI !== 'cli' ) {
	die( 'CLI only' );
}

$_SERVER['HTTP_HOST']   = 'localhost';
$_SERVER['REQUEST_URI'] = '/';

require '/var/www/html/wp-load.php';
require_once __DIR__ . '/../includes/Activator.php';

global $wpdb;
$table = $wpdb->prefix . 'dwap_prompts';

$default_id = (int) $wpdb->get_var( "SELECT id FROM {$table} WHERE is_default = 1 LIMIT 1" );

$data = \DWAP\Activator::get_default_prompt_data();

if ( $default_id > 0 ) {
	$result = $wpdb->update(
		$table,
		$data,
		array( 'id' => $default_id ),
		array( '%s', '%s', '%s', '%s', '%d', '%s', '%d' ),
		array( '%d' )
	);
	echo "Updated default prompt id={$default_id} (rows_affected={$result})\n";
} else {
	$wpdb->insert( $table, $data, array( '%s', '%s', '%s', '%s', '%d', '%s', '%d' ) );
	echo "Inserted default prompt id={$wpdb->insert_id}\n";
}

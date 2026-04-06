<?php

namespace DWAP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles plugin deactivation: clears scheduled events.
 */
class Deactivator {

	public static function deactivate(): void {
		wp_clear_scheduled_hook( 'dwap_scheduled_generation' );
	}
}

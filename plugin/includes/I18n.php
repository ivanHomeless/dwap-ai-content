<?php

namespace DWAP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Internationalization support.
 */
class I18n {

	public function load_plugin_textdomain(): void {
		load_plugin_textdomain(
			'dwap-ai-content',
			false,
			dirname( DWAP_BASENAME ) . '/languages/'
		);
	}
}

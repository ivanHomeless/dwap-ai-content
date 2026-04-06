<?php

namespace DWAP\Providers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Interface for text generation providers.
 */
interface Text_Provider_Interface {

	/**
	 * Generate text content.
	 *
	 * @param string $system_prompt System instructions for the AI.
	 * @param string $user_prompt   User prompt with the actual request.
	 * @param array  $params        Additional parameters (max_tokens, temperature, etc.).
	 * @return array{content: string, tokens_used: int, model: string}
	 * @throws \RuntimeException On API errors.
	 */
	public function generate( string $system_prompt, string $user_prompt, array $params = array() ): array;

	/**
	 * Get the provider identifier.
	 */
	public function get_id(): string;

	/**
	 * Get the display name.
	 */
	public function get_name(): string;
}

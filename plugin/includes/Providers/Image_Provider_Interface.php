<?php

namespace DWAP\Providers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Interface for image generation providers.
 */
interface Image_Provider_Interface {

	/**
	 * Generate an image from a text prompt.
	 *
	 * @param string $prompt Text description of the image to generate.
	 * @param array  $params Additional parameters (size, model, etc.).
	 * @return array{url: string, model: string} URL of the generated image.
	 * @throws \RuntimeException On API errors.
	 */
	public function generate( string $prompt, array $params = array() ): array;

	/**
	 * Get the provider identifier.
	 */
	public function get_id(): string;

	/**
	 * Get the display name.
	 */
	public function get_name(): string;
}

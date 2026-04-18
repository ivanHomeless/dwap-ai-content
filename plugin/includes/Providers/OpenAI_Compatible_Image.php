<?php

namespace DWAP\Providers;

use OpenAI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Base image provider for OpenAI-compatible APIs (/v1/images/generations).
 * Works with Polza.ai and custom endpoints.
 */
class OpenAI_Compatible_Image implements Image_Provider_Interface {

	protected string $api_key;
	protected string $base_url;
	protected string $model;
	protected string $provider_id;
	protected string $provider_name;

	public function __construct( string $api_key, string $base_url, string $model, string $provider_id = 'custom', string $provider_name = 'Custom' ) {
		$this->api_key       = $api_key;
		$this->base_url      = rtrim( $base_url, '/' );
		$this->model         = $model;
		$this->provider_id   = $provider_id;
		$this->provider_name = $provider_name;
	}

	public function generate( string $prompt, array $params = array() ): array {
		$client = OpenAI::factory()
			->withApiKey( $this->api_key )
			->withBaseUri( $this->base_url )
			->withHttpClient( new \GuzzleHttp\Client( array( 'timeout' => 60 ) ) )
			->make();

		$request_params = array(
			'model'           => $params['model'] ?? $this->model,
			'prompt'          => $prompt,
			'n'               => 1,
			'size'            => $params['size'] ?? '1024x1024',
			'response_format' => 'url',
		);

		$provider_name = $this->provider_name;

		$response = Retry_Handler::execute(
			fn() => $client->images()->create( $request_params ),
			$provider_name
		);

		$url = $response->data[0]->url ?? '';

		if ( empty( $url ) ) {
			throw new \RuntimeException(
				sprintf( '[%s] No image URL in response.', $this->provider_name )
			);
		}

		return array(
			'url'   => $url,
			'model' => $params['model'] ?? $this->model,
		);
	}

	public function get_id(): string {
		return $this->provider_id;
	}

	public function get_name(): string {
		return $this->provider_name;
	}
}

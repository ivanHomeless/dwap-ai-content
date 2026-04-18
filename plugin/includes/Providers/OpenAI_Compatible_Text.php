<?php

namespace DWAP\Providers;

use OpenAI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Base text provider for OpenAI-compatible APIs.
 * Works with OpenRouter, Polza.ai, and custom endpoints.
 */
class OpenAI_Compatible_Text implements Text_Provider_Interface {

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

	public function generate( string $system_prompt, string $user_prompt, array $params = array() ): array {
		$client = $this->create_client();

		$request_params = array(
			'model'       => $this->model,
			'messages'    => array(
				array( 'role' => 'system', 'content' => $system_prompt ),
				array( 'role' => 'user', 'content' => $user_prompt ),
			),
			'max_tokens'  => (int) ( $params['max_tokens'] ?? 4000 ),
			'temperature' => (float) ( $params['temperature'] ?? 0.7 ),
		);

		$provider_name = $this->provider_name;

		$response = Retry_Handler::execute(
			function () use ( $client, $request_params, $provider_name ) {
				$response = $client->chat()->create( $request_params );

				$choice  = $response->choices[0] ?? null;
				$content = $choice?->message?->content ?? '';
				$finish  = $choice?->finishReason ?? 'unknown';

				// Empty response — retryable (common with free models).
				if ( empty( $content ) ) {
					$debug = array(
						'finish_reason' => $finish,
						'choices_count' => count( $response->choices ?? array() ),
						'model'         => $response->model ?? '',
					);
					throw new \RuntimeException(
						sprintf(
							'Empty response from API. finish_reason=%s, debug=%s',
							$finish,
							wp_json_encode( $debug )
						)
					);
				}

				return $response;
			},
			$provider_name
		);

		$choice      = $response->choices[0] ?? null;
		$content     = $choice?->message?->content ?? '';
		$tokens_used = ( $response->usage?->promptTokens ?? 0 ) + ( $response->usage?->completionTokens ?? 0 );

		return array(
			'content'     => $content,
			'tokens_used' => $tokens_used,
			'model'       => $response->model ?? $this->model,
		);
	}

	public function get_id(): string {
		return $this->provider_id;
	}

	public function get_name(): string {
		return $this->provider_name;
	}

	/**
	 * Create OpenAI client with custom base URL.
	 */
	protected function create_client(): \OpenAI\Client {
		return OpenAI::factory()
			->withApiKey( $this->api_key )
			->withBaseUri( $this->base_url )
			->withHttpHeader( 'HTTP-Referer', home_url() )
			->withHttpHeader( 'X-Title', 'DWAP AI Content' )
			->withHttpClient( new \GuzzleHttp\Client( array( 'timeout' => 180 ) ) )
			->make();
	}

	/**
	 * Fetch available models from the API.
	 *
	 * @return array<array{id: string, name: string}>
	 */
	public function fetch_models(): array {
		$client = $this->create_client();

		try {
			$response = $client->models()->list();
		} catch ( \Exception $e ) {
			throw new \RuntimeException(
				sprintf( '[%s] Failed to fetch models: %s', $this->provider_name, $e->getMessage() )
			);
		}

		$models = array();
		foreach ( $response->data as $model ) {
			$models[] = array(
				'id'   => $model->id,
				'name' => $model->id,
			);
		}

		return $models;
	}
}

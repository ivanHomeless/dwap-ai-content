<?php

namespace DWAP\Providers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pixazo image provider (non-OpenAI API).
 * Uses wp_remote_post() for HTTP requests.
 *
 * Each model has its own endpoint, request params, and response field.
 * All models below are FREE ($0).
 * Docs: https://www.pixazo.ai/models/stable-diffusion
 */
class Pixazo_Image implements Image_Provider_Interface {

	private string $api_key;
	private string $model;

	/**
	 * Model configurations: endpoint, default request params, response URL field.
	 */
	private const MODELS = array(
		'flux-schnell' => array(
		        'name'       => 'Flux Schnell (Free)',
		        'endpoint'   => 'https://gateway.pixazo.ai/flux-1-schnell/v1/getData',
		        'url_field'  => 'output',          // {"output": "https://..."}
		        'defaults'   => array(
		                'num_steps' => 4,
		                'seed'      => 0,              // 0 = random
		                'width'     => 1024,
		                'height'    => 1024,
		        ),
		),
		);
	public function __construct( string $api_key, string $model = 'flux-schnell' ) {
		$this->api_key = $api_key;
		$this->model   = $model;
	}

	/**
	 * Get list of available models for admin UI.
	 *
	 * @return array<string, string> model_id => display_name
	 */
	public static function get_available_models(): array {
		$models = array();
		foreach ( self::MODELS as $id => $config ) {
			$models[ $id ] = $config['name'];
		}
		return $models;
	}

	public function generate( string $prompt, array $params = array() ): array {
		$model_id = $params['model'] ?? $this->model;
		$config   = self::MODELS[ $model_id ] ?? self::MODELS['flux-schnell'];
		$api_key  = $this->api_key;

		// Build request body: start with defaults, merge user params, always set prompt.
		$request_body           = $config['defaults'];
		$request_body['prompt'] = $prompt;

		// Replace seed=0 with random.
		if ( isset( $request_body['seed'] ) && 0 === $request_body['seed'] ) {
			$request_body['seed'] = rand( 1, 9999999 );
		}

		// Allow overrides from $params.
		foreach ( $config['defaults'] as $key => $default ) {
			if ( isset( $params[ $key ] ) ) {
				$request_body[ $key ] = $params[ $key ];
			}
		}

		$endpoint  = $config['endpoint'];
		$url_field = $config['url_field'];

		$data = Retry_Handler::execute( function () use ( $endpoint, $api_key, $request_body ) {
			$response = wp_remote_post( $endpoint, array(
				'headers' => array(
					'Content-Type'              => 'application/json',
					'Cache-Control'             => 'no-cache',
					'Ocp-Apim-Subscription-Key' => $api_key,
				),
				'body'    => wp_json_encode( $request_body ),
				'timeout' => 60,
			) );

			if ( is_wp_error( $response ) ) {
				throw new \RuntimeException(
					sprintf( 'HTTP error: %s', $response->get_error_message() )
				);
			}

			$code = wp_remote_retrieve_response_code( $response );
			$body = wp_remote_retrieve_body( $response );

			if ( $code < 200 || $code >= 300 ) {
				throw new \RuntimeException(
					sprintf( 'API returned HTTP %d: %s', $code, $body ),
					$code
				);
			}

			return json_decode( $body, true );
		}, 'Pixazo' );

		// Extract URL using the model's specific response field.
		$url = $this->extract_url( $data, $url_field );

		if ( empty( $url ) ) {
			throw new \RuntimeException(
				sprintf(
					'[Pixazo/%s] No image URL in response. Field: %s, Keys: %s',
					$model_id,
					$url_field,
					implode( ', ', array_keys( $data ?? array() ) )
				)
			);
		}

		return array(
			'url'   => $url,
			'model' => $model_id,
		);
	}

	public function get_id(): string {
		return 'pixazo';
	}

	public function get_name(): string {
		return 'Pixazo';
	}

	/**
	 * Extract image URL from response using the expected field name.
	 * Falls back to other known field names.
	 */
	private function extract_url( ?array $data, string $primary_field ): string {
		if ( empty( $data ) ) {
			return '';
		}

		// Try primary field.
		if ( ! empty( $data[ $primary_field ] ) ) {
			$val = $data[ $primary_field ];
			return is_array( $val ) ? ( $val[0] ?? '' ) : $val;
		}

		// Fallback: try all known field names.
		$fallbacks = array( 'output', 'image_url', 'imageUrl' );
		foreach ( $fallbacks as $field ) {
			if ( ! empty( $data[ $field ] ) ) {
				$val = $data[ $field ];
				return is_array( $val ) ? ( $val[0] ?? '' ) : $val;
			}
		}

		return '';
	}
}

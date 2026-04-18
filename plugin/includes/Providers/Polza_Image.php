<?php

namespace DWAP\Providers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Polza.ai async image provider.
 */
class Polza_Image implements Image_Provider_Interface {

	private string $api_key;
	private string $model;
	private string $base_url = 'https://polza.ai/api/v1/media';

	public function __construct( string $api_key, string $model = 'google/gemini-3.1-flash-image-preview' ) {
		$this->api_key = $api_key;
		$this->model   = $model;
	}

	/**
	 * Generate image and wait for result (async polling).
	 */
	public function generate( string $prompt, array $params = array() ): array {
		$model = $params['model'] ?? $this->model;

		$input = array(
			'prompt'       => $prompt,
			'aspect_ratio' => $params['aspect_ratio'] ?? '16:9',
		);

		// 1. Send generation request (returns immediately with status=pending).
		$response = wp_remote_post( $this->base_url, array(
			'headers' => array(
				'Content-Type'  => 'application/json',
				'Authorization' => 'Bearer ' . $this->api_key,
			),
			'body'    => wp_json_encode( array(
				'model' => $model,
				'input' => $input,
				'async' => true,
			) ),
			'timeout' => 30,
		) );

		if ( is_wp_error( $response ) ) {
			throw new \RuntimeException( '[Polza.ai] Request failed: ' . $response->get_error_message() );
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $code < 200 || $code >= 300 ) {
			throw new \RuntimeException( sprintf( '[Polza.ai] API returned HTTP %d: %s', $code, wp_remote_retrieve_body( $response ) ) );
		}

		$request_id = $body['id'] ?? '';

		if ( empty( $request_id ) ) {
			throw new \RuntimeException( '[Polza.ai] No id in response.' );
		}

		// 2. Poll for result (up to ~150 seconds, 3s interval per docs recommendation).
		$url          = '';
		$last_status  = '';
		$last_body    = '';
		$last_http    = 0;
		for ( $i = 0; $i < 50; $i++ ) {
			sleep( 3 );

			$check = wp_remote_get( $this->base_url . '/' . $request_id, array(
				'headers' => array(
					'Authorization' => 'Bearer ' . $this->api_key,
				),
				'timeout' => 30,
			) );

			if ( is_wp_error( $check ) ) {
				$last_body = 'WP_Error: ' . $check->get_error_message();
				continue;
			}

			$last_http = wp_remote_retrieve_response_code( $check );
			$last_body = wp_remote_retrieve_body( $check );

			if ( $last_http < 200 || $last_http >= 300 ) {
				throw new \RuntimeException( sprintf(
					'[Polza.ai] Status poll returned HTTP %d for id=%s: %s',
					$last_http,
					$request_id,
					$last_body
				) );
			}

			$status_body = json_decode( $last_body, true );
			$last_status = $status_body['status'] ?? '';

			if ( 'completed' === $last_status ) {
				// `data` is an array of generated media (docs incorrectly document it as object).
				$data = $status_body['data'] ?? array();
				$url  = is_array( $data ) && isset( $data[0]['url'] )
					? $data[0]['url']
					: ( $data['url'] ?? '' );
				if ( empty( $url ) ) {
					throw new \RuntimeException( '[Polza.ai] status=completed but no URL in response: ' . $last_body );
				}
				break;
			}

			if ( 'failed' === $last_status || 'cancelled' === $last_status ) {
				$error = is_array( $status_body['error'] ?? null )
					? wp_json_encode( $status_body['error'] )
					: ( $status_body['error'] ?? 'Unknown error' );
				throw new \RuntimeException( '[Polza.ai] Generation ' . $last_status . ': ' . $error );
			}
		}

		if ( empty( $url ) ) {
			throw new \RuntimeException( sprintf(
				'[Polza.ai] Poll timed out after 150s. id=%s last_status=%s last_http=%d last_body=%s',
				$request_id,
				$last_status,
				$last_http,
				$last_body
			) );
		}

		return array(
			'url'   => $url,
			'model' => $model,
		);
	}

	public function get_id(): string {
		return 'polza';
	}

	public function get_name(): string {
		return 'Polza.ai';
	}
}

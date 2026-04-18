<?php

namespace DWAP\Providers;

use DWAP\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Factory for creating provider instances based on plugin settings.
 */
class Provider_Factory {

	/**
	 * Provider base URLs.
	 */
	private const TEXT_URLS = array(
	        'openrouter' => 'https://openrouter.ai/api/v1',
	        'polza'      => 'https://api.polza.ai/v1',
	);

	private const IMAGE_URLS = array(
	        'polza' => 'https://api.polza.ai/v1',
	);

	private const PROVIDER_NAMES = array(
	        'openrouter' => 'OpenRouter',
	        'polza'      => 'Polza.ai',
	        'pixazo'     => 'Pixazo',
	        'custom'     => 'Custom',
	);

	/**
	 * Create a text provider from current settings.
	 */
	public static function create_text_provider( ?array $options = null ): Text_Provider_Interface {
	        if ( null === $options ) {
	                $options = wp_parse_args( get_option( 'dwap_options', array() ), Admin::get_defaults() );
	        }

	        $provider = $options['text_provider'];
	        $api_key  = $options['text_api_key'];
	        $model    = $options['text_model'];

	        if ( empty( $api_key ) ) {
	                throw new \RuntimeException( __( 'Text API key is not configured.', 'dwap-ai-content' ) );
	        }

	        if ( empty( $model ) ) {
	                throw new \RuntimeException( __( 'Text model is not selected.', 'dwap-ai-content' ) );
	        }

	        $base_url = match ( $provider ) {
	                'openrouter' => self::TEXT_URLS['openrouter'],
	                'polza'      => self::TEXT_URLS['polza'],
	                'custom'     => $options['text_custom_url'],
	                default      => throw new \RuntimeException( sprintf( 'Unknown text provider: %s', $provider ) ),
	        };

	        if ( empty( $base_url ) ) {
	                throw new \RuntimeException( __( 'Custom API URL is not configured.', 'dwap-ai-content' ) );
	        }

	        return new OpenAI_Compatible_Text(
	                $api_key,
	                $base_url,
	                $model,
	                $provider,
	                self::PROVIDER_NAMES[ $provider ] ?? $provider
	        );
	}

	/**
	 * Create an image provider from current settings.
	 */
	public static function create_image_provider( ?array $options = null ): Image_Provider_Interface {
	        if ( null === $options ) {
	                $options = wp_parse_args( get_option( 'dwap_options', array() ), Admin::get_defaults() );
	        }

	        $provider = $options['image_provider'];
	        $api_key  = $options['image_api_key'];
	        $model    = $options['image_model'];

	        if ( empty( $api_key ) ) {
	                throw new \RuntimeException( __( 'Image API key is not configured.', 'dwap-ai-content' ) );
	        }

	        if ( 'pixazo' === $provider ) {
	                return new Pixazo_Image( $api_key, $model );
	        }

	        if ( 'polza' === $provider ) {
	                return new Polza_Image( $api_key, $model );
	        }

	        $base_url = match ( $provider ) {
	                'custom' => $options['image_custom_url'],
	                default  => throw new \RuntimeException( sprintf( 'Unknown image provider: %s', $provider ) ),
	        };

	        if ( empty( $base_url ) ) {
	                throw new \RuntimeException( __( 'Custom Image API URL is not configured.', 'dwap-ai-content' ) );
	        }

	        return new OpenAI_Compatible_Image(
	                $api_key,
	                $base_url,
	                $model,
	                $provider,
	                self::PROVIDER_NAMES[ $provider ] ?? $provider
	        );
	}
	/**
	 * Fetch text models from OpenRouter (free models).
	 *
	 * @return array<array{id: string, name: string}>
	 */
	public static function fetch_openrouter_free_models( string $api_key ): array {
		$response = wp_remote_get( 'https://openrouter.ai/api/v1/models', array(
			'headers' => array(
				'Authorization' => 'Bearer ' . $api_key,
			),
			'timeout' => 30,
		) );

		if ( is_wp_error( $response ) ) {
			throw new \RuntimeException( $response->get_error_message() );
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		$data = $body['data'] ?? array();

		$free_models = array();
		foreach ( $data as $model ) {
			// Filter free models (pricing = 0).
			$prompt_price     = (float) ( $model['pricing']['prompt'] ?? 1 );
			$completion_price = (float) ( $model['pricing']['completion'] ?? 1 );

			if ( $prompt_price <= 0 && $completion_price <= 0 ) {
			        // Only text models (exclude image-only models).
			        $modalities = $model['architecture']['modality'] ?? '';
			        if ( str_ends_with( $modalities, '->text' ) ) {
			                $free_models[] = array(
			                        'id'   => $model['id'],
			                        'name' => $model['name'] ?? $model['id'],
			                );
			        }
			}		}

		usort( $free_models, fn( $a, $b ) => strcmp( $a['name'], $b['name'] ) );

		return $free_models;
	}
}

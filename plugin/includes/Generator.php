<?php

namespace DWAP;

use DWAP\Providers\Provider_Factory;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Orchestrates the full article generation pipeline:
 * text generation → image prompt → image generation → WP post creation.
 */
class Generator {

	/**
	 * Generate a complete article with image.
	 *
	 * @param int   $prompt_id Prompt template ID.
	 * @param array $variables Variables to substitute in the prompt template (topic, keywords, language).
	 * @return array{post_id: int, log_id: int}
	 * @throws \RuntimeException On failure.
	 */
	public function generate( int $prompt_id = 0, array $variables = array() ): array {
		$options = wp_parse_args( get_option( 'dwap_options', array() ), Admin::get_defaults() );

		// Get prompt template.
		$prompt = $prompt_id > 0
			? Prompt_Manager::get( $prompt_id )
			: Prompt_Manager::get_default();

		if ( ! $prompt ) {
			throw new \RuntimeException( __( 'No prompt template found.', 'dwap-ai-content' ) );
		}

		// Parse settings from prompt.
		$prompt_settings = json_decode( $prompt->settings ?? '{}', true ) ?: array();
		$prompt_settings = wp_parse_args( $prompt_settings, array(
			'max_tokens'  => 2000,
			'temperature' => 0.7,
		) );

		// Create log entry.
		$log_id = Logger::create( array(
			'prompt_id'      => $prompt->id,
			'status'         => 'generating',
			'text_provider'  => $options['text_provider'],
			'text_model'     => $options['text_model'],
			'image_provider' => $options['image_provider'],
			'image_model'    => $options['image_model'],
		) );

		try {
			// Step 1: Generate article text.
			$text_result = $this->generate_text( $prompt, $variables, $prompt_settings, $options );
			$title       = $text_result['title'];
			$body        = $text_result['body'];
			$tokens_used = $text_result['tokens_used'];

			// Update log with token usage.
			Logger::update( $log_id, array(
				'tokens_used' => $tokens_used,
				'text_model'  => $text_result['model'],
			) );

			// Step 2: Generate image.
			$image_id    = null;
			$image_error = null;
			try {
				$image_id = $this->generate_and_attach_image( $prompt, $title, $options );
			} catch ( \Exception $e ) {
				// Image generation failure is non-fatal — article still gets created.
				$image_error = $e->getMessage();
			}

			// Step 3: Create WordPress post.
			$post_id = $this->create_post( $title, $body, $image_id, $options['publish_status'] );

			// Step 4: Update log — "partial" if image failed, "success" if all good.
			$final_update = array(
				'status'       => $image_error ? 'partial' : 'success',
				'post_id'      => $post_id,
				'completed_at' => current_time( 'mysql' ),
			);
			if ( $image_error ) {
				$final_update['error_message'] = 'Image failed: ' . $image_error;
			}
			Logger::update( $log_id, $final_update );

			return array(
				'post_id' => $post_id,
				'log_id'  => $log_id,
			);

		} catch ( \Exception $e ) {
			Logger::update( $log_id, array(
				'status'        => 'failed',
				'error_message' => $e->getMessage(),
				'completed_at'  => current_time( 'mysql' ),
			) );
			throw $e;
		}
	}

	/**
	 * Generate article text using the configured text provider.
	 *
	 * @return array{title: string, body: string, tokens_used: int, model: string}
	 */
	private function generate_text( object $prompt, array $variables, array $params, array $options ): array {
		$text_provider = Provider_Factory::create_text_provider( $options );

		// Build user prompt from template.
		$user_prompt = Prompt_Manager::render_template(
			$prompt->article_prompt_template,
			$variables
		);

		// Call API.
		$result = $text_provider->generate(
			$prompt->system_prompt,
			$user_prompt,
			$params
		);

		// Parse title and body from response.
		$parsed = $this->parse_article( $result['content'] );

		return array(
			'title'       => $parsed['title'],
			'body'        => $parsed['body'],
			'tokens_used' => $result['tokens_used'],
			'model'       => $result['model'],
		);
	}

	/**
	 * Generate image prompt, call image provider, download and attach to media library.
	 *
	 * @return int|null Attachment ID or null on failure.
	 */
	private function generate_and_attach_image( object $prompt, string $title, array $options ): ?int {
		$image_provider = Provider_Factory::create_image_provider( $options );

		// Generate image prompt using text AI.
		$image_prompt = $this->generate_image_prompt( $prompt, $title, $options );

		// Call image generation API.
		$result = $image_provider->generate( $image_prompt, array(
			'model' => $options['image_model'],
		) );

		if ( empty( $result['url'] ) ) {
			return null;
		}

		// Download image and add to media library.
		return $this->sideload_image( $result['url'], $title );
	}

	/**
	 * Generate an image prompt based on the article title.
	 */
	private function generate_image_prompt( object $prompt, string $title, array $options ): string {
		$template = $prompt->image_prompt_template;

		if ( empty( $template ) ) {
			// Fallback: simple prompt from title.
			return $this->simplify_prompt( $title );
		}

		$rendered = Prompt_Manager::render_template( $template, array( 'title' => $title ) );

		// Use text AI to generate the image prompt.
		try {
			$text_provider = Provider_Factory::create_text_provider( $options );
			$result        = $text_provider->generate(
				'You are a helpful assistant that creates concise image generation prompts.',
				$rendered,
				array( 'max_tokens' => 100, 'temperature' => 0.8 )
			);
			$image_prompt = trim( $result['content'] );
		} catch ( \Exception $e ) {
			// Fallback to simple prompt on error.
			$image_prompt = $title;
		}

		// Simplify if needed (for free models).
		if ( $prompt->image_prompt_simplify ) {
			$image_prompt = $this->simplify_prompt( $image_prompt );
		}

		return $image_prompt;
	}

	/**
	 * Simplify a prompt for basic image models (SD, Flux Schnell).
	 * Limits length and removes complex instructions.
	 */
	private function simplify_prompt( string $prompt ): string {
		// Remove HTML, trim whitespace.
		$prompt = wp_strip_all_tags( $prompt );
		$prompt = preg_replace( '/\s+/', ' ', $prompt );

		// Limit to ~50 words.
		$words = explode( ' ', $prompt );
		if ( count( $words ) > 50 ) {
			$prompt = implode( ' ', array_slice( $words, 0, 50 ) );
		}

		return trim( $prompt );
	}

	/**
	 * Parse AI response into title and body.
	 *
	 * Expected format:
	 * TITLE: <title>
	 * BODY:
	 * <html content>
	 *
	 * @return array{title: string, body: string}
	 */
	private function parse_article( string $content ): array {
		$title = '';
		$body  = $content;

		// Try to extract TITLE: line.
		if ( preg_match( '/^TITLE:\s*(.+)$/mi', $content, $matches ) ) {
			$title = trim( $matches[1] );
		}

		// Extract BODY: content.
		if ( preg_match( '/BODY:\s*\n(.*)/si', $content, $matches ) ) {
			$body = trim( $matches[1] );
		} elseif ( ! empty( $title ) ) {
			// Remove the TITLE line from body.
			$body = preg_replace( '/^TITLE:\s*.+\n*/mi', '', $content );
			$body = trim( $body );
		}

		// Fallback: use first line as title.
		if ( empty( $title ) ) {
			$lines = explode( "\n", $content, 2 );
			$title = wp_strip_all_tags( trim( $lines[0] ) );
			$body  = isset( $lines[1] ) ? trim( $lines[1] ) : $content;
		}

		// Clean up title (remove markdown headers, quotes).
		$title = preg_replace( '/^[#"\']+\s*/', '', $title );
		$title = preg_replace( '/["\']$/', '', $title );

		return array(
			'title' => $title,
			'body'  => $body,
		);
	}

	/**
	 * Download an image from URL and add to WordPress media library.
	 *
	 * @return int Attachment ID.
	 */
	private function sideload_image( string $url, string $title ): int {
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		// Download to temp file.
		$tmp = download_url( $url, 120 );

		if ( is_wp_error( $tmp ) ) {
			throw new \RuntimeException(
				sprintf( 'Failed to download image: %s', $tmp->get_error_message() )
			);
		}

		$file_array = array(
			'name'     => sanitize_file_name( sanitize_title( $title ) ) . '.png',
			'tmp_name' => $tmp,
		);

		$attachment_id = media_handle_sideload( $file_array, 0, $title );

		if ( is_wp_error( $attachment_id ) ) {
			@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			throw new \RuntimeException(
				sprintf( 'Failed to sideload image: %s', $attachment_id->get_error_message() )
			);
		}

		return $attachment_id;
	}

	/**
	 * Create a WordPress post with the generated content.
	 *
	 * @return int Post ID.
	 */
	private function create_post( string $title, string $body, ?int $image_id, string $status = 'draft' ): int {
		$post_data = array(
			'post_title'   => wp_strip_all_tags( $title ),
			'post_content' => wp_kses_post( $body ),
			'post_status'  => $status,
			'post_author'  => get_current_user_id() ?: 1,
			'post_type'    => 'post',
		);

		$post_id = wp_insert_post( $post_data, true );

		if ( is_wp_error( $post_id ) ) {
			throw new \RuntimeException(
				sprintf( 'Failed to create post: %s', $post_id->get_error_message() )
			);
		}

		// Set featured image.
		if ( $image_id ) {
			set_post_thumbnail( $post_id, $image_id );
		}

		return $post_id;
	}
}

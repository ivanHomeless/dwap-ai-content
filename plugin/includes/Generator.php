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
	        // Increase execution time for long-running AI processes.
	        if ( ! ini_get( 'safe_mode' ) ) {
	                set_time_limit( 300 );
	        }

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
			'max_tokens'  => 4000,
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

			// Update log with token usage and raw AI response (for debugging parse failures).
			Logger::update( $log_id, array(
				'tokens_used'  => $tokens_used,
				'text_model'   => $text_result['model'],
				'raw_response' => $text_result['raw'],
			) );

			// Step 2: Generate image.
			$image_id    = null;
			$image_error = null;
			try {
				$image_id = $this->generate_and_attach_image( $prompt, $title, $options, $log_id );
			} catch ( \Exception $e ) {
				// Image generation failure is non-fatal — article still gets created.
				$image_error = $e->getMessage();
			}

			// Step 3: Create WordPress post.
			$post_id = $this->create_post( $title, $body, $image_id, $options['publish_status'], $text_result['category_id'], $text_result['tags'] );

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
			// Collect full exception chain for debugging (cause → message).
			$chain = array();
			$ex    = $e;
			while ( $ex ) {
				$chain[] = get_class( $ex ) . ': ' . $ex->getMessage();
				$ex      = $ex->getPrevious();
			}
			Logger::update( $log_id, array(
				'status'        => 'failed',
				'error_message' => $e->getMessage(),
				'raw_response'  => implode( "\n\nCaused by:\n", $chain ),
				'completed_at'  => current_time( 'mysql' ),
			) );
			throw $e;
		}
	}

	/**
	 * Generate article text using the configured text provider.
	 *
	 * @return array{title: string, body: string, tokens_used: int, model: string, category_id: ?int, tags: array, raw: string}
	 */
	private function generate_text( object $prompt, array $variables, array $params, array $options ): array {
		$text_provider = Provider_Factory::create_text_provider( $options );

		// Add existing categories and tags to variables if enabled.
		if ( ! empty( $options['auto_taxonomies'] ) ) {
			$tax_context = $this->get_taxonomies_context();
			$variables   = wp_parse_args( $variables, $tax_context );
		} else {
			$variables['categories_list'] = '';
			$variables['tags_list']       = '';
		}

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

		// Parse title, body, and taxonomies from response.
		$parsed = $this->parse_article( $result['content'] );

		return array(
			'title'       => $parsed['title'],
			'body'        => $parsed['body'],
			'tokens_used' => $result['tokens_used'],
			'model'       => $result['model'],
			'category_id' => $parsed['category_id'],
			'tags'        => $parsed['tags'],
			'raw'         => $result['content'],
		);
	}

	/**
	 * Get context of existing categories and tags.
	 */
	private function get_taxonomies_context(): array {
		$categories = get_categories( array( 'hide_empty' => false ) );
		$tags       = get_tags( array( 'hide_empty' => false ) );

		return array(
			'categories_list' => implode( ', ', wp_list_pluck( $categories, 'name' ) ),
			'tags_list'       => implode( ', ', wp_list_pluck( $tags, 'name' ) ),
		);
	}

	/**
	 * Generate image prompt, call image provider, download and attach to media library.
	 *
	 * @return int|null Attachment ID or null on failure.
	 */
	private function generate_and_attach_image( object $prompt, string $title, array $options, int $log_id = 0 ): ?int {
		$image_provider = Provider_Factory::create_image_provider( $options );

		// Generate image prompt using text AI.
		$image_prompt = $this->generate_image_prompt( $prompt, $title, $options );

		// Save image prompt to log for debugging.
		if ( $log_id > 0 ) {
			Logger::update( $log_id, array( 'image_prompt' => $image_prompt ) );
		}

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
				array( 'max_tokens' => 500, 'temperature' => 0.8 )
			);
			$image_prompt = trim( $result['content'] );
		} catch ( \Exception $e ) {
			// Fallback to title on error. Log for debugging.
			error_log( '[DWAP] Image prompt generation failed: ' . $e->getMessage() );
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
	 * Parse AI response into title, body, and taxonomies.
	 *
	 * @return array{title: string, body: string, category_id: ?int, tags: array}
	 */
	private function parse_article( string $content ): array {
	        $title       = '';
	        $body        = $content;
	        $category_id = null;
	        $tags        = array();

	        // 1. Extract markers using multi-line matching.
	        // Title
	        if ( preg_match( '/^\s*TITLE:\s*(.+)$/mi', $content, $matches ) ) {
	                $title = trim( $matches[1] );
	        }

	        // Category
	        if ( preg_match( '/^\s*CATEGORY:\s*(.+)$/mi', $content, $matches ) ) {
	                $cat_name = trim( $matches[1] );
	                $term     = get_term_by( 'name', $cat_name, 'category' );
	                if ( $term ) {
	                        $category_id = $term->term_id;
	                }
	        }

	        // Tags — optionally auto-create missing ones when `tags_auto_create` is enabled.
	        $auto_create_tags = false;
	        $options_snapshot = get_option( 'dwap_options', array() );
	        if ( is_array( $options_snapshot ) && ! empty( $options_snapshot['tags_auto_create'] ) ) {
	                $auto_create_tags = true;
	        }

	        if ( preg_match( '/^\s*TAGS:\s*(.+)$/mi', $content, $matches ) ) {
	                $tags_string = trim( $matches[1] );
	                $tags_raw    = explode( ',', $tags_string );
	                foreach ( $tags_raw as $tag ) {
	                        $tag = trim( $tag );
	                        if ( '' === $tag ) {
	                                continue;
	                        }
	                        $term = get_term_by( 'name', $tag, 'post_tag' );
	                        if ( $term ) {
	                                $tags[] = $term->name;
	                        } elseif ( $auto_create_tags ) {
	                                $new = wp_insert_term( $tag, 'post_tag' );
	                                if ( ! is_wp_error( $new ) ) {
	                                        $tags[] = $tag;
	                                }
	                        }
	                }
	        }

	        // 2. Extract Body content.
	        // Priority 1: Everything after a "BODY:" marker.
	        if ( preg_match( '/BODY:\s*(.*)/si', $content, $matches ) ) {
	                $body = trim( $matches[1] );
	        } elseif ( ! empty( $title ) ) {
	                // Fallback: Use everything if TITLE was found but no BODY marker.
	                $body = $content;
	        }

	        // 3. Clean up the body from ANY leftover markers at the start of any line.
	        $body = preg_replace( '/^\s*(TITLE|CATEGORY|TAGS|BODY):\s*.*$/mi', '', $body );
	        $body = trim( $body );

	        // Clean up title (remove bold/quotes).
	        $title = preg_replace( '/\*{1,2}([^*]+)\*{1,2}/', '$1', $title );
	        $title = preg_replace( '/^[#"\']+\s*/', '', $title );
	        $title = preg_replace( '/["\']$/', '', $title );
	        $title = trim( $title );

	        // Strip markdown code fences (```html, ```, ~~~) that some models wrap around output.
	        $body = preg_replace( '/^[`~]{3,}[a-z]*\s*\n?/i', '', $body );
	        $body = preg_replace( '/\n?[`~]{3,}\s*$/', '', $body );
	        $body = trim( $body );

	        // Strip duplicated title at body start (some models repeat it as first line or <h1>/<h2>).
	        if ( ! empty( $title ) ) {
	                $title_pattern = preg_quote( $title, '/' );
	                $body = preg_replace( '/^\s*<h[12][^>]*>\s*' . $title_pattern . '\s*<\/h[12]>\s*/i', '', $body );
	                $body = preg_replace( '/^\s*' . $title_pattern . '\s*\n/i', '', $body );
	                $body = trim( $body );
	        }

	        // Strip forbidden opening sections ("Введение", "Обзор", etc.) if model ignored the rule.
	        $body = preg_replace(
	                '/^\s*<h[23][^>]*>\s*(Введение|Introduction|Обзор|Предисловие)\s*<\/h[23]>\s*/iu',
	                '',
	                $body
	        );
	        $body = trim( $body );

	        // Convert markdown headings to HTML (# → h2 because <h1> is the WP page title).
	        $body = preg_replace( '/^###\s+(.+?)\s*$/m', '<h3>$1</h3>', $body );
	        $body = preg_replace( '/^##\s+(.+?)\s*$/m',  '<h2>$1</h2>', $body );
	        $body = preg_replace( '/^#\s+(.+?)\s*$/m',   '<h2>$1</h2>', $body );

	        // Convert markdown to HTML and strip CJK.
	        $body = preg_replace( '/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $body );
	        $body = preg_replace( '/\*([^*]+)\*/', '<em>$1</em>', $body );
	        $body = preg_replace( '/[\x{3000}-\x{303f}\x{3040}-\x{309f}\x{30a0}-\x{30ff}\x{4e00}-\x{9fff}]+/u', '', $body );

	        return array(
	                'title'       => $title,
	                'body'        => $body,
	                'category_id' => $category_id,
	                'tags'        => $tags,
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

		// Download to temp file — retry up to 3 times (CDN can be slow).
		$tmp        = null;
		$last_error = '';
		for ( $attempt = 1; $attempt <= 3; $attempt++ ) {
			$tmp = download_url( $url, 300 );
			if ( ! is_wp_error( $tmp ) ) {
				break;
			}
			$last_error = $tmp->get_error_message();
			if ( $attempt < 3 ) {
				sleep( 3 );
			}
		}

		if ( is_wp_error( $tmp ) ) {
			throw new \RuntimeException(
				sprintf( 'Failed to download image: %s', $last_error )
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
	 * Create a WordPress post with the generated content and taxonomies.
	 *
	 * @return int Post ID.
	 */
	private function create_post( string $title, string $body, ?int $image_id, string $status = 'draft', ?int $category_id = null, array $tags = array() ): int {
		$post_data = array(
			'post_title'   => wp_strip_all_tags( $title ),
			'post_content' => wp_kses_post( $body ),
			'post_status'  => $status,
			'post_author'  => get_current_user_id() ?: 1,
			'post_type'    => 'post',
			'post_category' => $category_id ? array( $category_id ) : array(),
			'tags_input'   => $tags,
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

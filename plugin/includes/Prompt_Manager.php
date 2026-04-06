<?php

namespace DWAP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CRUD operations for prompt templates stored in dwap_prompts table.
 */
class Prompt_Manager {

	/**
	 * Get all prompts.
	 *
	 * @return array<object>
	 */
	public static function get_all(): array {
		global $wpdb;
		return $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}dwap_prompts ORDER BY is_default DESC, name ASC" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Get a single prompt by ID.
	 */
	public static function get( int $id ): ?object {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM {$wpdb->prefix}dwap_prompts WHERE id = %d",
			$id
		) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Get the default prompt.
	 */
	public static function get_default(): ?object {
		global $wpdb;
		return $wpdb->get_row( "SELECT * FROM {$wpdb->prefix}dwap_prompts WHERE is_default = 1 LIMIT 1" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Insert a new prompt.
	 */
	public static function insert( array $data ): int|false {
		global $wpdb;

		$result = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prefix . 'dwap_prompts',
			array(
				'name'                    => sanitize_text_field( $data['name'] ?? '' ),
				'system_prompt'           => sanitize_textarea_field( $data['system_prompt'] ?? '' ),
				'article_prompt_template' => sanitize_textarea_field( $data['article_prompt_template'] ?? '' ),
				'image_prompt_template'   => sanitize_textarea_field( $data['image_prompt_template'] ?? '' ),
				'image_prompt_simplify'   => (int) ( $data['image_prompt_simplify'] ?? 1 ),
				'settings'                => wp_json_encode( $data['settings'] ?? array() ),
				'is_default'              => (int) ( $data['is_default'] ?? 0 ),
			),
			array( '%s', '%s', '%s', '%s', '%d', '%s', '%d' )
		);

		return $result ? $wpdb->insert_id : false;
	}

	/**
	 * Update an existing prompt.
	 */
	public static function update( int $id, array $data ): bool {
		global $wpdb;

		$update = array();
		$format = array();

		if ( isset( $data['name'] ) ) {
			$update['name'] = sanitize_text_field( $data['name'] );
			$format[]       = '%s';
		}
		if ( isset( $data['system_prompt'] ) ) {
			$update['system_prompt'] = sanitize_textarea_field( $data['system_prompt'] );
			$format[]                = '%s';
		}
		if ( isset( $data['article_prompt_template'] ) ) {
			$update['article_prompt_template'] = sanitize_textarea_field( $data['article_prompt_template'] );
			$format[]                          = '%s';
		}
		if ( isset( $data['image_prompt_template'] ) ) {
			$update['image_prompt_template'] = sanitize_textarea_field( $data['image_prompt_template'] );
			$format[]                        = '%s';
		}
		if ( isset( $data['image_prompt_simplify'] ) ) {
			$update['image_prompt_simplify'] = (int) $data['image_prompt_simplify'];
			$format[]                        = '%d';
		}
		if ( isset( $data['settings'] ) ) {
			$update['settings'] = wp_json_encode( $data['settings'] );
			$format[]           = '%s';
		}
		if ( isset( $data['is_default'] ) ) {
			$update['is_default'] = (int) $data['is_default'];
			$format[]             = '%d';
		}

		if ( empty( $update ) ) {
			return false;
		}

		return (bool) $wpdb->update( $wpdb->prefix . 'dwap_prompts', $update, array( 'id' => $id ), $format, array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Delete a prompt.
	 */
	public static function delete( int $id ): bool {
		global $wpdb;
		return (bool) $wpdb->delete( $wpdb->prefix . 'dwap_prompts', array( 'id' => $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Replace variables in a template string.
	 */
	public static function render_template( string $template, array $variables ): string {
		foreach ( $variables as $key => $value ) {
			$template = str_replace( '{' . $key . '}', $value, $template );
		}
		return $template;
	}
}

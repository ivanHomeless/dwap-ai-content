<?php

namespace DWAP;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Logs generation events to dwap_generation_log table.
 */
class Logger {

	/**
	 * Create a new log entry and return its ID.
	 */
	public static function create( array $data ): int|false {
		global $wpdb;

		$result = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prefix . 'dwap_generation_log',
			array(
				'prompt_id'      => absint( $data['prompt_id'] ?? 0 ) ?: null,
				'status'         => sanitize_text_field( $data['status'] ?? 'pending' ),
				'text_provider'  => sanitize_text_field( $data['text_provider'] ?? '' ),
				'text_model'     => sanitize_text_field( $data['text_model'] ?? '' ),
				'image_provider' => sanitize_text_field( $data['image_provider'] ?? '' ),
				'image_model'    => sanitize_text_field( $data['image_model'] ?? '' ),
			),
			array( '%d', '%s', '%s', '%s', '%s', '%s' )
		);

		return $result ? $wpdb->insert_id : false;
	}

	/**
	 * Update a log entry.
	 */
	public static function update( int $id, array $data ): bool {
		global $wpdb;

		$update = array();
		$format = array();

		foreach ( array( 'status', 'text_provider', 'text_model', 'image_provider', 'image_model' ) as $field ) {
			if ( isset( $data[ $field ] ) ) {
				$update[ $field ] = sanitize_text_field( $data[ $field ] );
				$format[]         = '%s';
			}
		}

		foreach ( array( 'error_message', 'image_prompt' ) as $field ) {
			if ( isset( $data[ $field ] ) ) {
				$update[ $field ] = sanitize_textarea_field( $data[ $field ] );
				$format[]         = '%s';
			}
		}

		// raw_response stores verbatim AI output — no sanitization to preserve backticks/HTML/fences for debugging.
		if ( isset( $data['raw_response'] ) ) {
			$update['raw_response'] = (string) $data['raw_response'];
			$format[]               = '%s';
		}

		if ( isset( $data['post_id'] ) ) {
			$update['post_id'] = absint( $data['post_id'] );
			$format[]          = '%d';
		}
		if ( isset( $data['tokens_used'] ) ) {
			$update['tokens_used'] = absint( $data['tokens_used'] );
			$format[]              = '%d';
		}
		if ( isset( $data['completed_at'] ) ) {
			$update['completed_at'] = $data['completed_at'];
			$format[]               = '%s';
		}

		if ( empty( $update ) ) {
			return false;
		}

		return (bool) $wpdb->update(
			$wpdb->prefix . 'dwap_generation_log',
			$update,
			array( 'id' => $id ),
			$format,
			array( '%d' )
		); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Get recent log entries.
	 */
	public static function get_recent( int $limit = 20, int $offset = 0 ): array {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare(
			"SELECT * FROM {$wpdb->prefix}dwap_generation_log ORDER BY created_at DESC LIMIT %d OFFSET %d",
			$limit,
			$offset
		) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Get total log count.
	 */
	public static function count(): int {
		global $wpdb;
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}dwap_generation_log" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
}

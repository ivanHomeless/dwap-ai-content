<?php

namespace DWAP\Providers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Retry logic with exponential backoff and API error classification.
 */
class Retry_Handler {

	private const MAX_RETRIES    = 3;
	private const BASE_DELAY_SEC = 2;
	private const MAX_DELAY_SEC  = 30;

	/**
	 * HTTP status codes that are retryable.
	 */
	private const RETRYABLE_CODES = array(
		429, // Rate limit
		500, // Internal server error
		502, // Bad gateway
		503, // Service unavailable
		504, // Gateway timeout
	);

	/**
	 * HTTP status codes that indicate billing/auth issues (non-retryable).
	 */
	private const FATAL_CODES = array(
		401, // Unauthorized (bad API key)
		402, // Payment required (no balance)
		403, // Forbidden
	);

	/**
	 * Execute a callable with retry logic.
	 *
	 * @param callable $fn           Function to execute. Must throw on failure.
	 * @param string   $provider_name For error messages.
	 * @param int      $max_retries  Override max retries.
	 * @return mixed Return value of $fn.
	 * @throws \RuntimeException On permanent failure.
	 */
	public static function execute( callable $fn, string $provider_name = '', int $max_retries = self::MAX_RETRIES ): mixed {
		$last_exception = null;

		for ( $attempt = 0; $attempt <= $max_retries; $attempt++ ) {
			try {
				return $fn();
			} catch ( \Exception $e ) {
				$last_exception = $e;
				$error_info     = self::classify_error( $e );

				// Fatal errors — don't retry.
				if ( $error_info['fatal'] ) {
					throw new \RuntimeException(
						sprintf( '[%s] %s', $provider_name, $error_info['message'] ),
						$error_info['code'],
						$e
					);
				}

				// Some error types override the global max_retries.
				$effective_max = $error_info['max_retries'] ?? $max_retries;

				// Last attempt — throw.
				if ( $attempt >= $effective_max ) {
					break;
				}

				// Calculate delay with exponential backoff + jitter.
				$delay = self::calculate_delay( $attempt, $error_info['retry_after'] );
				sleep( $delay );
			}
		}

		throw new \RuntimeException(
			sprintf(
				'[%s] Failed after %d retries. Last error: %s',
				$provider_name,
				$max_retries + 1,
				$last_exception?->getMessage() ?? 'Unknown error'
			),
			0,
			$last_exception
		);
	}

	/**
	 * Classify an exception to determine if it's retryable.
	 *
	 * @return array{fatal: bool, retryable: bool, code: int, message: string, retry_after: int}
	 */
	private static function classify_error( \Exception $e ): array {
		$message = $e->getMessage();
		$code    = $e->getCode();

		// Check for HTTP status codes in the message.
		$http_code = self::extract_http_code( $message );
		if ( $http_code ) {
			$code = $http_code;
		}

		// Fatal: auth/billing errors.
		if ( in_array( $code, self::FATAL_CODES, true ) ) {
			$friendly = match ( $code ) {
				401 => __( 'Invalid API key. Please check your credentials.', 'dwap-ai-content' ),
				402 => __( 'Insufficient balance. Please top up your account.', 'dwap-ai-content' ),
				403 => __( 'Access denied. Your API key may lack required permissions.', 'dwap-ai-content' ),
			};
			return array(
				'fatal'       => true,
				'retryable'   => false,
				'code'        => $code,
				'message'     => $friendly,
				'retry_after' => 0,
			);
		}

		// Rate limit: retryable once. Daily-quota rate limits don't resolve in 30s,
		// so retrying 4 times just burns more of the quota for nothing.
		if ( 429 === $code ) {
			$retry_after = self::extract_retry_after( $message );
			$lower       = strtolower( $message );
			// If the error mentions "daily" or "free-models-per-day", it's a hard quota — don't retry.
			if ( str_contains( $lower, 'daily' ) || str_contains( $lower, 'per-day' ) || str_contains( $lower, 'per day' ) ) {
				return array(
					'fatal'       => true,
					'retryable'   => false,
					'code'        => 429,
					'message'     => __( 'Daily free quota exceeded. Wait for reset (midnight UTC) or add credits to your provider account.', 'dwap-ai-content' ),
					'retry_after' => 0,
				);
			}
			return array(
				'fatal'       => false,
				'retryable'   => true,
				'code'        => 429,
				'message'     => $message,
				'retry_after' => $retry_after ?: 5,
				'max_retries' => 1,
			);
		}

		// Server errors: retryable.
		if ( in_array( $code, self::RETRYABLE_CODES, true ) ) {
			return array(
				'fatal'       => false,
				'retryable'   => true,
				'code'        => $code,
				'message'     => $message,
				'retry_after' => 0,
			);
		}

		// String-based detection for OpenAI PHP client exceptions (no HTTP code).
		$lower = strtolower( $message );
		if ( str_contains( $lower, 'rate limit' ) || str_contains( $lower, 'too many requests' ) ) {
			// Hard daily quota — retry won't help.
			if ( str_contains( $lower, 'daily' ) || str_contains( $lower, 'per-day' ) || str_contains( $lower, 'per day' ) ) {
				return array(
					'fatal'       => true,
					'retryable'   => false,
					'code'        => 429,
					'message'     => __( 'Daily free quota exceeded. Wait for reset (midnight UTC) or add credits to your provider account.', 'dwap-ai-content' ),
					'retry_after' => 0,
				);
			}
			return array(
				'fatal'       => false,
				'retryable'   => true,
				'code'        => 429,
				'message'     => $message,
				'retry_after' => self::extract_retry_after( $message ) ?: 5,
				'max_retries' => 1,
			);
		}
		if ( str_contains( $lower, 'insufficient' ) || str_contains( $lower, 'billing' ) || str_contains( $lower, 'quota' ) ) {
			return array(
				'fatal'       => true,
				'retryable'   => false,
				'code'        => 402,
				'message'     => __( 'Insufficient balance or quota exceeded.', 'dwap-ai-content' ),
				'retry_after' => 0,
			);
		}
		// cURL network errors: transient (DNS, connection refused) — retry a couple times with longer delay.
		if ( str_contains( $lower, 'curl error 6' ) || str_contains( $lower, 'curl error 7' ) || str_contains( $lower, 'could not resolve' ) || str_contains( $lower, 'could not connect' ) ) {
			return array(
				'fatal'       => false,
				'retryable'   => true,
				'code'        => 0,
				'message'     => $message,
				'retry_after' => 10,
				'max_retries' => 2,
			);
		}
		if ( str_contains( $lower, 'timeout' ) || str_contains( $lower, 'timed out' ) ) {
			return array(
				'fatal'       => false,
				'retryable'   => true,
				'code'        => 504,
				'message'     => $message,
				'retry_after' => 0,
				'max_retries' => 1, // Timeout once is likely overloaded server — no point in 3 retries.
			);
		}
		// OpenRouter upstream provider failure — wait longer so the provider can recover.
		if ( str_contains( $lower, 'provider returned error' ) || str_contains( $lower, 'upstream provider' ) || str_contains( $lower, 'provider error' ) ) {
			return array(
				'fatal'       => false,
				'retryable'   => true,
				'code'        => 500,
				'message'     => $message,
				'retry_after' => 15,
			);
		}

		// Unknown errors: retryable by default (could be transient).
		return array(
			'fatal'       => false,
			'retryable'   => true,
			'code'        => $code,
			'message'     => $message,
			'retry_after' => 0,
		);
	}

	/**
	 * Calculate delay with exponential backoff + jitter.
	 */
	private static function calculate_delay( int $attempt, int $retry_after = 0 ): int {
		if ( $retry_after > 0 ) {
			return min( $retry_after, self::MAX_DELAY_SEC );
		}

		// Exponential: 2, 4, 8, ... capped at MAX_DELAY_SEC.
		$delay = (int) ( self::BASE_DELAY_SEC * pow( 2, $attempt ) );
		$delay = min( $delay, self::MAX_DELAY_SEC );

		// Add jitter (0-25% of delay).
		$jitter = (int) ( $delay * 0.25 * ( mt_rand() / mt_getrandmax() ) );

		return $delay + $jitter;
	}

	/**
	 * Try to extract an HTTP status code from an error message.
	 */
	private static function extract_http_code( string $message ): int {
		if ( preg_match( '/\bHTTP\s+(\d{3})\b/i', $message, $m ) ) {
			return (int) $m[1];
		}
		if ( preg_match( '/\bstatus\s+(?:code\s+)?(\d{3})\b/i', $message, $m ) ) {
			return (int) $m[1];
		}
		return 0;
	}

	/**
	 * Try to extract Retry-After value from error message (seconds).
	 */
	private static function extract_retry_after( string $message ): int {
		if ( preg_match( '/retry.?after[:\s]+(\d+)/i', $message, $m ) ) {
			return (int) $m[1];
		}
		if ( preg_match( '/try again in (\d+)\s*s/i', $message, $m ) ) {
			return (int) $m[1];
		}
		return 0;
	}
}

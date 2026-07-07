<?php
/**
 * Settings REST controller.
 *
 * GET  /settings — returns all settings with API keys masked.
 * POST /settings — saves settings; validates and sanitises all inputs.
 *
 * CRITICAL SECURITY: API keys are NEVER returned in GET responses.
 * Only masked versions are sent to the frontend.
 *
 * @package SpeedLens\API\Controllers
 */

declare(strict_types=1);

namespace SpeedLens\API\Controllers;

use WP_REST_Request;
use WP_REST_Response;
use SpeedLens\Core\Settings;

class SettingsController {

	/** Settings keys that MUST NOT be included in GET responses. */
	private const SENSITIVE_KEYS = [
		'ai_openai_api_key',
		'ai_claude_api_key',
		'ai_gemini_api_key',
		'ai_openrouter_api_key',
		'ai_custom_api_key',
	];

	public function __construct( private readonly Settings $settings ) {}

	/**
	 * GET /settings
	 * Returns all settings with sensitive fields stripped and replaced with masks.
	 */
	public function show( WP_REST_Request $request ): WP_REST_Response {
		$all = $this->settings->all();

		// Strip sensitive keys from response.
		foreach ( self::SENSITIVE_KEYS as $key ) {
			unset( $all[ $key ] );
		}

		// Add masked key fields so the UI can show ••••••1234.
		foreach ( [ 'openai', 'claude', 'gemini', 'openrouter', 'custom' ] as $provider ) {
			$all[ "ai_{$provider}_key_masked" ] = $this->settings->getMaskedKey( $provider );
		}

		return new WP_REST_Response( $all, 200 );
	}

	/**
	 * POST /settings
	 * Validates and persists settings. Handles partial updates.
	 */
	public function update( WP_REST_Request $request ): WP_REST_Response {
		$body = $request->get_json_params();
		if ( ! is_array( $body ) ) {
			return new WP_REST_Response( [ 'message' => __( 'Invalid request body.', 'speedlens' ) ], 400 );
		}

		// Allowed keys whitelist — prevents arbitrary option injection.
		$allowed = $this->getAllowedKeys();
		$clean   = [];

		foreach ( $body as $key => $value ) {
			$key = sanitize_key( (string) $key );
			if ( ! in_array( $key, $allowed, true ) ) {
				continue;
			}
			$clean[ $key ] = $value;
		}

		if ( empty( $clean ) ) {
			return new WP_REST_Response( [ 'message' => __( 'No valid settings provided.', 'speedlens' ) ], 400 );
		}

		// Special handling: if an API key field arrives as empty string, skip it
		// (don't overwrite existing key with blank).
		foreach ( self::SENSITIVE_KEYS as $key ) {
			if ( isset( $clean[ $key ] ) && empty( trim( (string) $clean[ $key ] ) ) ) {
				unset( $clean[ $key ] );
			}
		}

		$saved = $this->settings->set( $clean );

		return new WP_REST_Response(
			[
				'saved'   => $saved,
				'message' => $saved
					? __( 'Settings saved.', 'speedlens' )
					: __( 'No changes detected.', 'speedlens' ),
			],
			200
		);
	}

	/** @return array<string> */
	private function getAllowedKeys(): array {
		return [
			// AI settings.
			'ai_enabled',
			'ai_provider',
			'ai_model',
			'ai_temperature',
			'ai_max_tokens',
			'ai_timeout_seconds',
			'ai_cache_duration_hours',
			'ai_daily_request_limit',
			'ai_monthly_request_limit',
			// API keys (write-only from frontend).
			'ai_openai_api_key',
			'ai_claude_api_key',
			'ai_gemini_api_key',
			'ai_openrouter_api_key',
			'ai_custom_api_key',
			// General settings.
			'sampling_rate',
			'rum_sample_rate',
			'slow_query_threshold_ms',
			'telemetry_retention_days',
			'enable_dark_mode',
		];
	}
}

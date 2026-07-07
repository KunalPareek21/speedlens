<?php
/**
 * AI REST controller.
 *
 * Handles:
 *  POST /ai/explain         — generate an AI or system explanation
 *  GET  /ai/providers       — list configured providers (no API keys in response)
 *  POST /ai/test-connection — validate an API key
 *  GET  /ai/usage           — usage statistics
 *
 * SECURITY: API keys are NEVER included in any response from these endpoints.
 *
 * @package SpeedLens\API\Controllers
 */

declare(strict_types=1);

namespace SpeedLens\API\Controllers;

use WP_REST_Request;
use WP_REST_Response;
use SpeedLens\AI\Services\AIService;
use SpeedLens\Core\Settings;

class AIController {

	public function __construct(
		private readonly AIService $aiService,
		private readonly Settings  $settings,
	) {}

	/**
	 * POST /ai/explain
	 *
	 * Accepts a performance data payload and returns a dual explanation:
	 * system analysis + optional AI insights.
	 */
	public function explain( WP_REST_Request $request ): WP_REST_Response {
		$performance_data = $request->get_json_params();
		if ( ! is_array( $performance_data ) ) {
			$performance_data = [];
		}

		$type     = sanitize_text_field( $request->get_param( 'type' ) ?? 'overview' );
		$response = $this->aiService->explain( $performance_data, $type );

		return new WP_REST_Response( $response->toArray(), 200 );
	}

	/**
	 * GET /ai/providers
	 *
	 * Return provider metadata — configuration status, supported models.
	 * NEVER returns API keys.
	 */
	public function providers( WP_REST_Request $request ): WP_REST_Response {
		$providers = [];

		foreach ( $this->aiService->getProviders() as $slug => $provider ) {
			$providers[] = [
				'slug'             => $slug,
				'name'             => $provider->getName(),
				'is_configured'    => $provider->isConfigured(),
				'supported_models' => $provider->getSupportedModels(),
				'masked_key'       => $this->settings->getMaskedKey( $slug ),
			];
		}

		return new WP_REST_Response(
			[
				'providers'       => $providers,
				'active_provider' => $this->settings->get( 'ai_provider' ),
				'ai_enabled'      => $this->settings->get( 'ai_enabled', false ),
			],
			200
		);
	}

	/**
	 * POST /ai/test-connection
	 *
	 * Test a provider connection. Does NOT expose the key in the response.
	 */
	public function testConnection( WP_REST_Request $request ): WP_REST_Response {
		$slug   = sanitize_text_field( (string) $request->get_param( 'provider' ) );
		$result = $this->aiService->testProviderConnection( $slug );
		return new WP_REST_Response( $result, 200 );
	}

	/**
	 * GET /ai/usage
	 *
	 * Return aggregated usage statistics for the AI settings dashboard.
	 */
	public function usage( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$table = $wpdb->prefix . 'speedlens_ai_usage';
		$days  = (int) ( $request->get_param( 'days' ) ?? 30 );
		$days  = min( max( $days, 1 ), 365 );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$summary = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT
					COUNT(*)                      AS total_requests,
					SUM(total_tokens)             AS total_tokens,
					AVG(response_ms)              AS avg_response_ms,
					SUM(cache_hit)                AS cache_hits,
					SUM(CASE WHEN success=0 THEN 1 ELSE 0 END) AS failed_requests
				FROM {$table}
				WHERE created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)",
				$days
			),
			ARRAY_A
		);

		$daily = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT
					DATE(created_at) AS date,
					COUNT(*)         AS requests,
					SUM(total_tokens) AS tokens
				FROM {$table}
				WHERE created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)
				GROUP BY DATE(created_at)
				ORDER BY date ASC",
				$days
			),
			ARRAY_A
		);
		// phpcs:enable

		return new WP_REST_Response(
			[
				'summary' => $summary ?? [],
				'daily'   => $daily ?? [],
			],
			200
		);
	}
}

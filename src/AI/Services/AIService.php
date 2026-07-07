<?php
/**
 * AI Service — the application-level façade for all AI operations.
 *
 * Responsibilities:
 *  - Resolve the correct provider based on settings.
 *  - Enforce daily / monthly usage limits.
 *  - Cache responses to avoid redundant API calls.
 *  - Log usage to the ai_usage table.
 *  - Catch all provider exceptions and fall back gracefully to the
 *    system explanation engine — the dashboard never breaks.
 *
 * @package SpeedLens\AI\Services
 */

declare(strict_types=1);

namespace SpeedLens\AI\Services;

use SpeedLens\AI\Contracts\AIProviderInterface;
use SpeedLens\AI\DTOs\AIRequest;
use SpeedLens\AI\DTOs\AIResponse;
use SpeedLens\AI\Exceptions\AIProviderException;
use SpeedLens\AI\Exceptions\RateLimitException;
use SpeedLens\AI\Cache\AIResponseCache;
use SpeedLens\Core\Settings;
use SpeedLens\Performance\Engine\NativeExplanationEngine;

class AIService {

	/** @var array<string, AIProviderInterface> */
	private array $providers = [];

	public function __construct(
		private readonly Settings              $settings,
		private readonly AIResponseCache       $cache,
		private readonly NativeExplanationEngine $nativeEngine,
	) {}

	/**
	 * Register a provider with the service.
	 */
	public function registerProvider( AIProviderInterface $provider ): void {
		$this->providers[ $provider->getSlug() ] = $provider;
	}

	/**
	 * Get all registered providers.
	 *
	 * @return array<string, AIProviderInterface>
	 */
	public function getProviders(): array {
		return $this->providers;
	}

	/**
	 * Get the currently active provider (from settings).
	 */
	public function getActiveProvider(): ?AIProviderInterface {
		$slug = (string) $this->settings->get( 'ai_provider', 'openai' );
		return $this->providers[ $slug ] ?? null;
	}

	/**
	 * Check whether AI is enabled and a configured provider exists.
	 */
	public function isEnabled(): bool {
		if ( ! $this->settings->get( 'ai_enabled', false ) ) {
			return false;
		}
		$provider = $this->getActiveProvider();
		return $provider !== null && $provider->isConfigured();
	}

	/**
	 * Generate an AI-powered performance explanation.
	 *
	 * Always returns an AIResponse.
	 * On any failure, returns a fallback response backed by the native engine.
	 *
	 * @param array<string, mixed> $performanceData Telemetry data to analyse.
	 * @param string               $promptType      'overview'|'plugin'|'assets'|'database'.
	 */
	public function explain( array $performanceData, string $promptType = 'overview' ): AIResponse {
		// Gate: AI disabled or not configured.
		if ( ! $this->isEnabled() ) {
			return $this->nativeFallback( $performanceData );
		}

		// Rate limit check.
		if ( ! $this->withinUsageLimits() ) {
			return AIResponse::failure(
				__( 'Daily AI request limit reached. Showing system analysis.', 'speedlens' ),
				'system'
			);
		}

		$request  = $this->buildRequest( $performanceData, $promptType );
		$cacheKey = $this->buildCacheKey( $request );

		// Cache hit.
		$cached = $this->cache->get( $cacheKey );
		if ( $cached instanceof AIResponse ) {
			return new AIResponse(
				content:          $cached->content,
				success:          $cached->success,
				provider:         $cached->provider,
				model:            $cached->model,
				promptTokens:     $cached->promptTokens,
				completionTokens: $cached->completionTokens,
				totalTokens:      $cached->totalTokens,
				responseMs:       $cached->responseMs,
				fromCache:        true,
			);
		}

		$provider = $this->getActiveProvider();
		if ( ! $provider ) {
			return $this->nativeFallback( $performanceData );
		}

		try {
			$response = $provider->complete( $request );
			$this->logUsage( $response );
			$this->cache->set( $cacheKey, $response );
			return $response;
		} catch ( RateLimitException $e ) {
			$this->logError( $e->getMessage() );
			return $this->nativeFallback( $performanceData );
		} catch ( AIProviderException $e ) {
			$this->logError( $e->getMessage() );
			return $this->nativeFallback( $performanceData );
		} catch ( \Throwable $e ) {
			$this->logError( 'Unexpected error: ' . $e->getMessage() );
			return $this->nativeFallback( $performanceData );
		}
	}

	/**
	 * Test connection to a provider without affecting usage limits.
	 */
	public function testProviderConnection( string $slug ): array {
		$provider = $this->providers[ $slug ] ?? null;
		if ( ! $provider ) {
			return [ 'success' => false, 'message' => __( 'Unknown provider.', 'speedlens' ) ];
		}
		if ( ! $provider->isConfigured() ) {
			return [ 'success' => false, 'message' => __( 'API key not configured.', 'speedlens' ) ];
		}

		$connected = $provider->testConnection();
		return [
			'success' => $connected,
			'message' => $connected
				? __( 'Connection successful.', 'speedlens' )
				: __( 'Connection failed. Please check your API key.', 'speedlens' ),
		];
	}

	// ─── Private helpers ────────────────────────────────────────────────────

	private function buildRequest( array $data, string $type ): AIRequest {
		$prompts = [
			'overview' => __( 'Analyse this WordPress performance data and explain the top 3 bottlenecks in plain English. For each bottleneck, name the exact cause and suggest a concrete fix.', 'speedlens' ),
			'plugin'   => __( 'Based on this plugin profiling data, identify which plugins cause the most overhead and explain why. Suggest which plugins could be replaced, optimised, or removed.', 'speedlens' ),
			'assets'   => __( 'Review these frontend asset metrics and explain which scripts and styles are causing the biggest load time impact. Focus on render-blocking resources and duplicate libraries.', 'speedlens' ),
			'database' => __( 'Analyse these database performance metrics. Identify the most expensive queries, explain what is causing them, and suggest optimisations.', 'speedlens' ),
		];

		return new AIRequest(
			prompt:      $prompts[ $type ] ?? $prompts['overview'],
			context:     $data,
			temperature: (float) $this->settings->get( 'ai_temperature', 0.3 ),
			maxTokens:   (int) $this->settings->get( 'ai_max_tokens', 1024 ),
		);
	}

	private function nativeFallback( array $data ): AIResponse {
		$explanation = $this->nativeEngine->explain( $data );
		return new AIResponse(
			content:  $explanation,
			success:  true,
			provider: 'native',
			model:    'rule-based',
		);
	}

	private function buildCacheKey( AIRequest $request ): string {
		return 'speedlens_ai_' . md5( $request->buildFullPrompt() );
	}

	private function withinUsageLimits(): bool {
		$daily_limit = (int) $this->settings->get( 'ai_daily_request_limit', 100 );
		$today_count = (int) get_transient( 'speedlens_ai_daily_count_' . gmdate( 'Y-m-d' ) );
		return $today_count < $daily_limit;
	}

	private function logUsage( AIResponse $response ): void {
		global $wpdb;

		// Increment daily counter transient.
		$key   = 'speedlens_ai_daily_count_' . gmdate( 'Y-m-d' );
		$count = (int) get_transient( $key );
		set_transient( $key, $count + 1, DAY_IN_SECONDS );

		// Persist usage row.
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpdb->prefix . 'speedlens_ai_usage',
			[
				'provider'          => $response->provider,
				'model'             => $response->model,
				'prompt_tokens'     => $response->promptTokens,
				'completion_tokens' => $response->completionTokens,
				'total_tokens'      => $response->totalTokens,
				'response_ms'       => $response->responseMs,
				'cache_hit'         => $response->fromCache ? 1 : 0,
				'success'           => 1,
				'created_at'        => current_time( 'mysql', true ),
			],
			[ '%s', '%s', '%d', '%d', '%d', '%d', '%d', '%d', '%s' ]
		);
	}

	private function logError( string $message ): void {
		global $wpdb;

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpdb->prefix . 'speedlens_ai_usage',
			[
				'provider'      => (string) $this->settings->get( 'ai_provider', '' ),
				'model'         => '',
				'success'       => 0,
				// Sanitize: never log API keys or full stack traces.
				'error_message' => substr( sanitize_text_field( $message ), 0, 512 ),
				'created_at'    => current_time( 'mysql', true ),
			],
			[ '%s', '%s', '%d', '%s', '%s' ]
		);
	}
}

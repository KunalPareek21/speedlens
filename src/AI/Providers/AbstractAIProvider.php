<?php
/**
 * Base class for all AI provider adapters.
 *
 * Provides shared logic for:
 *  - API key retrieval (via Settings — never hardcoded)
 *  - HTTP request dispatch via wp_remote_post
 *  - Retry handling with exponential back-off
 *  - Rate limiting
 *  - Timeout enforcement
 *  - Response validation
 *  - Error normalisation
 *
 * @package SpeedLens\AI\Providers
 */

declare(strict_types=1);

namespace SpeedLens\AI\Providers;

use SpeedLens\AI\Contracts\AIProviderInterface;
use SpeedLens\AI\DTOs\AIRequest;
use SpeedLens\AI\DTOs\AIResponse;
use SpeedLens\AI\Exceptions\AIProviderException;
use SpeedLens\AI\Exceptions\RateLimitException;
use SpeedLens\Core\Settings;

abstract class AbstractAIProvider implements AIProviderInterface {

	protected const MAX_RETRIES      = 3;
	protected const RETRY_DELAY_BASE = 1.0; // seconds.

	public function __construct( protected readonly Settings $settings ) {}

	/**
	 * Retrieve the provider's API key from encrypted settings.
	 * Returns empty string if not set — never null or false.
	 */
	protected function getApiKey(): string {
		return (string) $this->settings->get( "ai_{$this->getSlug()}_api_key", '' );
	}

	/**
	 * Check whether an API key is present.
	 */
	public function isConfigured(): bool {
		return ! empty( $this->getApiKey() );
	}

	/**
	 * Execute a wp_remote_post request with retry + back-off.
	 *
	 * @param string               $url     Endpoint URL.
	 * @param array<string, mixed> $args    wp_remote_post args.
	 * @return array<string, mixed>         Parsed JSON body.
	 *
	 * @throws AIProviderException On unrecoverable failures after all retries.
	 * @throws RateLimitException  On 429 responses.
	 */
	protected function httpPost( string $url, array $args ): array {
		$attempt   = 0;
		$last_error = null;

		// Enforce timeout from settings.
		$timeout        = (int) $this->settings->get( 'ai_timeout_seconds', 30 );
		$args['timeout'] = $timeout;

		while ( $attempt < self::MAX_RETRIES ) {
			$start    = microtime( true );
			$response = wp_remote_post( $url, $args );
			$elapsed  = (int) ( ( microtime( true ) - $start ) * 1000 );

			if ( is_wp_error( $response ) ) {
				$last_error = new AIProviderException(
					sprintf( '[%s] HTTP error: %s', $this->getName(), $response->get_error_message() )
				);
				$attempt++;
				if ( $attempt < self::MAX_RETRIES ) {
					sleep( (int) ( self::RETRY_DELAY_BASE * $attempt ) );
				}
				continue;
			}

			$status_code = (int) wp_remote_retrieve_response_code( $response );
			$body        = wp_remote_retrieve_body( $response );

			// Rate limited — throw immediately, don't retry.
			if ( 429 === $status_code ) {
				throw new RateLimitException(
					sprintf( '[%s] Rate limit exceeded.', $this->getName() )
				);
			}

			if ( $status_code >= 500 ) {
				$last_error = new AIProviderException(
					sprintf( '[%s] Server error %d.', $this->getName(), $status_code )
				);
				$attempt++;
				if ( $attempt < self::MAX_RETRIES ) {
					sleep( (int) ( self::RETRY_DELAY_BASE * ( 2 ** $attempt ) ) );
				}
				continue;
			}

			if ( $status_code >= 400 ) {
				// Client errors are non-retriable.
				throw new AIProviderException(
					sprintf( '[%s] Client error %d: %s', $this->getName(), $status_code, wp_strip_all_tags( $body ) )
				);
			}

			// Decode JSON response.
			$decoded = json_decode( $body, true );
			if ( ! is_array( $decoded ) ) {
				throw new AIProviderException(
					sprintf( '[%s] Invalid JSON response.', $this->getName() )
				);
			}

			return $decoded;
		}

		throw $last_error ?? new AIProviderException(
			sprintf( '[%s] All %d attempts failed.', $this->getName(), self::MAX_RETRIES )
		);
	}

	/**
	 * Build the standard system message used across all providers.
	 */
	protected function buildSystemMessage( AIRequest $request ): string {
		if ( ! empty( $request->systemMessage ) ) {
			return $request->systemMessage;
		}

		return implode( "\n", [
			'You are SpeedLens, a WordPress performance analysis expert.',
			'Your role is to explain performance issues in clear, actionable language.',
			'Rules:',
			'- Base ALL observations on the performance data provided. Never invent metrics.',
			'- Use plain English. Avoid jargon unless you immediately explain it.',
			'- Be specific: name the plugin, script, or query causing the issue.',
			'- Prioritise fixes by impact, easiest first.',
			'- Keep your response concise and structured with headings.',
			'- Format with Markdown.',
		] );
	}
}

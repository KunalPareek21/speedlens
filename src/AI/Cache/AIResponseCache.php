<?php
/**
 * AI response cache — wraps WordPress transients with typed access.
 *
 * @package SpeedLens\AI\Cache
 */

declare(strict_types=1);

namespace SpeedLens\AI\Cache;

use SpeedLens\AI\DTOs\AIResponse;
use SpeedLens\Core\Settings;

class AIResponseCache {

	public function __construct( private readonly Settings $settings ) {}

	public function get( string $key ): ?AIResponse {
		$cached = get_transient( $key );
		if ( false === $cached || ! is_array( $cached ) ) {
			return null;
		}

		return new AIResponse(
			content:          $cached['content']            ?? '',
			success:          $cached['success']            ?? false,
			provider:         $cached['provider']           ?? '',
			model:            $cached['model']              ?? '',
			promptTokens:     $cached['prompt_tokens']      ?? 0,
			completionTokens: $cached['completion_tokens']  ?? 0,
			totalTokens:      $cached['total_tokens']       ?? 0,
			responseMs:       $cached['response_ms']        ?? 0,
			fromCache:        true,
		);
	}

	public function set( string $key, AIResponse $response ): void {
		$ttl_hours = (int) $this->settings->get( 'ai_cache_duration_hours', 24 );
		$ttl       = $ttl_hours * HOUR_IN_SECONDS;

		set_transient(
			$key,
			[
				'content'           => $response->content,
				'success'           => $response->success,
				'provider'          => $response->provider,
				'model'             => $response->model,
				'prompt_tokens'     => $response->promptTokens,
				'completion_tokens' => $response->completionTokens,
				'total_tokens'      => $response->totalTokens,
				'response_ms'       => $response->responseMs,
			],
			$ttl
		);
	}

	public function delete( string $key ): void {
		delete_transient( $key );
	}

	public function flush(): void {
		global $wpdb;
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_speedlens_ai_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_speedlens_ai_' ) . '%'
			)
		);
	}
}

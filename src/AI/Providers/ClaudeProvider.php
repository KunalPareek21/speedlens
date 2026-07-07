<?php
/**
 * Anthropic Claude provider adapter.
 *
 * Supports: claude-opus-4-5, claude-sonnet-4-5, claude-haiku-3-5
 *
 * @package SpeedLens\AI\Providers
 */

declare(strict_types=1);

namespace SpeedLens\AI\Providers;

use SpeedLens\AI\DTOs\AIRequest;
use SpeedLens\AI\DTOs\AIResponse;
use SpeedLens\AI\Exceptions\AIProviderException;

class ClaudeProvider extends AbstractAIProvider {

	private const API_BASE    = 'https://api.anthropic.com/v1';
	private const API_VERSION = '2023-06-01';

	public function getSlug(): string {
		return 'claude';
	}

	public function getName(): string {
		return 'Claude (Anthropic)';
	}

	public function getSupportedModels(): array {
		return [
			'claude-opus-4-5',
			'claude-sonnet-4-5',
			'claude-haiku-3-5',
			'claude-3-5-sonnet-20241022',
			'claude-3-5-haiku-20241022',
		];
	}

	public function testConnection(): bool {
		if ( ! $this->isConfigured() ) {
			return false;
		}

		// Send a minimal message to verify the key.
		try {
			$response = $this->complete(
				new AIRequest(
					prompt:    'Reply with: ok',
					maxTokens: 5,
				)
			);
			return $response->success;
		} catch ( \Throwable ) {
			return false;
		}
	}

	public function complete( AIRequest $request ): AIResponse {
		$start = microtime( true );
		$model = $request->model ?: (string) $this->settings->get( 'ai_model', 'claude-sonnet-4-5' );

		$payload = [
			'model'      => $model,
			'max_tokens' => $request->maxTokens,
			'system'     => $this->buildSystemMessage( $request ),
			'messages'   => [
				[
					'role'    => 'user',
					'content' => $request->buildFullPrompt(),
				],
			],
		];

		// Claude supports temperature via an optional parameter.
		if ( $request->temperature > 0 ) {
			$payload['temperature'] = $request->temperature;
		}

		$raw = $this->httpPost(
			self::API_BASE . '/messages',
			[
				'headers' => $this->buildHeaders(),
				'body'    => wp_json_encode( $payload ),
			]
		);

		$this->validateResponse( $raw );

		$usage = $raw['usage'] ?? [];

		return new AIResponse(
			content:          $raw['content'][0]['text'] ?? '',
			success:          true,
			provider:         $this->getSlug(),
			model:            $raw['model'] ?? $model,
			promptTokens:     (int) ( $usage['input_tokens'] ?? 0 ),
			completionTokens: (int) ( $usage['output_tokens'] ?? 0 ),
			totalTokens:      (int) ( ( $usage['input_tokens'] ?? 0 ) + ( $usage['output_tokens'] ?? 0 ) ),
			responseMs:       (int) ( ( microtime( true ) - $start ) * 1000 ),
		);
	}

	/**
	 * @return array<string, string>
	 */
	private function buildHeaders(): array {
		return [
			'x-api-key'         => $this->getApiKey(),
			'anthropic-version' => self::API_VERSION,
			'Content-Type'      => 'application/json',
			'User-Agent'        => 'SpeedLensAI/' . SPEEDLENS_VERSION,
		];
	}

	/**
	 * @throws AIProviderException
	 */
	private function validateResponse( array $raw ): void {
		if ( isset( $raw['error'] ) ) {
			throw new AIProviderException(
				sprintf( '[Claude] API error: %s', $raw['error']['message'] ?? 'Unknown error' )
			);
		}
		if ( empty( $raw['content'][0]['text'] ) ) {
			throw new AIProviderException( '[Claude] Empty response content.' );
		}
	}
}

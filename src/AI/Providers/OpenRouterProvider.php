<?php
/**
 * OpenRouter provider — routes to hundreds of models via a single API.
 *
 * @package SpeedLens\AI\Providers
 */

declare(strict_types=1);

namespace SpeedLens\AI\Providers;

use SpeedLens\AI\DTOs\AIRequest;
use SpeedLens\AI\DTOs\AIResponse;
use SpeedLens\AI\Exceptions\AIProviderException;

class OpenRouterProvider extends AbstractAIProvider {

	private const API_BASE = 'https://openrouter.ai/api/v1';

	public function getSlug(): string {
		return 'openrouter';
	}

	public function getName(): string {
		return 'OpenRouter';
	}

	public function getSupportedModels(): array {
		return [
			'openai/gpt-4o',
			'openai/gpt-4o-mini',
			'anthropic/claude-sonnet-4-5',
			'google/gemini-2.0-flash',
			'meta-llama/llama-3.3-70b-instruct',
			'mistralai/mistral-large',
		];
	}

	public function testConnection(): bool {
		if ( ! $this->isConfigured() ) {
			return false;
		}
		try {
			$result = $this->httpPost(
				self::API_BASE . '/auth/key',
				[
					'method'  => 'GET',
					'headers' => $this->buildHeaders(),
					'timeout' => 10,
				]
			);
			return isset( $result['data'] );
		} catch ( \Throwable ) {
			return false;
		}
	}

	public function complete( AIRequest $request ): AIResponse {
		$start = microtime( true );
		$model = $request->model ?: (string) $this->settings->get( 'ai_model', 'openai/gpt-4o-mini' );

		$payload = [
			'model'       => $model,
			'temperature' => $request->temperature,
			'max_tokens'  => $request->maxTokens,
			'messages'    => [
				[ 'role' => 'system', 'content' => $this->buildSystemMessage( $request ) ],
				[ 'role' => 'user',   'content' => $request->buildFullPrompt() ],
			],
		];

		$raw = $this->httpPost(
			self::API_BASE . '/chat/completions',
			[
				'headers' => $this->buildHeaders(),
				'body'    => wp_json_encode( $payload ),
			]
		);

		if ( isset( $raw['error'] ) ) {
			throw new AIProviderException(
				sprintf( '[OpenRouter] API error: %s', $raw['error']['message'] ?? 'Unknown' )
			);
		}

		$usage = $raw['usage'] ?? [];

		return new AIResponse(
			content:          $raw['choices'][0]['message']['content'] ?? '',
			success:          true,
			provider:         $this->getSlug(),
			model:            $raw['model'] ?? $model,
			promptTokens:     (int) ( $usage['prompt_tokens'] ?? 0 ),
			completionTokens: (int) ( $usage['completion_tokens'] ?? 0 ),
			totalTokens:      (int) ( $usage['total_tokens'] ?? 0 ),
			responseMs:       (int) ( ( microtime( true ) - $start ) * 1000 ),
		);
	}

	/**
	 * @return array<string, string>
	 */
	private function buildHeaders(): array {
		return [
			'Authorization'   => 'Bearer ' . $this->getApiKey(),
			'Content-Type'    => 'application/json',
			'HTTP-Referer'    => home_url(),
			'X-Title'         => 'SpeedLens',
			'User-Agent'      => 'SpeedLensAI/' . SPEEDLENS_VERSION,
		];
	}
}

<?php
/**
 * OpenAI (GPT) provider adapter.
 *
 * Supports: GPT-4.1, GPT-4o, GPT-4o-mini, GPT-3.5-turbo
 *
 * @package SpeedLens\AI\Providers
 */

declare(strict_types=1);

namespace SpeedLens\AI\Providers;

use SpeedLens\AI\DTOs\AIRequest;
use SpeedLens\AI\DTOs\AIResponse;
use SpeedLens\AI\Exceptions\AIProviderException;

class OpenAIProvider extends AbstractAIProvider {

	private const API_BASE = 'https://api.openai.com/v1';

	public function getSlug(): string {
		return 'openai';
	}

	public function getName(): string {
		return 'OpenAI';
	}

	public function getSupportedModels(): array {
		return [
			'gpt-4.1',
			'gpt-4o',
			'gpt-4o-mini',
			'gpt-4-turbo',
			'gpt-3.5-turbo',
		];
	}

	public function testConnection(): bool {
		if ( ! $this->isConfigured() ) {
			return false;
		}

		try {
			$result = $this->httpPost(
				self::API_BASE . '/models',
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
		$model = $request->model ?: (string) $this->settings->get( 'ai_model', 'gpt-4o-mini' );

		$payload = [
			'model'       => $model,
			'temperature' => $request->temperature,
			'max_tokens'  => $request->maxTokens,
			'messages'    => [
				[
					'role'    => 'system',
					'content' => $this->buildSystemMessage( $request ),
				],
				[
					'role'    => 'user',
					'content' => $request->buildFullPrompt(),
				],
			],
		];

		$raw = $this->httpPost(
			self::API_BASE . '/chat/completions',
			[
				'headers' => $this->buildHeaders(),
				'body'    => wp_json_encode( $payload ),
			]
		);

		$this->validateResponse( $raw );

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
	 * Build HTTP headers — API key stays server-side only.
	 *
	 * @return array<string, string>
	 */
	private function buildHeaders(): array {
		return [
			'Authorization' => 'Bearer ' . $this->getApiKey(),
			'Content-Type'  => 'application/json',
			'User-Agent'    => 'SpeedLensAI/' . SPEEDLENS_VERSION,
		];
	}

	/**
	 * @throws AIProviderException
	 */
	private function validateResponse( array $raw ): void {
		if ( isset( $raw['error'] ) ) {
			throw new AIProviderException(
				sprintf( '[OpenAI] API error: %s', $raw['error']['message'] ?? 'Unknown error' )
			);
		}
		if ( empty( $raw['choices'][0]['message']['content'] ) ) {
			throw new AIProviderException( '[OpenAI] Empty response content.' );
		}
	}
}

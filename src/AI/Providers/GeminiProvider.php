<?php
/**
 * Google Gemini provider adapter.
 *
 * @package SpeedLens\AI\Providers
 */

declare(strict_types=1);

namespace SpeedLens\AI\Providers;

use SpeedLens\AI\DTOs\AIRequest;
use SpeedLens\AI\DTOs\AIResponse;
use SpeedLens\AI\Exceptions\AIProviderException;

class GeminiProvider extends AbstractAIProvider {

	private const API_BASE = 'https://generativelanguage.googleapis.com/v1beta/models';

	public function getSlug(): string {
		return 'gemini';
	}

	public function getName(): string {
		return 'Gemini (Google)';
	}

	public function getSupportedModels(): array {
		return [
			'gemini-2.0-flash',
			'gemini-1.5-pro',
			'gemini-1.5-flash',
		];
	}

	public function testConnection(): bool {
		if ( ! $this->isConfigured() ) {
			return false;
		}
		try {
			$response = $this->complete( new AIRequest( prompt: 'Reply ok', maxTokens: 5 ) );
			return $response->success;
		} catch ( \Throwable ) {
			return false;
		}
	}

	public function complete( AIRequest $request ): AIResponse {
		$start = microtime( true );
		$model = $request->model ?: (string) $this->settings->get( 'ai_model', 'gemini-2.0-flash' );

		$endpoint = self::API_BASE . "/{$model}:generateContent?key=" . rawurlencode( $this->getApiKey() );

		$payload = [
			'system_instruction' => [
				'parts' => [ [ 'text' => $this->buildSystemMessage( $request ) ] ],
			],
			'contents'      => [
				[
					'role'  => 'user',
					'parts' => [ [ 'text' => $request->buildFullPrompt() ] ],
				],
			],
			'generationConfig' => [
				'temperature'     => $request->temperature,
				'maxOutputTokens' => $request->maxTokens,
			],
		];

		$raw = $this->httpPost(
			$endpoint,
			[
				'headers' => [ 'Content-Type' => 'application/json' ],
				'body'    => wp_json_encode( $payload ),
			]
		);

		$this->validateResponse( $raw );

		$usage  = $raw['usageMetadata'] ?? [];
		$content = $raw['candidates'][0]['content']['parts'][0]['text'] ?? '';

		return new AIResponse(
			content:          $content,
			success:          true,
			provider:         $this->getSlug(),
			model:            $model,
			promptTokens:     (int) ( $usage['promptTokenCount'] ?? 0 ),
			completionTokens: (int) ( $usage['candidatesTokenCount'] ?? 0 ),
			totalTokens:      (int) ( $usage['totalTokenCount'] ?? 0 ),
			responseMs:       (int) ( ( microtime( true ) - $start ) * 1000 ),
		);
	}

	/**
	 * @throws AIProviderException
	 */
	private function validateResponse( array $raw ): void {
		if ( isset( $raw['error'] ) ) {
			throw new AIProviderException(
				sprintf( '[Gemini] API error: %s', $raw['error']['message'] ?? 'Unknown' )
			);
		}
	}
}

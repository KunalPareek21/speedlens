<?php
/**
 * Immutable value object for a completed AI response.
 *
 * @package SpeedLens\AI\DTOs
 */

declare(strict_types=1);

namespace SpeedLens\AI\DTOs;

class AIResponse {

	public function __construct(
		public readonly string $content,
		public readonly bool   $success,
		public readonly string $provider       = '',
		public readonly string $model          = '',
		public readonly int    $promptTokens   = 0,
		public readonly int    $completionTokens = 0,
		public readonly int    $totalTokens    = 0,
		public readonly int    $responseMs     = 0,
		public readonly bool   $fromCache      = false,
		public readonly string $error          = '',
	) {}

	/**
	 * Construct a failed response.
	 */
	public static function failure( string $error, string $provider = '' ): self {
		return new self(
			content:  '',
			success:  false,
			provider: $provider,
			error:    $error,
		);
	}

	/**
	 * Serialize for REST API responses.
	 *
	 * NOTE: Never expose API keys, internal call stacks, or raw provider errors.
	 *
	 * @return array<string, mixed>
	 */
	public function toArray(): array {
		return [
			'content'           => $this->content,
			'success'           => $this->success,
			'provider'          => $this->provider,
			'model'             => $this->model,
			'prompt_tokens'     => $this->promptTokens,
			'completion_tokens' => $this->completionTokens,
			'total_tokens'      => $this->totalTokens,
			'response_ms'       => $this->responseMs,
			'from_cache'        => $this->fromCache,
			'error'             => $this->success ? '' : __( 'AI analysis temporarily unavailable.', 'speedlens' ),
		];
	}
}

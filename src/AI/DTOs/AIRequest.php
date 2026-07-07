<?php
/**
 * Immutable value object representing a single AI completion request.
 *
 * @package SpeedLens\AI\DTOs
 */

declare(strict_types=1);

namespace SpeedLens\AI\DTOs;

class AIRequest {

	public function __construct(
		/** The main prompt text. */
		public readonly string $prompt,

		/** Performance context data to include in the system message. */
		public readonly array $context = [],

		/** System message — defaults are set by the provider if empty. */
		public readonly string $systemMessage = '',

		/** Model override — uses provider default when empty. */
		public readonly string $model = '',

		/** Sampling temperature (0.0–2.0). */
		public readonly float $temperature = 0.3,

		/** Maximum completion tokens. */
		public readonly int $maxTokens = 1024,

		/**
		 * Cache key for deduplication.
		 * Set by the caller when the same request can be served from cache.
		 */
		public readonly string $cacheKey = '',
	) {}

	/**
	 * Build the full prompt string including serialised context.
	 */
	public function buildFullPrompt(): string {
		if ( empty( $this->context ) ) {
			return $this->prompt;
		}

		$ctx = json_encode( $this->context, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		return "Performance Data:\n```json\n{$ctx}\n```\n\n{$this->prompt}";
	}
}

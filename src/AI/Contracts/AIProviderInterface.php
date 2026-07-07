<?php
/**
 * Contract that every AI provider adapter must implement.
 *
 * SpeedLens supports multiple AI providers via this common interface.
 * The rest of the application only depends on this contract — never on a
 * concrete provider — making it trivial to add new providers.
 *
 * @package SpeedLens\AI\Contracts
 */

declare(strict_types=1);

namespace SpeedLens\AI\Contracts;

use SpeedLens\AI\DTOs\AIRequest;
use SpeedLens\AI\DTOs\AIResponse;

interface AIProviderInterface {

	/**
	 * Provider slug — used in settings and logs.
	 * Must be a lowercase alphanumeric string with hyphens (e.g. 'openai').
	 */
	public function getSlug(): string;

	/**
	 * Human-readable provider name.
	 */
	public function getName(): string;

	/**
	 * Return the list of supported model IDs this provider can use.
	 *
	 * @return array<string> Sorted by recency / capability (newest first).
	 */
	public function getSupportedModels(): array;

	/**
	 * Check whether this provider is currently configured (i.e., has an API key).
	 */
	public function isConfigured(): bool;

	/**
	 * Validate the stored API key by making a lightweight authenticated request.
	 *
	 * Returns true if the key is valid, false otherwise.
	 * Must NOT throw — connection errors should be caught and return false.
	 */
	public function testConnection(): bool;

	/**
	 * Send a completion request and return a structured response.
	 *
	 * @throws \SpeedLens\AI\Exceptions\AIProviderException On unrecoverable errors.
	 */
	public function complete( AIRequest $request ): AIResponse;
}

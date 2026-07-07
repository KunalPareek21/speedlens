<?php
/**
 * Mock AI provider for testing and development.
 *
 * Returns canned responses without making real API calls.
 * Never used in production when a real provider is configured.
 *
 * @package SpeedLens\AI\Providers
 */

declare(strict_types=1);

namespace SpeedLens\AI\Providers;

use SpeedLens\AI\DTOs\AIRequest;
use SpeedLens\AI\DTOs\AIResponse;

class MockProvider extends AbstractAIProvider {

	public function getSlug(): string {
		return 'mock';
	}

	public function getName(): string {
		return 'Mock (Testing)';
	}

	public function getSupportedModels(): array {
		return [ 'mock-v1' ];
	}

	public function isConfigured(): bool {
		return defined( 'WP_DEBUG' ) && WP_DEBUG;
	}

	public function testConnection(): bool {
		return true;
	}

	public function complete( AIRequest $request ): AIResponse {
		return new AIResponse(
			content:  "**Mock AI Response**\n\nThis is a test response from the Mock provider. In production this would contain real AI-generated performance insights based on your site's telemetry data.",
			success:  true,
			provider: $this->getSlug(),
			model:    'mock-v1',
		);
	}
}

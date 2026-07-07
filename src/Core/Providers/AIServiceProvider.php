<?php
declare(strict_types=1);

namespace SpeedLens\Core\Providers;

use SpeedLens\Core\AbstractServiceProvider;
use SpeedLens\AI\Services\AIService;
use SpeedLens\AI\Cache\AIResponseCache;
use SpeedLens\AI\Providers\OpenAIProvider;
use SpeedLens\AI\Providers\ClaudeProvider;
use SpeedLens\AI\Providers\GeminiProvider;
use SpeedLens\AI\Providers\OpenRouterProvider;
use SpeedLens\AI\Providers\MockProvider;
use SpeedLens\Performance\Engine\NativeExplanationEngine;
use SpeedLens\Core\Settings;

class AIServiceProvider extends AbstractServiceProvider {

	public function register(): void {
		$this->container->singleton( NativeExplanationEngine::class );
		$this->container->singleton( AIResponseCache::class );

		$this->container->singleton(
			AIService::class,
			function ( $container ) {
				$service = new AIService(
					$container->make( Settings::class ),
					$container->make( AIResponseCache::class ),
					$container->make( NativeExplanationEngine::class ),
				);

				// Register all built-in providers.
				$service->registerProvider( $container->make( OpenAIProvider::class ) );
				$service->registerProvider( $container->make( ClaudeProvider::class ) );
				$service->registerProvider( $container->make( GeminiProvider::class ) );
				$service->registerProvider( $container->make( OpenRouterProvider::class ) );

				// Mock provider only in debug mode.
				if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
					$service->registerProvider( $container->make( MockProvider::class ) );
				}

				return $service;
			}
		);
	}
}

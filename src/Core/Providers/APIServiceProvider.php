<?php
declare(strict_types=1);

namespace SpeedLens\Core\Providers;

use SpeedLens\Core\AbstractServiceProvider;
use SpeedLens\API\RestAPIRouter;

class APIServiceProvider extends AbstractServiceProvider {

	public function register(): void {
		$this->container->singleton( RestAPIRouter::class );
	}

	public function boot(): void {
		add_action(
			'rest_api_init',
			fn () => $this->container->make( RestAPIRouter::class )->register()
		);
	}
}

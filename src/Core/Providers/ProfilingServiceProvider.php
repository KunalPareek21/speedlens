<?php
declare(strict_types=1);

namespace SpeedLens\Core\Providers;

use SpeedLens\Core\AbstractServiceProvider;
use SpeedLens\Database\Scanner\DatabaseScanner;

class ProfilingServiceProvider extends AbstractServiceProvider {
	public function register(): void {
		$this->container->singleton( DatabaseScanner::class );
	}
}

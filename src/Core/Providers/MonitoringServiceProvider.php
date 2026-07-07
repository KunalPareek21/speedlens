<?php
declare(strict_types=1);

namespace SpeedLens\Core\Providers;

use SpeedLens\Core\AbstractServiceProvider;
use SpeedLens\Core\Settings;

class MonitoringServiceProvider extends AbstractServiceProvider {

	public function register(): void {
		// Monitoring services are registered as needed.
	}

	public function boot(): void {
		// Schedule the daily cleanup cron if not already scheduled.
		if ( ! wp_next_scheduled( 'speedlens_daily_cleanup' ) ) {
			wp_schedule_event( time(), 'daily', 'speedlens_daily_cleanup' );
		}
	}
}

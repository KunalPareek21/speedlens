<?php
declare(strict_types=1);

namespace SpeedLens\Core\Providers;

use SpeedLens\Core\AbstractServiceProvider;
use SpeedLens\Telemetry\TelemetryCollector;
use SpeedLens\Telemetry\SnapshotPersister;
use SpeedLens\Profiling\Plugin\PluginProfiler;
use SpeedLens\Profiling\Assets\AssetAnalyzer;
use SpeedLens\Core\Settings;

class TelemetryServiceProvider extends AbstractServiceProvider {

	public function register(): void {
		// Re-use the singleton already created at muplugins_loaded.
		$this->container->instance(
			TelemetryCollector::class,
			TelemetryCollector::getInstance()
		);

		$this->container->singleton( PluginProfiler::class );
		$this->container->singleton( AssetAnalyzer::class );
		$this->container->singleton( SnapshotPersister::class );
	}

	public function boot(): void {
		/** @var PluginProfiler $profiler */
		$profiler = $this->container->make( PluginProfiler::class );
		$profiler->instrument();

		/** @var AssetAnalyzer $assets */
		$assets = $this->container->make( AssetAnalyzer::class );
		$assets->instrument();

		// Wire snapshot persistence to the speedlens_snapshot_ready action.
		/** @var SnapshotPersister $persister */
		$persister = $this->container->make( SnapshotPersister::class );
		add_action( 'speedlens_snapshot_ready', array( $persister, 'persist' ) );

		// Wire daily cleanup cron to the persister's prune() method.
		add_action( 'speedlens_daily_cleanup', array( $persister, 'prune' ) );
	}
}

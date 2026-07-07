<?php
/**
 * Plugin Performance Profiler.
 *
 * Attributes DB queries, hook execution time, and memory spikes to individual
 * plugins by correlating WordPress hook callback stack traces with loaded
 * plugin file paths.
 *
 * @package SpeedLens\Profiling\Plugin
 */

declare(strict_types=1);

namespace SpeedLens\Profiling\Plugin;

use SpeedLens\Telemetry\TelemetryCollector;

class PluginProfiler {

	/** @var array<string, PluginMetrics> Keyed by plugin slug. */
	private array $metrics = [];

	/** @var array<string, float> Hook timer stack. */
	private array $timerStack = [];

	/** Current hook being timed. */
	private string $currentHook = '';

	public function __construct( private readonly TelemetryCollector $telemetry ) {}

	/**
	 * Attach to WordPress hooks to measure per-plugin contribution.
	 */
	public function instrument(): void {
		// Wrap every callback execution to attribute time to its plugin.
		add_action( 'all', [ $this, 'hookBefore' ], -PHP_INT_MAX );

		// Finalize profiles on shutdown.
		add_action( 'shutdown', [ $this, 'buildProfiles' ], PHP_INT_MAX - 1 );
	}

	public function hookBefore(): void {
		$this->currentHook    = current_filter();
		$this->timerStack[]   = microtime( true );
	}

	/**
	 * Build full plugin metrics by correlating telemetry with loaded plugins.
	 */
	public function buildProfiles(): void {
		$raw_profiles = $this->telemetry->getPluginProfiles();
		$query_events = $this->telemetry->getQueryEvents();

		// Aggregate query metrics per plugin.
		$query_stats = [];
		foreach ( $query_events as $event ) {
			$slug = $event['plugin'];
			if ( empty( $slug ) ) {
				continue;
			}
			$query_stats[ $slug ]['count']       = ( $query_stats[ $slug ]['count'] ?? 0 ) + 1;
			$query_stats[ $slug ]['duration_ms']  = ( $query_stats[ $slug ]['duration_ms'] ?? 0.0 ) + $event['duration_ms'];
		}

		foreach ( $raw_profiles as $slug => $data ) {
			$metrics = new PluginMetrics();

			$metrics->slug         = $slug;
			$metrics->name         = $data['name'];
			$metrics->loadedAtMs   = $data['loaded_at_ms'];
			$metrics->memoryAfter  = $data['memory_after'];
			$metrics->queryCount   = $query_stats[ $slug ]['count'] ?? 0;
			$metrics->queryTimeMs  = $query_stats[ $slug ]['duration_ms'] ?? 0.0;
			$metrics->hookCount    = 0; // Filled below.
			$metrics->totalImpactMs= $data['loaded_at_ms'];

			$this->metrics[ $slug ] = $metrics;
		}

		// Correlate hook events to plugins via caller stack.
		foreach ( $this->telemetry->getHookEvents() as $event ) {
			$slug = $event['plugin'] ?? '';
			if ( ! empty( $slug ) && isset( $this->metrics[ $slug ] ) ) {
				$this->metrics[ $slug ]->hookCount++;
				$this->metrics[ $slug ]->totalImpactMs += $event['duration_ms'];
			}
		}
	}

	/**
	 * Return profiles sorted by total performance impact descending.
	 *
	 * @return array<PluginMetrics>
	 */
	public function getProfiles(): array {
		$profiles = array_values( $this->metrics );
		usort(
			$profiles,
			static fn ( PluginMetrics $a, PluginMetrics $b ) => $b->totalImpactMs <=> $a->totalImpactMs
		);
		return $profiles;
	}

	/**
	 * Serialize profiles to an array for REST response.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function toArray(): array {
		return array_map(
			static fn ( PluginMetrics $m ) => $m->toArray(),
			$this->getProfiles()
		);
	}
}

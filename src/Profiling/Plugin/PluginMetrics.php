<?php
/**
 * Value object for a single plugin's performance metrics.
 *
 * @package SpeedLens\Profiling\Plugin
 */

declare(strict_types=1);

namespace SpeedLens\Profiling\Plugin;

class PluginMetrics {

	public string $slug          = '';
	public string $name          = '';
	public float  $loadedAtMs    = 0.0;
	public int    $memoryAfter   = 0;
	public int    $queryCount    = 0;
	public float  $queryTimeMs   = 0.0;
	public int    $hookCount     = 0;
	public float  $totalImpactMs = 0.0;
	public string $severity      = 'ok';  // ok | warn | critical

	/**
	 * Compute the severity label based on total impact.
	 */
	public function computeSeverity(): void {
		$this->severity = match ( true ) {
			$this->totalImpactMs >= 500  => 'critical',
			$this->totalImpactMs >= 200  => 'warn',
			default                       => 'ok',
		};
	}

	/**
	 * Serialize to a plain array for API responses.
	 *
	 * @return array<string, mixed>
	 */
	public function toArray(): array {
		$this->computeSeverity();
		return [
			'slug'           => $this->slug,
			'name'           => $this->name,
			'loaded_at_ms'   => round( $this->loadedAtMs, 2 ),
			'memory_bytes'   => $this->memoryAfter,
			'query_count'    => $this->queryCount,
			'query_time_ms'  => round( $this->queryTimeMs, 2 ),
			'hook_count'     => $this->hookCount,
			'total_impact_ms'=> round( $this->totalImpactMs, 2 ),
			'severity'       => $this->severity,
		];
	}
}

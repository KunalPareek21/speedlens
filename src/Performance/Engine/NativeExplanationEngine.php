<?php
/**
 * Native (rule-based) explanation engine.
 *
 * This is the CORE analysis system that works:
 *  ✓ Offline
 *  ✓ Instantly
 *  ✓ Without any API keys
 *  ✓ Without AI
 *
 * It analyses telemetry data using deterministic heuristics and produces
 * human-readable, specific performance explanations based on real measurements.
 *
 * This engine NEVER:
 *  - Hallucinate numbers or plugin names
 *  - Generate fake recommendations
 *  - Rely on external services
 *
 * @package SpeedLens\Performance\Engine
 */

declare(strict_types=1);

namespace SpeedLens\Performance\Engine;

class NativeExplanationEngine {

	// ─── Thresholds ──────────────────────────────────────────────────────────

	private const THRESHOLD_SLOW_TOTAL_MS      = 2000;
	private const THRESHOLD_SLOW_PLUGIN_MS     = 500;
	private const THRESHOLD_SLOW_QUERY_MS      = 200;
	private const THRESHOLD_HIGH_QUERY_COUNT   = 50;
	private const THRESHOLD_HIGH_MEMORY_MB     = 128;
	private const THRESHOLD_RENDER_BLOCKING    = 1;
	private const THRESHOLD_LARGE_ASSET_KB     = 500;

	/**
	 * Analyse the provided performance data and produce a structured explanation.
	 *
	 * @param array<string, mixed> $data Merged telemetry snapshot.
	 * @return string Markdown-formatted explanation.
	 */
	public function explain( array $data ): string {
		$findings = [];

		// ── Total load time ──────────────────────────────────────────────────
		$total_ms = (float) ( $data['total_time_ms'] ?? 0 );
		if ( $total_ms >= self::THRESHOLD_SLOW_TOTAL_MS ) {
			$findings[] = $this->finding(
				'critical',
				'Slow Total Load Time',
				sprintf(
					/* translators: %s: milliseconds */
					__( 'This page took **%s ms** to generate on the server — significantly above the recommended 500ms target. This directly impacts Time to First Byte (TTFB) and all Core Web Vitals scores.', 'speedlens' ),
					number_format( $total_ms )
				)
			);
		}

		// ── Plugin impact ────────────────────────────────────────────────────
		$plugin_profiles = $data['plugin_profiler'] ?? $data['plugin_profiles'] ?? [];
		foreach ( $plugin_profiles as $plugin ) {
			$impact = (float) ( $plugin['total_impact_ms'] ?? 0 );
			$name   = $plugin['name'] ?? $plugin['slug'] ?? 'Unknown Plugin';
			if ( $impact >= self::THRESHOLD_SLOW_PLUGIN_MS ) {
				$findings[] = $this->finding(
					'critical',
					sprintf(
						/* translators: %s: plugin name */
						__( 'High Plugin Overhead: %s', 'speedlens' ),
						$name
					),
					sprintf(
						/* translators: 1: plugin name, 2: ms, 3: query count */
						__( '**%1$s** adds **%2$s ms** of overhead. It executes **%3$d database queries**.', 'speedlens' ),
						$name,
						number_format( $impact ),
						(int) ( $plugin['query_count'] ?? 0 )
					)
				);
			}
		}

		// ── Database queries ─────────────────────────────────────────────────
		$query_count = (int) ( $data['query_count'] ?? 0 );
		$slow_queries = $data['slow_queries'] ?? [];

		if ( $query_count >= self::THRESHOLD_HIGH_QUERY_COUNT ) {
			$findings[] = $this->finding(
				$query_count >= 100 ? 'critical' : 'warn',
				'Excessive Database Queries',
				sprintf(
					/* translators: %d: query count */
					__( 'This page executes **%d database queries**. The WordPress average is around 20-30. Excessive queries are usually caused by unoptimised plugins, missing object caching, or N+1 query patterns.', 'speedlens' ),
					$query_count
				)
			);
		}

		foreach ( array_slice( $slow_queries, 0, 3 ) as $query ) {
			$findings[] = $this->finding(
				'warn',
				'Slow Database Query',
				sprintf(
					/* translators: 1: ms, 2: plugin, 3: SQL */
					__( 'Query took **%1$s ms** (attributed to: `%2$s`): `%3$s`', 'speedlens' ),
					number_format( (float) ( $query['duration_ms'] ?? 0 ) ),
					$query['plugin'] ?? 'unknown',
					$query['sql'] ?? ''
				)
			);
		}

		// ── Memory usage ─────────────────────────────────────────────────────
		$peak_memory_mb = (float) ( ( $data['peak_memory'] ?? 0 ) / 1_048_576 );
		if ( $peak_memory_mb >= self::THRESHOLD_HIGH_MEMORY_MB ) {
			$findings[] = $this->finding(
				'warn',
				'High PHP Memory Usage',
				sprintf(
					/* translators: %s: MB */
					__( 'Peak memory usage reached **%s MB**. High memory usage can cause 500 errors on shared hosts and slows garbage collection. Review large object instantiations.', 'speedlens' ),
					number_format( $peak_memory_mb, 1 )
				)
			);
		}

		// ── Frontend assets ──────────────────────────────────────────────────
		$asset_summary = $data['assets']['summary'] ?? [];
		$render_blocking = (int) ( $asset_summary['render_blocking'] ?? 0 );

		if ( $render_blocking >= self::THRESHOLD_RENDER_BLOCKING ) {
			$findings[] = $this->finding(
				'critical',
				'Render-Blocking Resources',
				sprintf(
					/* translators: %d: count */
					__( 'Found **%d render-blocking script(s) or stylesheet(s)**. These resources prevent the browser from rendering any content until they finish loading, directly increasing Largest Contentful Paint (LCP).', 'speedlens' ),
					$render_blocking
				)
			);
		}

		$duplicate_libs = (int) ( $asset_summary['duplicate_libraries'] ?? 0 );
		if ( $duplicate_libs > 0 ) {
			$findings[] = $this->finding(
				'warn',
				'Duplicate JavaScript Libraries',
				sprintf(
					/* translators: %d: count */
					__( 'Detected **%d duplicate JavaScript library/libraries** loaded by multiple plugins. This wastes bandwidth and increases parse time.', 'speedlens' ),
					$duplicate_libs
				)
			);
		}

		$total_size_kb = (float) ( ( $asset_summary['total_size_bytes'] ?? 0 ) / 1024 );
		if ( $total_size_kb >= self::THRESHOLD_LARGE_ASSET_KB ) {
			$findings[] = $this->finding(
				'warn',
				'Large Total Asset Payload',
				sprintf(
					/* translators: %s: KB */
					__( 'Total asset payload is **%s KB**. Reducing script and style sizes improves load time, especially on mobile connections.', 'speedlens' ),
					number_format( $total_size_kb, 0 )
				)
			);
		}

		// ── Core Web Vitals ──────────────────────────────────────────────────
		$vitals = $data['web_vitals'] ?? [];
		if ( isset( $vitals['lcp'] ) ) {
			$lcp = (float) $vitals['lcp'];
			if ( $lcp > 2500 ) {
				$findings[] = $this->finding(
					$lcp > 4000 ? 'critical' : 'warn',
					'Poor Largest Contentful Paint (LCP)',
					sprintf(
						/* translators: %s: ms */
						__( 'LCP is **%s ms** — above Google\'s "Good" threshold of 2,500ms. LCP measures how quickly the largest visible element renders. Slow server response, render-blocking resources, and large images are common causes.', 'speedlens' ),
						number_format( $lcp )
					)
				);
			}
		}

		if ( empty( $findings ) ) {
			return "## ✓ Performance Looks Healthy\n\nNo critical or significant performance issues were detected in this snapshot. Continue monitoring to catch regressions early.";
		}

		return $this->formatFindings( $findings );
	}

	/**
	 * Get structured recommendations for the Smart Recommendations engine.
	 *
	 * @param array<string, mixed> $data
	 * @return array<int, array<string, mixed>>
	 */
	public function getRecommendations( array $data ): array {
		$recommendations = [];

		$plugin_profiles = $data['plugin_profiler'] ?? $data['plugin_profiles'] ?? [];
		foreach ( $plugin_profiles as $plugin ) {
			$impact = (float) ( $plugin['total_impact_ms'] ?? 0 );
			if ( $impact >= 200 ) {
				$recommendations[] = [
					'type'        => 'plugin',
					'priority'    => $impact >= 500 ? 'high' : 'medium',
					'title'       => sprintf(
						/* translators: %s: plugin name */
						__( 'Audit %s', 'speedlens' ),
						$plugin['name'] ?? $plugin['slug']
					),
					'description' => sprintf(
						/* translators: 1: plugin name, 2: ms */
						__( 'This plugin adds %2$s ms of server overhead. Consider whether all its features are actively used.', 'speedlens' ),
						$plugin['name'] ?? $plugin['slug'],
						number_format( $impact )
					),
					'impact_ms'   => $impact,
					'difficulty'  => 'easy',
				];
			}
		}

		$asset_summary   = $data['assets']['summary'] ?? [];
		$render_blocking = (int) ( $asset_summary['render_blocking'] ?? 0 );

		if ( $render_blocking > 0 ) {
			$recommendations[] = [
				'type'        => 'assets',
				'priority'    => 'high',
				'title'       => __( 'Eliminate Render-Blocking Resources', 'speedlens' ),
				'description' => sprintf(
					/* translators: %d: count */
					__( 'Move %d render-blocking script(s) to the footer or use async/defer attributes.', 'speedlens' ),
					$render_blocking
				),
				'impact_ms'   => 0,
				'difficulty'  => 'medium',
			];
		}

		usort(
			$recommendations,
			static fn ( $a, $b ) => match ( $a['priority'] ) {
				'high'   => -1,
				'medium' => $b['priority'] === 'high' ? 1 : -1,
				default  => 1,
			}
		);

		return $recommendations;
	}

	// ─── Private helpers ────────────────────────────────────────────────────

	/**
	 * @param string $severity  critical|warn|info
	 */
	private function finding( string $severity, string $title, string $body ): array {
		return compact( 'severity', 'title', 'body' );
	}

	/**
	 * @param array<int, array{severity:string,title:string,body:string}> $findings
	 */
	private function formatFindings( array $findings ): string {
		$output  = "## SpeedLens System Analysis\n\n";
		$output .= sprintf(
			/* translators: %d: finding count */
			__( "Found **%d performance issue(s)** on this page:\n\n", 'speedlens' ),
			count( $findings )
		);

		foreach ( $findings as $idx => $f ) {
			$icon    = match ( $f['severity'] ) {
				'critical' => '🔴',
				'warn'     => '🟡',
				default    => '🔵',
			};
			$output .= sprintf( "### %s %d. %s\n\n%s\n\n---\n\n", $icon, $idx + 1, $f['title'], $f['body'] );
		}

		return rtrim( $output );
	}
}

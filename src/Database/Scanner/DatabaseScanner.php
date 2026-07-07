<?php
/**
 * Database Performance Scanner.
 *
 * Analyses the WordPress database for:
 *  - Slow / expensive queries (from SAVEQUERIES data)
 *  - Autoload option bloat
 *  - Orphaned/transient clutter
 *  - WooCommerce-specific table issues
 *  - Oversized plugin-created tables
 *  - Table fragmentation (free space ratio)
 *
 * @package SpeedLens\Database\Scanner
 */

declare(strict_types=1);

namespace SpeedLens\Database\Scanner;

use SpeedLens\Telemetry\TelemetryCollector;

class DatabaseScanner {

	private const SLOW_QUERY_THRESHOLD_MS    = 200;
	private const AUTOLOAD_WARN_BYTES        = 900_000;  // 900 KB.
	private const AUTOLOAD_CRITICAL_BYTES    = 2_000_000; // 2 MB.
	private const TABLE_FRAG_WARN_RATIO      = 0.20;

	public function __construct( private readonly TelemetryCollector $telemetry ) {}

	/**
	 * Run the full database health scan.
	 *
	 * @return array<string, mixed>
	 */
	public function scan(): array {
		return [
			'slow_queries'      => $this->analyzeSlowQueries(),
			'autoload'          => $this->analyzeAutoload(),
			'transients'        => $this->analyzeTransients(),
			'tables'            => $this->analyzeTableHealth(),
			'options_orphans'   => $this->analyzeOrphanedOptions(),
			'summary'           => $this->buildSummary(),
		];
	}

	/**
	 * Identify the slowest queries from the current request's SAVEQUERIES data.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function analyzeSlowQueries(): array {
		$queries = $this->telemetry->getQueryEvents();
		$slow    = array_filter(
			$queries,
			fn ( array $q ) => $q['duration_ms'] >= self::SLOW_QUERY_THRESHOLD_MS
		);

		usort(
			$slow,
			static fn ( array $a, array $b ) => $b['duration_ms'] <=> $a['duration_ms']
		);

		return array_slice(
			array_map(
				static fn ( array $q ) => [
					'sql'         => $this->truncateSql( $q['sql'] ),
					'duration_ms' => $q['duration_ms'],
					'caller'      => $q['caller'],
					'plugin'      => $q['plugin'],
					'type'        => $q['type'],
					'severity'    => $q['duration_ms'] >= 500 ? 'critical' : 'warn',
				],
				$slow
			),
			0,
			50
		);
	}

	/**
	 * Measure total autoload data size and identify the biggest contributors.
	 *
	 * @return array<string, mixed>
	 */
	private function analyzeAutoload(): array {
		global $wpdb;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$result = $wpdb->get_results(
			"SELECT option_name, LENGTH(option_value) AS size
			 FROM {$wpdb->options}
			 WHERE autoload = 'yes'
			 ORDER BY size DESC
			 LIMIT 30",
			ARRAY_A
		);
		// phpcs:enable

		$total = (int) $wpdb->get_var(
			"SELECT SUM(LENGTH(option_value)) FROM {$wpdb->options} WHERE autoload = 'yes'"
		);

		return [
			'total_bytes' => $total,
			'severity'    => $this->autoloadSeverity( $total ),
			'top_options' => $result ?? [],
			'message'     => $this->autoloadMessage( $total ),
		];
	}

	/**
	 * Count and classify transient clutter.
	 *
	 * @return array<string, mixed>
	 */
	private function analyzeTransients(): array {
		global $wpdb;

		$expired_count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->options}
				 WHERE option_name LIKE %s
				   AND option_name LIKE %s
				   AND CAST(option_value AS SIGNED) < %d",
				'_transient_timeout_%',
				'_transient_timeout_%',
				time()
			)
		);

		$total_transients = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s",
				'_transient_%'
			)
		);

		return [
			'total'           => $total_transients,
			'expired'         => $expired_count,
			'severity'        => $expired_count > 500 ? 'critical' : ( $expired_count > 100 ? 'warn' : 'ok' ),
			'recommendation'  => $expired_count > 0
				? sprintf(
					/* translators: %d: number of expired transients */
					__( 'Delete %d expired transients to reduce autoload overhead.', 'speedlens' ),
					$expired_count
				)
				: '',
		];
	}

	/**
	 * Analyse table sizes, fragmentation, and engine.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function analyzeTableHealth(): array {
		global $wpdb;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$tables = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT
					table_name       AS name,
					engine,
					table_rows       AS row_count,
					data_length      AS data_bytes,
					index_length     AS index_bytes,
					data_free        AS free_bytes,
					(data_free / NULLIF(data_length + index_length, 0)) AS frag_ratio
				FROM information_schema.TABLES
				WHERE table_schema = %s
				  AND table_name LIKE %s
				ORDER BY (data_length + index_length) DESC
				LIMIT 40",
				DB_NAME,
				$wpdb->prefix . '%'
			),
			ARRAY_A
		);
		// phpcs:enable

		return array_map(
			function ( array $t ) {
				$frag = (float) ( $t['frag_ratio'] ?? 0 );
				return [
					'name'        => $t['name'],
					'engine'      => $t['engine'],
					'row_count'   => (int) $t['row_count'],
					'data_bytes'  => (int) $t['data_bytes'],
					'index_bytes' => (int) $t['index_bytes'],
					'free_bytes'  => (int) $t['free_bytes'],
					'frag_ratio'  => round( $frag, 4 ),
					'severity'    => $frag >= self::TABLE_FRAG_WARN_RATIO ? 'warn' : 'ok',
				];
			},
			$tables ?? []
		);
	}

	/**
	 * Detect orphaned plugin option keys (plugins that left data after deletion).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function analyzeOrphanedOptions(): array {
		global $wpdb;

		// Fetch a sample of option names that don't belong to active plugins.
		$active_plugins = get_option( 'active_plugins', [] );
		$active_slugs   = array_map(
			static fn ( string $p ) => dirname( $p ),
			$active_plugins
		);

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$options = $wpdb->get_results(
			"SELECT option_name, LENGTH(option_value) AS size
			 FROM {$wpdb->options}
			 WHERE option_name NOT LIKE '\_%'
			   AND autoload = 'yes'
			 ORDER BY size DESC
			 LIMIT 100",
			ARRAY_A
		);
		// phpcs:enable

		$orphans = [];
		foreach ( $options ?? [] as $row ) {
			$belongs_to = $this->guessOptionOwner( $row['option_name'], $active_slugs );
			if ( 'unknown' === $belongs_to ) {
				$orphans[] = [
					'option_name' => $row['option_name'],
					'size_bytes'  => (int) $row['size'],
					'owner'       => $belongs_to,
				];
			}
		}

		return array_slice( $orphans, 0, 20 );
	}

	/**
	 * Compute an overall DB health score (0-100) and severity.
	 *
	 * @return array<string, mixed>
	 */
	private function buildSummary(): array {
		global $wpdb;

		$query_count  = count( $this->telemetry->getQueryEvents() );
		$slow_count   = count( $this->analyzeSlowQueries() );
		$query_events = $this->telemetry->getQueryEvents();
		$total_time   = array_sum( array_column( $query_events, 'duration_ms' ) );

		// Simple scoring: start at 100, deduct per issue.
		$score = 100;
		$score -= min( $slow_count * 10, 40 );
		$score -= min( (int) ( $total_time / 100 ), 30 );
		$score  = max( 0, $score );

		return [
			'health_score'   => $score,
			'query_count'    => $query_count,
			'slow_queries'   => $slow_count,
			'total_query_ms' => round( $total_time, 2 ),
			'severity'       => $score >= 80 ? 'ok' : ( $score >= 50 ? 'warn' : 'critical' ),
		];
	}

	// ─── Helpers ────────────────────────────────────────────────────────────

	private function truncateSql( string $sql, int $max = 500 ): string {
		$sql = preg_replace( '/\s+/', ' ', trim( $sql ) );
		return strlen( $sql ) > $max ? substr( $sql, 0, $max ) . '…' : $sql;
	}

	private function autoloadSeverity( int $bytes ): string {
		if ( $bytes >= self::AUTOLOAD_CRITICAL_BYTES ) {
			return 'critical';
		}
		if ( $bytes >= self::AUTOLOAD_WARN_BYTES ) {
			return 'warn';
		}
		return 'ok';
	}

	private function autoloadMessage( int $bytes ): string {
		$kb = round( $bytes / 1024, 1 );
		if ( $bytes >= self::AUTOLOAD_CRITICAL_BYTES ) {
			return sprintf(
				/* translators: %s: size in KB */
				__( 'Autoload data is critically large (%s KB). This is loaded on every page and slows down every request.', 'speedlens' ),
				$kb
			);
		}
		if ( $bytes >= self::AUTOLOAD_WARN_BYTES ) {
			return sprintf(
				/* translators: %s: size in KB */
				__( 'Autoload data is larger than recommended (%s KB). Consider auditing autoloaded options.', 'speedlens' ),
				$kb
			);
		}
		return sprintf(
			/* translators: %s: size in KB */
			__( 'Autoload data looks healthy (%s KB).', 'speedlens' ),
			$kb
		);
	}

	private function guessOptionOwner( string $option_name, array $active_slugs ): string {
		foreach ( $active_slugs as $slug ) {
			$slug_key = str_replace( '-', '_', (string) $slug );
			if ( str_starts_with( $option_name, $slug_key ) || str_starts_with( $option_name, (string) $slug ) ) {
				return (string) $slug;
			}
		}
		// WordPress core option names.
		$core_prefixes = [ 'blogname', 'siteurl', 'admin_email', 'wp_', 'widget_', 'sidebars_', 'nav_menu', 'rewrite_rules', 'permalink' ];
		foreach ( $core_prefixes as $prefix ) {
			if ( str_starts_with( $option_name, $prefix ) ) {
				return 'wordpress-core';
			}
		}
		return 'unknown';
	}
}

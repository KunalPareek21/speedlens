<?php
/**
 * Core Web Vitals REST controller.
 *
 * Returns aggregated Web Vitals data from the RUM collection table.
 * Uses portable MySQL/MariaDB compatible SQL — no PERCENTILE_CONT.
 * The P75 approximation uses a subquery-based percentile rank approach
 * that works on MySQL 5.7+, MariaDB 10.3+, and shared hosting.
 *
 * @package SpeedLens\API\Controllers
 */

declare(strict_types=1);

namespace SpeedLens\API\Controllers;

use WP_REST_Request;
use WP_REST_Response;

class WebVitalsController {

	public function index( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$days      = min( 90, max( 1, (int) ( $request->get_param( 'days' ) ?? 30 ) ) );
		$page_type = sanitize_text_field( (string) ( $request->get_param( 'page_type' ) ?? '' ) );
		$device    = sanitize_text_field( (string) ( $request->get_param( 'device' ) ?? '' ) );

		$table      = $wpdb->prefix . 'speedlens_web_vitals';
		$conditions = array( $wpdb->prepare( 'created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)', $days ) );

		if ( ! empty( $page_type ) ) {
			$conditions[] = $wpdb->prepare( 'page_type = %s', $page_type );
		}

		if ( in_array( $device, array( 'desktop', 'mobile', 'tablet' ), true ) ) {
			$conditions[] = $wpdb->prepare( 'device_type = %s', $device );
		}

		$where_sql = 'WHERE ' . implode( ' AND ', $conditions );

		// ── Averages summary (MySQL 5.7+ compatible) ─────────────────────────
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$summary = $wpdb->get_row(
			"SELECT
				AVG(lcp)  AS avg_lcp,
				AVG(cls)  AS avg_cls,
				AVG(inp)  AS avg_inp,
				AVG(fcp)  AS avg_fcp,
				AVG(ttfb) AS avg_ttfb,
				COUNT(*)  AS sample_count
			FROM {$table} {$where_sql}",
			ARRAY_A
		);

		// ── Portable P75 approximation using SUBSTRING_INDEX ─────────────────
		// Sorts values and picks the row at the 75th percentile position.
		$p75 = $this->getP75( $table, $where_sql );

		if ( is_array( $summary ) ) {
			$summary['p75_lcp'] = $p75['lcp'] ?? null;
			$summary['p75_cls'] = $p75['cls'] ?? null;
			$summary['p75_inp'] = $p75['inp'] ?? null;
		}

		// ── Daily trend ───────────────────────────────────────────────────────
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$trend = $wpdb->get_results(
			"SELECT
				DATE(created_at) AS date,
				AVG(lcp)         AS avg_lcp,
				AVG(cls)         AS avg_cls,
				AVG(inp)         AS avg_inp,
				AVG(fcp)         AS avg_fcp,
				AVG(ttfb)        AS avg_ttfb,
				COUNT(*)         AS samples
			FROM {$table} {$where_sql}
			GROUP BY DATE(created_at)
			ORDER BY date ASC",
			ARRAY_A
		);

		// ── Device breakdown ──────────────────────────────────────────────────
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$by_device = $wpdb->get_results(
			"SELECT
				device_type,
				COUNT(*)  AS samples,
				AVG(lcp)  AS avg_lcp,
				AVG(cls)  AS avg_cls,
				AVG(inp)  AS avg_inp,
				AVG(fcp)  AS avg_fcp,
				AVG(ttfb) AS avg_ttfb
			FROM {$table} {$where_sql}
			GROUP BY device_type",
			ARRAY_A
		);

		return new WP_REST_Response(
			array(
				'summary'   => $summary ?? array(),
				'trend'     => $trend   ?? array(),
				'by_device' => $by_device ?? array(),
			),
			200
		);
	}

	/**
	 * Calculate approximate P75 values using a portable MySQL-compatible method.
	 * Works on MySQL 5.7+, MariaDB 10.3+. No window functions required.
	 *
	 * @param string $table     Fully-qualified table name.
	 * @param string $where_sql WHERE clause including the WHERE keyword.
	 * @return array<string, float|null>
	 */
	private function getP75( string $table, string $where_sql ): array {
		global $wpdb;

		$result = array( 'lcp' => null, 'cls' => null, 'inp' => null );

		foreach ( array( 'lcp', 'cls', 'inp' ) as $metric ) {
			// Count non-null rows to compute the percentile target position.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$count = (int) $wpdb->get_var(
				"SELECT COUNT({$metric}) FROM {$table} {$where_sql} AND {$metric} IS NOT NULL"
			);

			if ( $count < 4 ) {
				// Not enough samples for a meaningful percentile.
				continue;
			}

			$offset = (int) floor( $count * 0.75 );
			if ( $offset >= $count ) {
				$offset = $count - 1;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$value = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT {$metric}
					FROM {$table} {$where_sql} AND {$metric} IS NOT NULL
					ORDER BY {$metric} ASC
					LIMIT 1 OFFSET %d",
					$offset
				)
			);

			$result[ $metric ] = null !== $value ? (float) $value : null;
		}

		return $result;
	}

	/**
	 * REST argument schema for this endpoint.
	 *
	 * @return array<string, mixed>
	 */
	public function indexArgs(): array {
		return array(
			'days'      => array( 'type' => 'integer', 'default' => 30, 'minimum' => 1, 'maximum' => 90 ),
			'page_type' => array( 'type' => 'string',  'default' => '' ),
			'device'    => array(
				'type'    => 'string',
				'default' => '',
				'enum'    => array( '', 'desktop', 'mobile', 'tablet' ),
			),
		);
	}
}

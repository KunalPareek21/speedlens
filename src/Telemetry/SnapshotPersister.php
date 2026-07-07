<?php
/**
 * Snapshot persistence worker.
 *
 * Reads telemetry snapshots produced by TelemetryCollector::onShutdown()
 * and writes them to the permanent database tables.
 *
 * @package SpeedLens\Telemetry
 */

declare(strict_types=1);

namespace SpeedLens\Telemetry;

use SpeedLens\Core\Settings;

class SnapshotPersister {

	private const MAX_HOOK_EVENTS  = 200;
	private const MAX_QUERY_EVENTS = 100;

	public function __construct( private readonly Settings $settings ) {}

	/**
	 * Persist a snapshot array to the permanent tables.
	 *
	 * @param array<string, mixed> $snapshot
	 */
	public function persist( array $snapshot ): void {
		if ( ! $this->shouldSample() ) {
			return;
		}

		// Skip admin requests unless debugging.
		if ( ! empty( $snapshot['is_admin'] ) && ! ( defined( 'WP_DEBUG' ) && WP_DEBUG ) ) {
			return;
		}

		$snapshot_id = $this->insertSnapshot( $snapshot );
		if ( ! $snapshot_id ) {
			return;
		}

		$this->insertPluginProfiles( $snapshot_id, $snapshot['plugin_profiles'] ?? array() );
		$this->insertQueryEvents( $snapshot_id, $snapshot['query_events'] ?? array() );
		$this->insertHookEvents( $snapshot_id, $snapshot['hook_events'] ?? array() );
	}

	/**
	 * Daily housekeeping: prune old telemetry rows past the retention window.
	 */
	public function prune(): void {
		global $wpdb;

		$retention_days = (int) $this->settings->get( 'telemetry_retention_days', 30 );
		$retention_days = max( 1, min( 365, $retention_days ) );

		$tables = array(
			$wpdb->prefix . 'speedlens_snapshots',
			$wpdb->prefix . 'speedlens_plugin_profiles',
			$wpdb->prefix . 'speedlens_query_log',
			$wpdb->prefix . 'speedlens_asset_profiles',
			$wpdb->prefix . 'speedlens_hook_profiles',
		);

		foreach ( $tables as $table ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$table} WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY) LIMIT 500",
					$retention_days
				)
			);
		}

		$vitals_retention = max( $retention_days, 90 );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->prefix}speedlens_web_vitals WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY) LIMIT 500",
				$vitals_retention
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->prefix}speedlens_ai_usage WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY) LIMIT 200",
				90
			)
		);
	}

	private function shouldSample(): bool {
		$rate = (float) $this->settings->get( 'sampling_rate', 1.0 );
		if ( $rate >= 1.0 ) {
			return true;
		}
		if ( $rate <= 0.0 ) {
			return false;
		}
		return ( mt_rand( 1, 1000 ) / 1000 ) <= $rate;
	}

	/**
	 * @param array<string, mixed> $snapshot
	 */
	private function insertSnapshot( array $snapshot ): int {
		global $wpdb;

		$url = isset( $snapshot['url'] ) ? esc_url_raw( (string) $snapshot['url'] ) : '';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert(
			$wpdb->prefix . 'speedlens_snapshots',
			array(
				'url'          => substr( $url, 0, 2048 ),
				'page_type'    => 'server',
				'load_time_ms' => (int) round( (float) ( $snapshot['total_time_ms'] ?? 0 ) ),
				'ttfb_ms'      => 0,
				'memory_bytes' => (int) ( $snapshot['peak_memory'] ?? 0 ),
				'query_count'  => (int) ( $snapshot['query_count'] ?? 0 ),
				'created_at'   => $snapshot['captured_at'] ?? current_time( 'mysql', true ),
				'source'       => 'server',
				'is_mobile'    => 0,
			)
		);

		return (int) $wpdb->insert_id;
	}

	/**
	 * @param array<string, mixed> $profiles
	 */
	private function insertPluginProfiles( int $snapshot_id, array $profiles ): void {
		global $wpdb;

		foreach ( $profiles as $slug => $profile ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpdb->insert(
				$wpdb->prefix . 'speedlens_plugin_profiles',
				array(
					'snapshot_id'  => $snapshot_id,
					'plugin_slug'  => substr( sanitize_text_field( (string) $slug ), 0, 128 ),
					'plugin_name'  => substr( sanitize_text_field( (string) ( $profile['name'] ?? $slug ) ), 0, 255 ),
					'execution_ms' => round( (float) ( $profile['loaded_at_ms'] ?? 0 ), 3 ),
					'memory_bytes' => (int) ( $profile['memory_after'] ?? 0 ),
					'query_count'  => 0,
					'hook_count'   => 0,
					'created_at'   => current_time( 'mysql', true ),
				)
			);
		}
	}

	/**
	 * @param array<int, array<string, mixed>> $queries
	 */
	private function insertQueryEvents( int $snapshot_id, array $queries ): void {
		global $wpdb;

		$queries = array_slice( $queries, 0, self::MAX_QUERY_EVENTS );

		foreach ( $queries as $query ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpdb->insert(
				$wpdb->prefix . 'speedlens_query_log',
				array(
					'snapshot_id' => $snapshot_id,
					'query_sql'   => substr( (string) ( $query['sql'] ?? '' ), 0, 2000 ),
					'duration_ms' => round( (float) ( $query['duration_ms'] ?? 0 ), 3 ),
					'caller'      => substr( (string) ( $query['caller'] ?? '' ), 0, 512 ),
					'plugin_slug' => substr( (string) ( $query['plugin'] ?? '' ), 0, 128 ),
					'query_type'  => substr( (string) ( $query['type'] ?? 'OTHER' ), 0, 16 ),
					'created_at'  => current_time( 'mysql', true ),
				)
			);
		}
	}

	/**
	 * @param array<int, array<string, mixed>> $hooks
	 */
	private function insertHookEvents( int $snapshot_id, array $hooks ): void {
		global $wpdb;

		$hooks = array_slice( $hooks, 0, self::MAX_HOOK_EVENTS );

		foreach ( $hooks as $event ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpdb->insert(
				$wpdb->prefix . 'speedlens_hook_profiles',
				array(
					'snapshot_id' => $snapshot_id,
					'hook_name'   => substr( (string) ( $event['hook'] ?? '' ), 0, 255 ),
					'callback'    => substr( (string) ( $event['callback'] ?? '' ), 0, 512 ),
					'plugin_slug' => substr( (string) ( $event['plugin'] ?? '' ), 0, 128 ),
					'duration_ms' => round( (float) ( $event['duration_ms'] ?? 0 ), 3 ),
					'priority'    => 10,
					'created_at'  => current_time( 'mysql', true ),
				)
			);
		}
	}
}

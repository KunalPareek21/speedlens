<?php
/**
 * Plugin activation handler.
 *
 * Creates custom database tables, sets default options, and schedules
 * background tasks required by SpeedLens.
 *
 * @package SpeedLens\Core
 */

declare(strict_types=1);

namespace SpeedLens\Core;

class Activator {

	public static function activate(): void {
		self::createTables();
		self::setDefaults();
		self::scheduleEvents();
		self::setCapabilities();
		flush_rewrite_rules();
	}

	/**
	 * Create custom database tables using dbDelta for safe upgrades.
	 */
	private static function createTables(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$prefix          = $wpdb->prefix . 'speedlens_';

		// ── Performance snapshots ────────────────────────────────────────────
		$sql_snapshots = "CREATE TABLE {$prefix}snapshots (
			id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			url           VARCHAR(2048)   NOT NULL DEFAULT '',
			page_type     VARCHAR(64)     NOT NULL DEFAULT 'unknown',
			load_time_ms  INT UNSIGNED    NOT NULL DEFAULT 0,
			ttfb_ms       INT UNSIGNED    NOT NULL DEFAULT 0,
			memory_bytes  BIGINT UNSIGNED NOT NULL DEFAULT 0,
			query_count   INT UNSIGNED    NOT NULL DEFAULT 0,
			created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
			source        ENUM('server','rum') NOT NULL DEFAULT 'server',
			user_agent    VARCHAR(512)    NOT NULL DEFAULT '',
			is_mobile     TINYINT(1)      NOT NULL DEFAULT 0,
			PRIMARY KEY   (id),
			KEY idx_url   (url(191)),
			KEY idx_created (created_at),
			KEY idx_page_type (page_type)
		) ENGINE=InnoDB {$charset_collate};";

		// ── Plugin profiling data ────────────────────────────────────────────
		$sql_plugins = "CREATE TABLE {$prefix}plugin_profiles (
			id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			snapshot_id     BIGINT UNSIGNED NOT NULL,
			plugin_slug     VARCHAR(128)    NOT NULL DEFAULT '',
			plugin_name     VARCHAR(255)    NOT NULL DEFAULT '',
			execution_ms    DECIMAL(10,3)   NOT NULL DEFAULT 0.000,
			memory_bytes    BIGINT UNSIGNED NOT NULL DEFAULT 0,
			query_count     INT UNSIGNED    NOT NULL DEFAULT 0,
			hook_count      INT UNSIGNED    NOT NULL DEFAULT 0,
			created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY     (id),
			KEY idx_snapshot (snapshot_id),
			KEY idx_plugin   (plugin_slug),
			KEY idx_exec_ms  (execution_ms)
		) ENGINE=InnoDB {$charset_collate};";

		// ── DB query log ─────────────────────────────────────────────────────
		$sql_queries = "CREATE TABLE {$prefix}query_log (
			id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			snapshot_id   BIGINT UNSIGNED,
			query_sql     TEXT            NOT NULL,
			duration_ms   DECIMAL(10,3)   NOT NULL DEFAULT 0.000,
			caller        VARCHAR(512)    NOT NULL DEFAULT '',
			plugin_slug   VARCHAR(128)    NOT NULL DEFAULT '',
			query_type    VARCHAR(16)     NOT NULL DEFAULT 'SELECT',
			rows_examined INT UNSIGNED    NOT NULL DEFAULT 0,
			created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY   (id),
			KEY idx_snapshot (snapshot_id),
			KEY idx_duration (duration_ms),
			KEY idx_plugin   (plugin_slug)
		) ENGINE=InnoDB {$charset_collate};";

		// ── Asset profiles ───────────────────────────────────────────────────
		$sql_assets = "CREATE TABLE {$prefix}asset_profiles (
			id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			snapshot_id     BIGINT UNSIGNED,
			handle          VARCHAR(128)    NOT NULL DEFAULT '',
			src             VARCHAR(2048)   NOT NULL DEFAULT '',
			asset_type      ENUM('script','style') NOT NULL DEFAULT 'script',
			size_bytes      INT UNSIGNED    NOT NULL DEFAULT 0,
			load_time_ms    DECIMAL(10,3)   NOT NULL DEFAULT 0.000,
			is_render_blocking TINYINT(1)   NOT NULL DEFAULT 0,
			is_unused       TINYINT(1)      NOT NULL DEFAULT 0,
			plugin_slug     VARCHAR(128)    NOT NULL DEFAULT '',
			created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY     (id),
			KEY idx_snapshot (snapshot_id),
			KEY idx_handle   (handle),
			KEY idx_plugin   (plugin_slug)
		) ENGINE=InnoDB {$charset_collate};";

		// ── Core Web Vitals RUM data ─────────────────────────────────────────
		$sql_vitals = "CREATE TABLE {$prefix}web_vitals (
			id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			url          VARCHAR(2048)   NOT NULL DEFAULT '',
			page_type    VARCHAR(64)     NOT NULL DEFAULT '',
			lcp          DECIMAL(10,3),
			fid          DECIMAL(10,3),
			cls          DECIMAL(10,6),
			inp          DECIMAL(10,3),
			fcp          DECIMAL(10,3),
			ttfb         DECIMAL(10,3),
			device_type  ENUM('desktop','mobile','tablet') NOT NULL DEFAULT 'desktop',
			connection   VARCHAR(32)     NOT NULL DEFAULT '',
			created_at   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
			session_id   VARCHAR(64)     NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			KEY idx_url      (url(191)),
			KEY idx_created  (created_at),
			KEY idx_device   (device_type),
			KEY idx_page_type (page_type)
		) ENGINE=InnoDB {$charset_collate};";

		// ── AI usage tracking ────────────────────────────────────────────────
		$sql_ai_usage = "CREATE TABLE {$prefix}ai_usage (
			id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			provider        VARCHAR(64)     NOT NULL DEFAULT '',
			model           VARCHAR(64)     NOT NULL DEFAULT '',
			prompt_tokens   INT UNSIGNED    NOT NULL DEFAULT 0,
			completion_tokens INT UNSIGNED  NOT NULL DEFAULT 0,
			total_tokens    INT UNSIGNED    NOT NULL DEFAULT 0,
			response_ms     INT UNSIGNED    NOT NULL DEFAULT 0,
			cache_hit       TINYINT(1)      NOT NULL DEFAULT 0,
			success         TINYINT(1)      NOT NULL DEFAULT 1,
			error_message   VARCHAR(512)    NOT NULL DEFAULT '',
			created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY     (id),
			KEY idx_provider (provider),
			KEY idx_created  (created_at)
		) ENGINE=InnoDB {$charset_collate};";

		// ── Hook execution profiles ──────────────────────────────────────────
		$sql_hooks = "CREATE TABLE {$prefix}hook_profiles (
			id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			snapshot_id   BIGINT UNSIGNED,
			hook_name     VARCHAR(255)    NOT NULL DEFAULT '',
			callback      VARCHAR(512)    NOT NULL DEFAULT '',
			plugin_slug   VARCHAR(128)    NOT NULL DEFAULT '',
			duration_ms   DECIMAL(10,3)  NOT NULL DEFAULT 0.000,
			priority      INT             NOT NULL DEFAULT 10,
			created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY   (id),
			KEY idx_snapshot  (snapshot_id),
			KEY idx_hook_name (hook_name),
			KEY idx_plugin    (plugin_slug)
		) ENGINE=InnoDB {$charset_collate};";

		dbDelta( $sql_snapshots );
		dbDelta( $sql_plugins );
		dbDelta( $sql_queries );
		dbDelta( $sql_assets );
		dbDelta( $sql_vitals );
		dbDelta( $sql_ai_usage );
		dbDelta( $sql_hooks );

		update_option( 'speedlens_db_version', SPEEDLENS_VERSION, false );
	}

	/**
	 * Seed default plugin options so they exist before first settings save.
	 */
	private static function setDefaults(): void {
		$existing = get_option( 'speedlens_settings' );
		if ( false === $existing ) {
			add_option( 'speedlens_settings', [], '', false );
		}
		// Store install timestamp for usage analytics.
		if ( ! get_option( 'speedlens_installed_at' ) ) {
			add_option( 'speedlens_installed_at', current_time( 'mysql' ), '', false );
		}
	}

	/**
	 * Register cron jobs for housekeeping.
	 */
	private static function scheduleEvents(): void {
		if ( ! wp_next_scheduled( 'speedlens_daily_cleanup' ) ) {
			wp_schedule_event( time(), 'daily', 'speedlens_daily_cleanup' );
		}
	}

	/**
	 * Add plugin-specific capabilities to the administrator role.
	 */
	private static function setCapabilities(): void {
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			$admin->add_cap( 'speedlens_view_reports' );
			$admin->add_cap( 'speedlens_manage_settings' );
			$admin->add_cap( 'speedlens_export_data' );
		}
	}
}

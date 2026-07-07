<?php
/**
 * Plugin configuration repository.
 *
 * Centralises all plugin-level defaults and constants so they are never
 * scattered across the codebase.
 *
 * @package SpeedLens\Core
 */

declare(strict_types=1);

namespace SpeedLens\Core;

class Config {

	/** @var array<string, mixed> Default configuration values. */
	private array $defaults = [
		// Sampling.
		'sampling_rate'            => 1.0,   // 100 % by default.
		'rum_sample_rate'          => 0.25,  // 25 % for real-user-monitoring.

		// Thresholds (milliseconds unless noted).
		'slow_query_threshold_ms'  => 200,
		'slow_hook_threshold_ms'   => 50,
		'slow_plugin_threshold_ms' => 500,
		'slow_request_threshold_ms'=> 1000,

		// Storage.
		'telemetry_retention_days' => 30,
		'max_telemetry_rows'       => 50_000,

		// AI.
		'ai_enabled'               => false,
		'ai_provider'              => 'openai',
		'ai_model'                 => 'gpt-4o-mini',
		'ai_temperature'           => 0.3,
		'ai_max_tokens'            => 1024,
		'ai_timeout_seconds'       => 30,
		'ai_cache_duration_hours'  => 24,
		'ai_daily_request_limit'   => 100,
		'ai_monthly_request_limit' => 2_000,

		// UI.
		'dashboard_menu_position'  => 90,
		'enable_dark_mode'         => false,
	];

	/**
	 * Retrieve a config value with optional dot-notation key support.
	 */
	public function get( string $key, mixed $fallback = null ): mixed {
		return $this->defaults[ $key ] ?? $fallback;
	}

	/**
	 * Return all defaults.
	 *
	 * @return array<string, mixed>
	 */
	public function all(): array {
		return $this->defaults;
	}
}

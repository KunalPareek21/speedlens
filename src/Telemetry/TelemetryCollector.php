<?php
/**
 * Central telemetry collector.
 *
 * Must be instantiated as early as possible (muplugins_loaded, priority -9999)
 * to capture the full WordPress bootstrap sequence.
 *
 * Design goals
 *  - Zero external dependencies at collection time.
 *  - Minimal overhead: all work is done in O(1) per event.
 *  - Complete isolation from the rest of the plugin so it survives fatal errors.
 *
 * @package SpeedLens\Telemetry
 */

declare(strict_types=1);

namespace SpeedLens\Telemetry;

class TelemetryCollector {

	private static ?self $instance = null;

	/** High-precision Unix timestamp when collection started (µs). */
	private float $startTime;

	/** Memory at collection start (bytes). */
	private int $startMemory;

	/** @var array<int, array{hook:string,callback:string,plugin:string,start:float,end:float,memory_delta:int}> */
	private array $hookEvents = [];

	/** @var array<int, array{sql:string,duration_ms:float,caller:string,plugin:string,type:string}> */
	private array $queryEvents = [];

	/** @var array<string, array{name:string,slug:string,start:float,end:float,memory_delta:int,queries:int}> */
	private array $pluginProfiles = [];

	/** @var array<string, float> Hook start times keyed by a unique execution ID. */
	private array $hookStarts = [];

	private int $hookEventCounter = 0;

	private function __construct() {}
	private function __clone() {}

	public static function getInstance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Begin telemetry collection.
	 *
	 * Hooks into WordPress's query and action systems to record timing data.
	 */
	public function start(): void {
		$this->startTime   = microtime( true );
		$this->startMemory = memory_get_usage( true );

		// Capture all DB queries via SAVEQUERIES.
		if ( ! defined( 'SAVEQUERIES' ) ) {
			define( 'SAVEQUERIES', true );
		}

		// Instrument every WordPress action/filter for hook profiling.
		add_action( 'all', [ $this, 'onHookStart' ], -PHP_INT_MAX );

		// We use shutdown to harvest the final state.
		add_action( 'shutdown', [ $this, 'onShutdown' ], PHP_INT_MAX );

		// Instrument plugin load times by hooking into plugin_loaded.
		add_action( 'plugin_loaded', [ $this, 'onPluginLoaded' ] );
	}

	/**
	 * Called on every WordPress hook via `add_action('all')`.
	 *
	 * We record the entry time and exit time using a crude but effective
	 * double-hook trick: subsequent hooks with the same tag overwrite our
	 * entry — so we use a unique counter per hook execution.
	 */
	public function onHookStart(): void {
		$hook = current_filter();
		$id   = $hook . '#' . ( ++$this->hookEventCounter );

		$this->hookStarts[ $id ] = microtime( true );

		// Schedule end capture as the very last callback for this hook.
		add_filter(
			$hook,
			function ( $value ) use ( $hook, $id ) {
				$duration_ms = ( microtime( true ) - ( $this->hookStarts[ $id ] ?? microtime( true ) ) ) * 1000;
				unset( $this->hookStarts[ $id ] );

				if ( $duration_ms >= 1.0 ) { // Only store if >= 1ms to reduce noise.
					$this->hookEvents[] = [
						'hook'         => $hook,
						'callback'     => '',  // Filled by plugin profiler.
						'plugin'       => '',
						'duration_ms'  => round( $duration_ms, 3 ),
						'memory_delta' => 0,
					];
				}
				return $value;
			},
			PHP_INT_MAX
		);
	}

	/**
	 * Fired when each plugin file is loaded — capture its individual load time.
	 *
	 * @param string $plugin_file Absolute path to the plugin file.
	 */
	public function onPluginLoaded( string $plugin_file ): void {
		$slug = $this->slugFromFile( $plugin_file );

		$this->pluginProfiles[ $slug ] = [
			'name'         => $this->nameFromFile( $plugin_file ),
			'slug'         => $slug,
			'loaded_at_ms' => ( microtime( true ) - $this->startTime ) * 1000,
			'memory_after' => memory_get_usage( true ),
		];
	}

	/**
	 * Final data harvest at shutdown.
	 */
	public function onShutdown(): void {
		global $wpdb;

		// Collect SAVEQUERIES data.
		if ( ! empty( $wpdb->queries ) && is_array( $wpdb->queries ) ) {
			foreach ( $wpdb->queries as $query ) {
				$sql      = $query[0] ?? '';
				$duration = isset( $query[1] ) ? (float) $query[1] * 1000 : 0.0;
				$caller   = $query[2] ?? '';

				$this->queryEvents[] = [
					'sql'         => $sql,
					'duration_ms' => round( $duration, 3 ),
					'caller'      => $caller,
					'plugin'      => $this->callerToPlugin( $caller ),
					'type'        => $this->queryType( $sql ),
				];
			}
		}

		// Store telemetry in a transient for the current page load.
		// REST API endpoint can pick this up asynchronously.
		$snapshot = [
			'total_time_ms'   => round( ( microtime( true ) - $this->startTime ) * 1000, 3 ),
			'peak_memory'     => memory_get_peak_usage( true ),
			'query_count'     => count( $this->queryEvents ),
			'hook_count'      => count( $this->hookEvents ),
			'hook_events'     => array_slice( $this->hookEvents, 0, 500 ),  // Cap stored events.
			'query_events'    => array_slice( $this->queryEvents, 0, 200 ),
			'plugin_profiles' => $this->pluginProfiles,
			'url'             => isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '',
			'is_admin'        => is_admin(),
			'captured_at'     => gmdate( 'Y-m-d H:i:s' ),
		];

		// Use set_transient with a short TTL so it doesn't clutter the DB.
		// The background persistence worker reads and clears this.
		set_transient( 'speedlens_snapshot_' . getmypid(), $snapshot, 60 );

		/**
		 * Fires when a complete telemetry snapshot is ready.
		 *
		 * @param array $snapshot The collected telemetry data.
		 */
		do_action( 'speedlens_snapshot_ready', $snapshot );
	}

	/** Expose the collected query events for in-request use. */
	public function getQueryEvents(): array {
		return $this->queryEvents;
	}

	/** Expose the collected hook events for in-request use. */
	public function getHookEvents(): array {
		return $this->hookEvents;
	}

	/** Expose plugin profiles. */
	public function getPluginProfiles(): array {
		return $this->pluginProfiles;
	}

	/** Elapsed time in milliseconds since collection started. */
	public function getElapsedMs(): float {
		return ( microtime( true ) - $this->startTime ) * 1000;
	}

	// ─── Private helpers ────────────────────────────────────────────────────

	private function slugFromFile( string $file ): string {
		$parts = explode( DIRECTORY_SEPARATOR, wp_normalize_path( $file ) );
		$idx   = array_search( 'plugins', $parts, true );
		return $idx !== false ? ( $parts[ $idx + 1 ] ?? basename( $file, '.php' ) ) : basename( $file, '.php' );
	}

	private function nameFromFile( string $file ): string {
		// Minimal header read — only first 8 KB.
		$handle = fopen( $file, 'r' );
		if ( ! $handle ) {
			return basename( $file, '.php' );
		}
		$header = fread( $handle, 8192 );
		fclose( $handle );

		if ( preg_match( '/^[ \t\/*#@]*Plugin Name:\s*(.+)$/mi', $header, $m ) ) {
			return trim( $m[1] );
		}
		return basename( $file, '.php' );
	}

	private function callerToPlugin( string $caller ): string {
		if ( preg_match( '|plugins/([^/]+)/|', wp_normalize_path( $caller ), $m ) ) {
			return $m[1];
		}
		return 'wordpress-core';
	}

	private function queryType( string $sql ): string {
		$verb = strtoupper( strtok( ltrim( $sql ), " \t\n\r" ) );
		return in_array( $verb, [ 'SELECT', 'INSERT', 'UPDATE', 'DELETE', 'CREATE', 'DROP', 'ALTER' ], true )
			? $verb
			: 'OTHER';
	}
}

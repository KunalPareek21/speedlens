<?php
/**
 * Frontend Asset Analyzer.
 *
 * Inspects all enqueued scripts and styles at wp_print_scripts/wp_print_styles
 * time and produces a detailed report including:
 *  - render-blocking scripts / styles
 *  - estimated sizes (from HTTP HEAD or filesystem fallback)
 *  - duplicate library detection
 *  - Google Fonts impact
 *  - per-plugin attribution
 *
 * @package SpeedLens\Profiling\Assets
 */

declare(strict_types=1);

namespace SpeedLens\Profiling\Assets;

class AssetAnalyzer {

	/** @var array<string, AssetProfile> */
	private array $scripts = [];

	/** @var array<string, AssetProfile> */
	private array $styles = [];

	/** Known duplicate library fingerprints. */
	private const KNOWN_LIBRARIES = [
		'jquery'       => [ 'jquery', 'jquery-core', 'jquery-migrate' ],
		'lodash'       => [ 'lodash', 'wp-lodash' ],
		'react'        => [ 'react', 'wp-element' ],
		'backbone'     => [ 'backbone', 'wp-backbone' ],
		'underscore'   => [ 'underscore', 'wp-underscore' ],
	];

	/** Patterns that indicate render-blocking behaviour. */
	private const RENDER_BLOCKING_PATTERNS = [
		'/google.*fonts/i',
		'/fonts\.googleapis/i',
		'/fonts\.gstatic/i',
	];

	public function __construct() {}

	/**
	 * Hook into WordPress asset printing to collect data.
	 */
	public function instrument(): void {
		// Scripts: capture after enqueueing, before printing.
		add_action( 'wp_print_scripts', [ $this, 'captureScripts' ], PHP_INT_MAX );
		add_action( 'admin_print_scripts', [ $this, 'captureScripts' ], PHP_INT_MAX );

		// Styles.
		add_action( 'wp_print_styles', [ $this, 'captureStyles' ], PHP_INT_MAX );
		add_action( 'admin_print_styles', [ $this, 'captureStyles' ], PHP_INT_MAX );
	}

	/**
	 * Capture all registered/enqueued scripts.
	 */
	public function captureScripts(): void {
		global $wp_scripts;
		if ( ! $wp_scripts instanceof \WP_Scripts ) {
			return;
		}

		foreach ( $wp_scripts->queue as $handle ) {
			$script = $wp_scripts->registered[ $handle ] ?? null;
			if ( ! $script ) {
				continue;
			}

			$profile             = new AssetProfile();
			$profile->handle     = $handle;
			$profile->src        = $script->src ?? '';
			$profile->type       = 'script';
			$profile->in_footer  = isset( $script->extra['group'] ) && $script->extra['group'] === 1;
			$profile->plugin     = $this->detectPluginFromSrc( $profile->src );
			$profile->size_bytes = $this->estimateSize( $profile->src );
			$profile->deps       = $script->deps ?? [];
			$profile->is_render_blocking = ! $profile->in_footer && $this->isExternalFont( $profile->src );
			$profile->library_group      = $this->detectLibrary( $handle );
			$profile->is_duplicate       = false; // computed in post-process.

			$this->scripts[ $handle ] = $profile;
		}

		$this->detectDuplicates( $this->scripts );
	}

	/**
	 * Capture all registered/enqueued styles.
	 */
	public function captureStyles(): void {
		global $wp_styles;
		if ( ! $wp_styles instanceof \WP_Styles ) {
			return;
		}

		foreach ( $wp_styles->queue as $handle ) {
			$style = $wp_styles->registered[ $handle ] ?? null;
			if ( ! $style ) {
				continue;
			}

			$profile                     = new AssetProfile();
			$profile->handle             = $handle;
			$profile->src                = $style->src ?? '';
			$profile->type               = 'style';
			$profile->plugin             = $this->detectPluginFromSrc( $profile->src );
			$profile->size_bytes         = $this->estimateSize( $profile->src );
			$profile->deps               = $style->deps ?? [];
			$profile->is_render_blocking = $this->isRenderBlocking( $profile->src );
			$profile->media              = $style->args ?? 'all';
			$profile->is_google_font     = (bool) preg_match( '/fonts\.googleapis/i', $profile->src );

			$this->styles[ $handle ] = $profile;
		}
	}

	/**
	 * Get compiled asset report.
	 *
	 * @return array{scripts: array, styles: array, summary: array}
	 */
	public function getReport(): array {
		$total_scripts        = count( $this->scripts );
		$total_styles         = count( $this->styles );
		$render_blocking      = count( array_filter( $this->scripts, fn ( $s ) => $s->is_render_blocking ) )
			                  + count( array_filter( $this->styles, fn ( $s ) => $s->is_render_blocking ) );
		$total_size           = array_sum( array_column( array_values( $this->scripts ), 'size_bytes' ) )
			                  + array_sum( array_column( array_values( $this->styles ), 'size_bytes' ) );
		$google_fonts_count   = count( array_filter( $this->styles, fn ( $s ) => $s->is_google_font ) );
		$duplicate_count      = count( array_filter( $this->scripts, fn ( $s ) => $s->is_duplicate ) );

		return [
			'scripts' => array_map( fn ( $s ) => $s->toArray(), array_values( $this->scripts ) ),
			'styles'  => array_map( fn ( $s ) => $s->toArray(), array_values( $this->styles ) ),
			'summary' => [
				'total_scripts'       => $total_scripts,
				'total_styles'        => $total_styles,
				'render_blocking'     => $render_blocking,
				'total_size_bytes'    => $total_size,
				'google_fonts_count'  => $google_fonts_count,
				'duplicate_libraries' => $duplicate_count,
				'severity'            => $this->computeSeverity( $render_blocking, $total_size, $duplicate_count ),
			],
		];
	}

	// ─── Private helpers ────────────────────────────────────────────────────

	private function detectPluginFromSrc( string $src ): string {
		if ( preg_match( '|plugins/([^/]+)/|', wp_normalize_path( $src ), $m ) ) {
			return $m[1];
		}
		if ( str_contains( $src, '/themes/' ) ) {
			return 'theme';
		}
		if ( str_contains( $src, '/wp-includes/' ) || str_contains( $src, '/wp-admin/' ) ) {
			return 'wordpress-core';
		}
		return 'external';
	}

	private function estimateSize( string $src ): int {
		if ( empty( $src ) ) {
			return 0;
		}
		// Convert URL to absolute filesystem path.
		$abspath = str_replace(
			[ site_url(), home_url() ],
			[ ABSPATH, ABSPATH ],
			$src
		);
		$abspath = strtok( $abspath, '?' ); // Strip query string.

		if ( is_file( $abspath ) ) {
			return (int) filesize( $abspath );
		}
		return 0;
	}

	private function isRenderBlocking( string $src ): bool {
		foreach ( self::RENDER_BLOCKING_PATTERNS as $pattern ) {
			if ( preg_match( $pattern, $src ) ) {
				return true;
			}
		}
		return false;
	}

	private function isExternalFont( string $src ): bool {
		return (bool) preg_match( '/fonts\.(googleapis|gstatic)/i', $src );
	}

	private function detectLibrary( string $handle ): string {
		foreach ( self::KNOWN_LIBRARIES as $library => $handles ) {
			if ( in_array( $handle, $handles, true ) ) {
				return $library;
			}
		}
		return '';
	}

	/**
	 * Mark duplicate library handles within the same library group.
	 *
	 * @param array<string, AssetProfile> $profiles
	 */
	private function detectDuplicates( array &$profiles ): void {
		$seen_libraries = [];
		foreach ( $profiles as &$profile ) {
			if ( empty( $profile->library_group ) ) {
				continue;
			}
			if ( isset( $seen_libraries[ $profile->library_group ] ) ) {
				$profile->is_duplicate = true;
			} else {
				$seen_libraries[ $profile->library_group ] = true;
			}
		}
	}

	private function computeSeverity( int $render_blocking, int $total_size, int $duplicates ): string {
		if ( $render_blocking >= 3 || $total_size > 2_000_000 || $duplicates >= 2 ) {
			return 'critical';
		}
		if ( $render_blocking >= 1 || $total_size > 1_000_000 || $duplicates >= 1 ) {
			return 'warn';
		}
		return 'ok';
	}
}

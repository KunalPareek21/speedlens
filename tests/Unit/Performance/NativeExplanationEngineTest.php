<?php
/**
 * Unit tests for the NativeExplanationEngine.
 *
 * @package SpeedLens\Tests\Unit\Performance
 */

declare(strict_types=1);

namespace SpeedLens\Tests\Unit\Performance;

use PHPUnit\Framework\TestCase;
use SpeedLens\Performance\Engine\NativeExplanationEngine;

class NativeExplanationEngineTest extends TestCase {

	private NativeExplanationEngine $engine;

	protected function setUp(): void {
		$this->engine = new NativeExplanationEngine();
	}

	public function test_healthy_site_returns_no_issues(): void {
		$data = [
			'total_time_ms'   => 300,
			'peak_memory'     => 50_000_000, // 50 MB
			'query_count'     => 15,
			'plugin_profiles' => [],
			'slow_queries'    => [],
			'assets'          => [ 'summary' => [ 'render_blocking' => 0, 'total_size_bytes' => 200_000 ] ],
		];

		$result = $this->engine->explain( $data );
		$this->assertStringContainsString( 'Healthy', $result );
	}

	public function test_slow_total_time_triggers_critical_finding(): void {
		$data = [
			'total_time_ms'   => 3000, // > 2000ms threshold
			'peak_memory'     => 50_000_000,
			'query_count'     => 10,
			'plugin_profiles' => [],
			'slow_queries'    => [],
			'assets'          => [ 'summary' => [] ],
		];

		$result = $this->engine->explain( $data );
		$this->assertStringContainsString( '3,000 ms', $result );
	}

	public function test_high_query_count_triggers_warning(): void {
		$data = [
			'total_time_ms'   => 500,
			'peak_memory'     => 50_000_000,
			'query_count'     => 75, // > 50 threshold
			'plugin_profiles' => [],
			'slow_queries'    => [],
			'assets'          => [ 'summary' => [] ],
		];

		$result = $this->engine->explain( $data );
		$this->assertStringContainsString( '75', $result );
		$this->assertStringContainsString( 'database queries', $result );
	}

	public function test_render_blocking_triggers_critical_finding(): void {
		$data = [
			'total_time_ms'   => 500,
			'peak_memory'     => 50_000_000,
			'query_count'     => 10,
			'plugin_profiles' => [],
			'slow_queries'    => [],
			'assets'          => [
				'summary' => [
					'render_blocking' => 3,
					'total_size_bytes' => 200_000,
				],
			],
		];

		$result = $this->engine->explain( $data );
		$this->assertStringContainsString( 'render-blocking', strtolower( $result ) );
	}

	public function test_slow_plugin_generates_recommendation(): void {
		$data = [
			'total_time_ms'   => 500,
			'peak_memory'     => 50_000_000,
			'query_count'     => 10,
			'plugin_profiles' => [
				[
					'slug'            => 'woocommerce',
					'name'            => 'WooCommerce',
					'total_impact_ms' => 600, // > 500ms critical threshold
					'query_count'     => 45,
				],
			],
			'slow_queries'    => [],
			'assets'          => [ 'summary' => [] ],
		];

		$recommendations = $this->engine->getRecommendations( $data );
		$this->assertNotEmpty( $recommendations );
		$this->assertSame( 'high', $recommendations[0]['priority'] );
	}

	public function test_explanation_never_contains_fake_data(): void {
		// Ensure engine only references actual values from input data.
		$data = [
			'total_time_ms'   => 1500,
			'peak_memory'     => 80_000_000,
			'query_count'     => 40,
			'plugin_profiles' => [],
			'slow_queries'    => [],
			'assets'          => [ 'summary' => [] ],
		];

		$result = $this->engine->explain( $data );

		// Should NOT contain made-up plugin names or metrics.
		$this->assertStringNotContainsString( 'Lorem', $result );
		$this->assertStringNotContainsString( 'example-plugin', $result );
	}
}

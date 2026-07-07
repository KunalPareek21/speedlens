<?php
declare(strict_types=1);

namespace SpeedLens\API\Controllers;

use WP_REST_Request;
use WP_REST_Response;
use SpeedLens\Profiling\Plugin\PluginProfiler;

class PluginProfilerController {

	public function __construct( private readonly PluginProfiler $profiler ) {}

	public function index( WP_REST_Request $request ): WP_REST_Response {
		return new WP_REST_Response(
			[
				'plugins'    => $this->profiler->toArray(),
				'total'      => count( $this->profiler->getProfiles() ),
				'generated_at' => current_time( 'c' ),
			],
			200
		);
	}

	public function show( WP_REST_Request $request ): WP_REST_Response {
		$slug    = sanitize_text_field( (string) $request->get_param( 'slug' ) );
		$profile = null;
		foreach ( $this->profiler->getProfiles() as $p ) {
			if ( $p->slug === $slug ) {
				$profile = $p;
				break;
			}
		}
		if ( ! $profile ) {
			return new WP_REST_Response( [ 'message' => __( 'Plugin profile not found.', 'speedlens' ) ], 404 );
		}
		return new WP_REST_Response( $profile->toArray(), 200 );
	}
}

<?php
declare(strict_types=1);

namespace SpeedLens\API\Controllers;

use WP_REST_Request;
use WP_REST_Response;
use SpeedLens\Profiling\Assets\AssetAnalyzer;

class AssetController {

	public function __construct( private readonly AssetAnalyzer $analyzer ) {}

	public function index( WP_REST_Request $request ): WP_REST_Response {
		return new WP_REST_Response( $this->analyzer->getReport(), 200 );
	}
}

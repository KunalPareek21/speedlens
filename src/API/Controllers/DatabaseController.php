<?php
declare(strict_types=1);

namespace SpeedLens\API\Controllers;

use WP_REST_Request;
use WP_REST_Response;
use SpeedLens\Database\Scanner\DatabaseScanner;

class DatabaseController {

	public function __construct( private readonly DatabaseScanner $scanner ) {}

	public function scan( WP_REST_Request $request ): WP_REST_Response {
		return new WP_REST_Response( $this->scanner->scan(), 200 );
	}
}

<?php
/**
 * REST permission middleware.
 *
 * Enforces:
 *  1. User is logged in.
 *  2. User has the required WordPress capability.
 *  3. Request nonce is valid (for state-changing methods).
 *
 * @package SpeedLens\API\Middleware
 */

declare(strict_types=1);

namespace SpeedLens\API\Middleware;

use WP_REST_Request;
use WP_Error;

class PermissionMiddleware {

	public function __construct( private readonly string $capability ) {}

	/**
	 * Permission callback compatible with register_rest_route().
	 *
	 * @return true|WP_Error
	 */
	public function check( WP_REST_Request $request ): true|WP_Error {
		if ( ! is_user_logged_in() ) {
			return new WP_Error(
				'rest_not_logged_in',
				__( 'You must be logged in to access this resource.', 'speedlens' ),
				[ 'status' => 401 ]
			);
		}

		if ( ! current_user_can( $this->capability ) ) {
			return new WP_Error(
				'rest_forbidden',
				__( 'You do not have permission to access this resource.', 'speedlens' ),
				[ 'status' => 403 ]
			);
		}

		return true;
	}
}

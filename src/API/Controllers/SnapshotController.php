<?php
declare(strict_types=1);

namespace SpeedLens\API\Controllers;

use WP_REST_Request;
use WP_REST_Response;

class SnapshotController {

	public function index( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$page     = max( 1, (int) $request->get_param( 'page' ) );
		$per_page = min( 100, max( 1, (int) ( $request->get_param( 'per_page' ) ?? 20 ) ) );
		$offset   = ( $page - 1 ) * $per_page;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}speedlens_snapshots
				 ORDER BY created_at DESC LIMIT %d OFFSET %d",
				$per_page,
				$offset
			),
			ARRAY_A
		);

		$total = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->prefix}speedlens_snapshots"
		);

		return new WP_REST_Response(
			[
				'data'       => $rows ?? [],
				'total'      => $total,
				'page'       => $page,
				'per_page'   => $per_page,
				'total_pages'=> (int) ceil( $total / $per_page ),
			],
			200
		);
	}

	public function show( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$id = (int) $request->get_param( 'id' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$row = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$wpdb->prefix}speedlens_snapshots WHERE id = %d", $id ),
			ARRAY_A
		);

		if ( ! $row ) {
			return new WP_REST_Response( [ 'message' => __( 'Snapshot not found.', 'speedlens' ) ], 404 );
		}

		return new WP_REST_Response( $row, 200 );
	}

	public function indexArgs(): array {
		return [
			'page'     => [ 'type' => 'integer', 'default' => 1, 'minimum' => 1 ],
			'per_page' => [ 'type' => 'integer', 'default' => 20, 'minimum' => 1, 'maximum' => 100 ],
		];
	}
}

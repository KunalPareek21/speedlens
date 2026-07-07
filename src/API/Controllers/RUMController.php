<?php
/**
 * Real User Monitoring (RUM) data ingest endpoint.
 *
 * This is a PUBLIC endpoint (any visitor can POST to it).
 * Security enforced by:
 *  - Nonce verification (WordPress nonce sent from the frontend JS)
 *  - Strict input validation and sanitisation
 *  - Rate limiting via transient-based IP bucket
 *  - Data capped to prevent flooding
 *
 * @package SpeedLens\API\Controllers
 */

declare(strict_types=1);

namespace SpeedLens\API\Controllers;

use WP_REST_Request;
use WP_REST_Response;

class RUMController {

	private const MAX_PER_SESSION_PER_HOUR = 20;

	/**
	 * POST /rum/collect
	 *
	 * Accepts Core Web Vitals and navigation timing from the browser.
	 */
	public function collect( WP_REST_Request $request ): WP_REST_Response {
		// Nonce verification for the public endpoint.
		$nonce = $request->get_header( 'X-SpeedLens-Nonce' );
		if ( ! wp_verify_nonce( $nonce, 'speedlens_rum' ) ) {
			return new WP_REST_Response( [ 'message' => 'Invalid nonce.' ], 403 );
		}

		// Rate limit per IP.
		$ip_key = 'speedlens_rum_' . md5( $this->getClientIp() );
		$count  = (int) get_transient( $ip_key );
		if ( $count >= self::MAX_PER_SESSION_PER_HOUR ) {
			return new WP_REST_Response( [ 'message' => 'Rate limit exceeded.' ], 429 );
		}
		set_transient( $ip_key, $count + 1, HOUR_IN_SECONDS );

		// Validate and persist.
		$data = $request->get_json_params();
		if ( ! is_array( $data ) ) {
			return new WP_REST_Response( [ 'message' => 'Invalid payload.' ], 400 );
		}

		$this->persistVitals( $data );

		return new WP_REST_Response( [ 'received' => true ], 202 );
	}

	public function collectArgs(): array {
		return [];
	}

	private function persistVitals( array $data ): void {
		global $wpdb;

		$row = [
			'url'         => isset( $data['url'] ) ? esc_url_raw( (string) $data['url'] ) : '',
			'page_type'   => sanitize_text_field( (string) ( $data['page_type'] ?? '' ) ),
			'lcp'         => isset( $data['lcp']  ) ? (float) $data['lcp']  : null,
			'fid'         => isset( $data['fid']  ) ? (float) $data['fid']  : null,
			'cls'         => isset( $data['cls']  ) ? (float) $data['cls']  : null,
			'inp'         => isset( $data['inp']  ) ? (float) $data['inp']  : null,
			'fcp'         => isset( $data['fcp']  ) ? (float) $data['fcp']  : null,
			'ttfb'        => isset( $data['ttfb'] ) ? (float) $data['ttfb'] : null,
			'device_type' => sanitize_text_field( (string) ( $data['device_type'] ?? 'desktop' ) ),
			'connection'  => sanitize_text_field( (string) ( $data['connection']  ?? '' ) ),
			'session_id'  => sanitize_text_field( (string) ( $data['session_id']  ?? '' ) ),
			'created_at'  => current_time( 'mysql', true ),
		];

		// Clamp device_type.
		if ( ! in_array( $row['device_type'], [ 'desktop', 'mobile', 'tablet' ], true ) ) {
			$row['device_type'] = 'desktop';
		}

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpdb->prefix . 'speedlens_web_vitals',
			$row
		);
	}

	private function getClientIp(): string {
		// Never trust X-Forwarded-For directly; server-set header only.
		return isset( $_SERVER['REMOTE_ADDR'] )
			? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) )
			: '0.0.0.0';
	}
}

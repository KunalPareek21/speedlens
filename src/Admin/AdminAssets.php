<?php
/**
 * Admin asset enqueuing.
 *
 * Loads the SpeedLens admin CSS and JS only on SpeedLens pages.
 * No React bundle, no Vite manifest, no framework dependency.
 *
 * @package SpeedLens\Admin
 */

declare(strict_types=1);

namespace SpeedLens\Admin;

use SpeedLens\Core\Settings;

class AdminAssets {

	public function __construct( private readonly Settings $settings ) {}

	/**
	 * Enqueue assets on SpeedLens admin pages only.
	 *
	 * @param string $hook_suffix The current admin page hook suffix.
	 */
	public function enqueue( string $hook_suffix ): void {
		if ( ! $this->isSpeedLensPage( $hook_suffix ) ) {
			return;
		}

		// ── Admin CSS ─────────────────────────────────────────────────────────
		wp_enqueue_style(
			'speedlens-admin',
			SPEEDLENS_ASSETS_URL . 'css/admin.css',
			array( 'dashicons' ),
			SPEEDLENS_VERSION
		);

		// ── Admin JS ──────────────────────────────────────────────────────────
		wp_enqueue_script(
			'speedlens-admin',
			SPEEDLENS_ASSETS_URL . 'js/admin.js',
			array(),
			SPEEDLENS_VERSION,
			true
		);

		// ── Waterfall canvas renderer ─────────────────────────────────────────
		wp_enqueue_script(
			'speedlens-waterfall',
			SPEEDLENS_ASSETS_URL . 'js/waterfall.js',
			array( 'speedlens-admin' ),
			SPEEDLENS_VERSION,
			true
		);

		// ── Localised data — NO API keys ─────────────────────────────────────
		wp_localize_script(
			'speedlens-admin',
			'speedlensData',
			array(
				'restBase'    => esc_url_raw( rest_url( 'speedlens/v1' ) ),
				'nonce'       => wp_create_nonce( 'wp_rest' ),
				'rumNonce'    => wp_create_nonce( 'speedlens_rum' ),
				'pluginUrl'   => SPEEDLENS_PLUGIN_URL,
				'adminUrl'    => admin_url( 'admin.php' ),
				'version'     => SPEEDLENS_VERSION,
				'currentUser' => array(
					'id'        => get_current_user_id(),
					'canManage' => current_user_can( 'speedlens_manage_settings' ),
				),
				'aiEnabled'   => (bool) $this->settings->get( 'ai_enabled', false ),
				'isDebug'     => defined( 'WP_DEBUG' ) && WP_DEBUG,
			)
		);
	}

	/**
	 * Detect if the current admin page belongs to SpeedLens.
	 *
	 * @param string $hook_suffix WordPress admin page hook suffix.
	 */
	private function isSpeedLensPage( string $hook_suffix ): bool {
		return str_contains( $hook_suffix, Dashboard::MENU_SLUG );
	}
}

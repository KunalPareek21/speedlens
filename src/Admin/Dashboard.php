<?php
/**
 * Admin dashboard menu registration and page dispatch.
 *
 * Registers the SpeedLens admin menu and routes each submenu page
 * to a PHP template. No React, no SPA, no hash routing.
 *
 * @package SpeedLens\Admin
 */

declare(strict_types=1);

namespace SpeedLens\Admin;

use SpeedLens\Core\Settings;

class Dashboard {

	/** Top-level menu slug. */
	public const MENU_SLUG = 'speedlens';

	/** @var array<string, string> Map of submenu slug => page title. */
	private array $pages = array(
		'overview'   => 'Overview',
		'plugins'    => 'Plugin Profiler',
		'assets'     => 'Frontend Assets',
		'vitals'     => 'Core Web Vitals',
		'database'   => 'Database',
		'waterfall'  => 'Waterfall',
		'monitoring' => 'Monitoring',
		'insights'   => 'Insights',
		'reports'    => 'Reports',
		'logs'       => 'Logs',
		'settings'   => 'Settings',
	);

	public function __construct( private readonly Settings $settings ) {}

	/**
	 * Register all admin menu pages.
	 */
	public function registerMenus(): void {
		add_menu_page(
			__( 'SpeedLens', 'speedlens' ),
			__( 'SpeedLens', 'speedlens' ),
			'speedlens_view_reports',
			self::MENU_SLUG,
			array( $this, 'renderPage' ),
			$this->getMenuIcon(),
			(int) get_option( 'speedlens_menu_position', 90 )
		);

		foreach ( $this->pages as $slug => $title ) {
			$callback = 'overview' === $slug
				? array( $this, 'renderPage' )
				: array( $this, 'renderPage' );

			add_submenu_page(
				self::MENU_SLUG,
				// translators: %s is the page title.
				sprintf( __( '%s — SpeedLens', 'speedlens' ), __( $title, 'speedlens' ) ),
				__( $title, 'speedlens' ),
				'speedlens_view_reports',
				self::MENU_SLUG . '-' . $slug,
				$callback
			);
		}

		// Remove the duplicate auto-created top-level entry from submenu.
		remove_submenu_page( self::MENU_SLUG, self::MENU_SLUG );
	}

	/**
	 * Main render callback — dispatches to the correct template.
	 */
	public function renderPage(): void {
		if ( ! current_user_can( 'speedlens_view_reports' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'speedlens' ) );
		}

		$current_page = $this->getCurrentPage();
		$template     = SPEEDLENS_PLUGIN_DIR . 'templates/admin/' . $current_page . '.php';

		if ( ! file_exists( $template ) ) {
			$template = SPEEDLENS_PLUGIN_DIR . 'templates/admin/overview.php';
		}

		$this->renderLayout( $template, $current_page );
	}

	/**
	 * Render the admin layout shell wrapping a page template.
	 *
	 * @param string $template     Absolute path to the page template.
	 * @param string $current_page Current page slug.
	 */
	private function renderLayout( string $template, string $current_page ): void {
		$nonce        = wp_create_nonce( 'wp_rest' );
		$rest_base    = esc_url( rest_url( 'speedlens/v1' ) );
		$settings     = $this->settings->all();
		$can_manage   = current_user_can( 'speedlens_manage_settings' );
		$ai_enabled   = ! empty( $settings['ai_enabled'] );
		$pages        = $this->pages;
		$plugin_url   = SPEEDLENS_PLUGIN_URL;

		include SPEEDLENS_PLUGIN_DIR . 'templates/admin/layout.php';
	}

	/**
	 * Detect the current page from the URL parameter.
	 */
	public function getCurrentPage(): string {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$slug = str_replace( self::MENU_SLUG . '-', '', $page );
		return array_key_exists( $slug, $this->pages ) ? $slug : 'overview';
	}

	/**
	 * Return an inline SVG data URI for the menu icon (speedometer).
	 */
	private function getMenuIcon(): string {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>';
		return 'data:image/svg+xml;base64,' . base64_encode( $svg );
	}
}

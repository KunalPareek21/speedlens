<?php
/**
 * Admin layout shell.
 *
 * All SpeedLens admin pages are wrapped in this layout.
 *
 * @package SpeedLens
 * @var string $nonce
 * @var string $rest_base
 * @var array  $settings
 * @var bool   $can_manage
 * @var bool   $ai_enabled
 * @var array  $pages
 * @var string $current_page
 * @var string $plugin_url
 * @var string $template
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="speedlens-wrap"
	data-nonce="<?php echo esc_attr( $nonce ); ?>"
	data-rest="<?php echo esc_url( $rest_base ); ?>"
	data-sl-page="<?php echo esc_attr( $current_page ); ?>">

	<div class="sl-sidebar">
		<div class="sl-sidebar-brand">
			<svg class="sl-logo" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
			<span class="sl-logo-text">SpeedLens</span>
		</div>

		<nav class="sl-nav" role="navigation" aria-label="<?php esc_attr_e( 'SpeedLens navigation', 'speedlens' ); ?>">
			<?php
			$nav_items = array(
				'overview'   => array( 'label' => __( 'Overview', 'speedlens' ),        'icon' => 'dashicons-dashboard' ),
				'plugins'    => array( 'label' => __( 'Plugin Profiler', 'speedlens' ),  'icon' => 'dashicons-plugins-checked' ),
				'assets'     => array( 'label' => __( 'Frontend Assets', 'speedlens' ),  'icon' => 'dashicons-media-code' ),
				'vitals'     => array( 'label' => __( 'Core Web Vitals', 'speedlens' ),  'icon' => 'dashicons-chart-area' ),
				'database'   => array( 'label' => __( 'Database', 'speedlens' ),         'icon' => 'dashicons-database' ),
				'waterfall'  => array( 'label' => __( 'Waterfall', 'speedlens' ),        'icon' => 'dashicons-chart-bar' ),
				'monitoring' => array( 'label' => __( 'Monitoring', 'speedlens' ),       'icon' => 'dashicons-visibility' ),
				'insights'   => array( 'label' => __( 'Insights', 'speedlens' ),         'icon' => 'dashicons-lightbulb' ),
				'reports'    => array( 'label' => __( 'Reports', 'speedlens' ),          'icon' => 'dashicons-media-spreadsheet' ),
				'logs'       => array( 'label' => __( 'Logs', 'speedlens' ),             'icon' => 'dashicons-list-view' ),
				'settings'   => array( 'label' => __( 'Settings', 'speedlens' ),         'icon' => 'dashicons-admin-settings' ),
			);

			foreach ( $nav_items as $slug => $item ) {
				$page_slug = 'speedlens-' . $slug;
				$href      = add_query_arg( 'page', $page_slug, admin_url( 'admin.php' ) );
				$active    = $current_page === $slug ? ' sl-nav-item--active' : '';
				?>
				<a href="<?php echo esc_url( $href ); ?>" class="sl-nav-item<?php echo esc_attr( $active ); ?>" aria-current="<?php echo $current_page === $slug ? 'page' : 'false'; ?>">
					<span class="dashicons <?php echo esc_attr( $item['icon'] ); ?>" aria-hidden="true"></span>
					<span class="sl-nav-label"><?php echo esc_html( $item['label'] ); ?></span>
				</a>
				<?php
			}
			?>
		</nav>

		<div class="sl-sidebar-footer">
			<span class="sl-version">v<?php echo esc_html( SPEEDLENS_VERSION ); ?></span>
		</div>
	</div>

	<div class="sl-main">
		<div class="sl-content">
			<?php include $template; ?>
		</div>
	</div>

</div>
<?php

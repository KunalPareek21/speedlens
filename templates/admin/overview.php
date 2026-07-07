<?php
/**
 * Overview dashboard page.
 *
 * @package SpeedLens
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="sl-page sl-page--overview" id="sl-overview">

	<div class="sl-page-header">
		<h1 class="sl-page-title"><?php esc_html_e( 'Performance Overview', 'speedlens' ); ?></h1>
		<p class="sl-page-desc"><?php esc_html_e( 'Real-time performance data from server-side instrumentation and real user monitoring.', 'speedlens' ); ?></p>
		<button class="sl-btn sl-btn--primary sl-btn--refresh" data-action="refresh-overview" aria-label="<?php esc_attr_e( 'Refresh data', 'speedlens' ); ?>">
			<span class="dashicons dashicons-update" aria-hidden="true"></span>
			<?php esc_html_e( 'Refresh', 'speedlens' ); ?>
		</button>
	</div>

	<div class="sl-metric-grid" id="sl-metric-grid" aria-live="polite" aria-label="<?php esc_attr_e( 'Performance metrics', 'speedlens' ); ?>">
		<div class="sl-metric-card sl-loading" data-metric="load_time">
			<div class="sl-metric-label"><?php esc_html_e( 'Avg Load Time', 'speedlens' ); ?></div>
			<div class="sl-metric-value sl-metric-value--placeholder">—</div>
			<div class="sl-metric-unit">ms</div>
		</div>
		<div class="sl-metric-card sl-loading" data-metric="query_count">
			<div class="sl-metric-label"><?php esc_html_e( 'Avg Queries', 'speedlens' ); ?></div>
			<div class="sl-metric-value sl-metric-value--placeholder">—</div>
			<div class="sl-metric-unit"><?php esc_html_e( 'per request', 'speedlens' ); ?></div>
		</div>
		<div class="sl-metric-card sl-loading" data-metric="memory">
			<div class="sl-metric-label"><?php esc_html_e( 'Peak Memory', 'speedlens' ); ?></div>
			<div class="sl-metric-value sl-metric-value--placeholder">—</div>
			<div class="sl-metric-unit">MB</div>
		</div>
		<div class="sl-metric-card sl-loading" data-metric="snapshots">
			<div class="sl-metric-label"><?php esc_html_e( 'Snapshots (30d)', 'speedlens' ); ?></div>
			<div class="sl-metric-value sl-metric-value--placeholder">—</div>
			<div class="sl-metric-unit"><?php esc_html_e( 'captured', 'speedlens' ); ?></div>
		</div>
	</div>

	<div class="sl-panel-grid sl-panel-grid--2col">

		<section class="sl-panel" aria-labelledby="sl-top-plugins-title">
			<div class="sl-panel-header">
				<h2 class="sl-panel-title" id="sl-top-plugins-title"><?php esc_html_e( 'Slowest Plugins', 'speedlens' ); ?></h2>
				<a href="<?php echo esc_url( add_query_arg( 'page', 'speedlens-plugins', admin_url( 'admin.php' ) ) ); ?>" class="sl-panel-link"><?php esc_html_e( 'View all', 'speedlens' ); ?></a>
			</div>
			<div class="sl-panel-body" id="sl-top-plugins" aria-live="polite">
				<div class="sl-skeleton-list">
					<div class="sl-skeleton-row"></div>
					<div class="sl-skeleton-row"></div>
					<div class="sl-skeleton-row"></div>
				</div>
			</div>
		</section>

		<section class="sl-panel" aria-labelledby="sl-issues-title">
			<div class="sl-panel-header">
				<h2 class="sl-panel-title" id="sl-issues-title"><?php esc_html_e( 'Detected Issues', 'speedlens' ); ?></h2>
			</div>
			<div class="sl-panel-body" id="sl-issues-list" aria-live="polite">
				<div class="sl-skeleton-list">
					<div class="sl-skeleton-row"></div>
					<div class="sl-skeleton-row"></div>
				</div>
			</div>
		</section>

	</div>

	<section class="sl-panel sl-panel--full" aria-labelledby="sl-vitals-title">
		<div class="sl-panel-header">
			<h2 class="sl-panel-title" id="sl-vitals-title"><?php esc_html_e( 'Core Web Vitals (30-day avg)', 'speedlens' ); ?></h2>
			<a href="<?php echo esc_url( add_query_arg( 'page', 'speedlens-vitals', admin_url( 'admin.php' ) ) ); ?>" class="sl-panel-link"><?php esc_html_e( 'Details', 'speedlens' ); ?></a>
		</div>
		<div class="sl-panel-body" id="sl-vitals-summary" aria-live="polite">
			<div class="sl-vitals-row" id="sl-vitals-row">
				<?php
				$vitals = array( 'LCP', 'CLS', 'INP', 'FCP', 'TTFB' );
				foreach ( $vitals as $v ) :
				?>
				<div class="sl-vital-chip sl-loading" data-vital="<?php echo esc_attr( strtolower( $v ) ); ?>">
					<span class="sl-vital-name"><?php echo esc_html( $v ); ?></span>
					<span class="sl-vital-value">—</span>
				</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<div class="sl-system-info" id="sl-system-info">
		<div class="sl-panel-body">
			<span class="sl-info-item">
				<strong><?php esc_html_e( 'PHP:', 'speedlens' ); ?></strong>
				<?php echo esc_html( PHP_VERSION ); ?>
			</span>
			<span class="sl-info-item">
				<strong><?php esc_html_e( 'WordPress:', 'speedlens' ); ?></strong>
				<?php echo esc_html( get_bloginfo( 'version' ) ); ?>
			</span>
			<span class="sl-info-item">
				<strong><?php esc_html_e( 'Active Plugins:', 'speedlens' ); ?></strong>
				<?php echo (int) count( get_option( 'active_plugins', array() ) ); ?>
			</span>
			<span class="sl-info-item">
				<strong><?php esc_html_e( 'Memory Limit:', 'speedlens' ); ?></strong>
				<?php echo esc_html( ini_get( 'memory_limit' ) ); ?>
			</span>
		</div>
	</div>

</div>

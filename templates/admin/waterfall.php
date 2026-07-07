<?php
/**
 * Waterfall Timeline page template.
 *
 * @package SpeedLens
 * @var string $nonce
 * @var string $rest_base
 * @var array  $settings
 * @var bool   $can_manage
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="sl-page sl-page--waterfall" id="sl-waterfall">

	<div class="sl-page-header">
		<div>
			<h1><?php esc_html_e( 'Waterfall', 'speedlens' ); ?></h1>
			<p class="sl-page-subtitle"><?php esc_html_e( 'Plugin execution timeline from the most recent profiled page load.', 'speedlens' ); ?></p>
		</div>
		<button type="button" class="sl-btn sl-btn--primary" data-action="refresh-waterfall">
			<span class="dashicons dashicons-update" aria-hidden="true"></span>
			<?php esc_html_e( 'Refresh', 'speedlens' ); ?>
		</button>
	</div>

	<!-- Legend -->
	<div class="sl-panel">
		<div class="sl-panel-header">
			<h2 class="sl-panel-title"><?php esc_html_e( 'Plugin Execution Timeline', 'speedlens' ); ?></h2>
			<div class="sl-waterfall-legend-inline">
				<span class="sl-legend-item">
					<span class="sl-legend-dot sl-legend-dot--ok" aria-hidden="true"></span>
					<?php esc_html_e( 'Good (&lt;50ms)', 'speedlens' ); ?>
				</span>
				<span class="sl-legend-item">
					<span class="sl-legend-dot sl-legend-dot--warn" aria-hidden="true"></span>
					<?php esc_html_e( 'Warning (50–200ms)', 'speedlens' ); ?>
				</span>
				<span class="sl-legend-item">
					<span class="sl-legend-dot sl-legend-dot--critical" aria-hidden="true"></span>
					<?php esc_html_e( 'Critical (&gt;200ms)', 'speedlens' ); ?>
				</span>
			</div>
		</div>
		<div class="sl-panel-body">
			<div
				id="sl-waterfall-container"
				class="sl-waterfall-wrap"
				aria-label="<?php esc_attr_e( 'Plugin execution waterfall', 'speedlens' ); ?>"
				aria-live="polite">
				<div class="sl-spinner" role="status" aria-label="<?php esc_attr_e( 'Loading waterfall…', 'speedlens' ); ?>"></div>
			</div>
			<div id="sl-waterfall-empty" class="sl-empty-state" hidden>
				<span class="dashicons dashicons-chart-bar" aria-hidden="true"></span>
				<p><?php esc_html_e( 'No profiling data yet. Visit a page on your site to generate plugin timing data.', 'speedlens' ); ?></p>
			</div>
		</div>
	</div>

	<!-- Info note -->
	<div class="sl-notice sl-notice--info">
		<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
		<?php esc_html_e( 'Profiling data is captured automatically by the SpeedLens telemetry collector. Data refreshes with each new page load on your site.', 'speedlens' ); ?>
	</div>

</div>

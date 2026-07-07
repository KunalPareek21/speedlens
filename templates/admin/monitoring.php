<?php
/**
 * Real User Monitoring (Monitoring) page template.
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

$vitals = array(
	'lcp'  => __( 'LCP',  'speedlens' ),
	'cls'  => __( 'CLS',  'speedlens' ),
	'inp'  => __( 'INP',  'speedlens' ),
	'fcp'  => __( 'FCP',  'speedlens' ),
	'ttfb' => __( 'TTFB', 'speedlens' ),
);
?>
<div class="sl-page sl-page--monitoring" id="sl-monitoring">

	<div class="sl-page-header">
		<div>
			<h1><?php esc_html_e( 'Real User Monitoring', 'speedlens' ); ?></h1>
			<p class="sl-page-subtitle"><?php esc_html_e( 'Performance data collected passively from real visitor sessions.', 'speedlens' ); ?></p>
		</div>
	</div>

	<!-- No data notice -->
	<div id="sl-rum-notice" class="sl-notice sl-notice--info" hidden>
		<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
		<?php esc_html_e( 'No RUM data collected yet. The collector runs automatically on the frontend. Visit a few pages on your site, then return here.', 'speedlens' ); ?>
	</div>

	<!-- Device filter -->
	<div class="sl-controls-bar">
		<div class="sl-device-tabs" role="group" aria-label="<?php esc_attr_e( 'Filter by device', 'speedlens' ); ?>">
			<button type="button" class="sl-device-btn sl-device-btn--active" data-device="all"><?php esc_html_e( 'All', 'speedlens' ); ?></button>
			<button type="button" class="sl-device-btn" data-device="desktop"><?php esc_html_e( 'Desktop', 'speedlens' ); ?></button>
			<button type="button" class="sl-device-btn" data-device="mobile"><?php esc_html_e( 'Mobile', 'speedlens' ); ?></button>
			<button type="button" class="sl-device-btn" data-device="tablet"><?php esc_html_e( 'Tablet', 'speedlens' ); ?></button>
		</div>
		<span id="sl-rum-date-range" class="sl-text-muted" aria-live="polite"></span>
	</div>

	<!-- Vital Chips -->
	<div class="sl-vital-chips" aria-label="<?php esc_attr_e( 'Vital summary from real user sessions', 'speedlens' ); ?>">
		<?php foreach ( $vitals as $key => $label ) : ?>
		<div class="sl-vital-chip sl-loading" data-vital="<?php echo esc_attr( $key ); ?>">
			<div class="sl-vital-name"><?php echo esc_html( $label ); ?></div>
			<div class="sl-vital-value" aria-live="polite">—</div>
			<div class="sl-vital-badge" aria-live="polite">—</div>
		</div>
		<?php endforeach; ?>
	</div>

	<!-- Two-column: Trend + Device Breakdown -->
	<div class="sl-two-col">

		<!-- Trend Chart -->
		<div class="sl-panel">
			<div class="sl-panel-header">
				<h2 class="sl-panel-title"><?php esc_html_e( 'LCP Trend', 'speedlens' ); ?></h2>
				<span id="sl-rum-sample-count" class="sl-text-muted" aria-live="polite"></span>
			</div>
			<div class="sl-panel-body">
				<div class="sl-chart-wrap">
					<canvas id="sl-rum-chart" class="sl-chart-canvas" aria-label="<?php esc_attr_e( 'LCP trend over time', 'speedlens' ); ?>" role="img"></canvas>
				</div>
			</div>
		</div>

		<!-- Device Breakdown -->
		<div class="sl-panel">
			<div class="sl-panel-header">
				<h2 class="sl-panel-title"><?php esc_html_e( 'Device Breakdown', 'speedlens' ); ?></h2>
			</div>
			<div class="sl-panel-body sl-panel-body--flush">
				<table class="sl-table">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Device', 'speedlens' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Sessions', 'speedlens' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Avg LCP', 'speedlens' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Avg CLS', 'speedlens' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Avg INP', 'speedlens' ); ?></th>
						</tr>
					</thead>
					<tbody id="sl-rum-device-tbody" aria-live="polite">
						<tr class="sl-skeleton-row">
							<td colspan="5">
								<div class="sl-spinner" role="status" aria-label="<?php esc_attr_e( 'Loading device data…', 'speedlens' ); ?>"></div>
							</td>
						</tr>
					</tbody>
				</table>
			</div>
		</div>

	</div>

	<!-- Top Slow Pages -->
	<div class="sl-panel">
		<div class="sl-panel-header">
			<h2 class="sl-panel-title"><?php esc_html_e( 'Slowest Pages', 'speedlens' ); ?></h2>
		</div>
		<div class="sl-panel-body sl-panel-body--flush">
			<table class="sl-table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'URL', 'speedlens' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Page Type', 'speedlens' ); ?></th>
						<th class="sl-th--sortable" data-sort="lcp" scope="col"><?php esc_html_e( 'Avg LCP', 'speedlens' ); ?></th>
						<th class="sl-th--sortable" data-sort="cls" scope="col"><?php esc_html_e( 'Avg CLS', 'speedlens' ); ?></th>
						<th class="sl-th--sortable" data-sort="sessions" scope="col"><?php esc_html_e( 'Sessions', 'speedlens' ); ?></th>
					</tr>
				</thead>
				<tbody id="sl-rum-pages-tbody" aria-live="polite">
					<tr class="sl-skeleton-row">
						<td colspan="5">
							<div class="sl-spinner" role="status" aria-label="<?php esc_attr_e( 'Loading page data…', 'speedlens' ); ?>"></div>
						</td>
					</tr>
				</tbody>
			</table>
		</div>
	</div>

</div>

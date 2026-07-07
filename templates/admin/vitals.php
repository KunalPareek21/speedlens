<?php
/**
 * Core Web Vitals page template.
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
	'lcp'  => array( 'label' => __( 'LCP',  'speedlens' ), 'full' => __( 'Largest Contentful Paint',  'speedlens' ) ),
	'cls'  => array( 'label' => __( 'CLS',  'speedlens' ), 'full' => __( 'Cumulative Layout Shift',   'speedlens' ) ),
	'inp'  => array( 'label' => __( 'INP',  'speedlens' ), 'full' => __( 'Interaction to Next Paint', 'speedlens' ) ),
	'fcp'  => array( 'label' => __( 'FCP',  'speedlens' ), 'full' => __( 'First Contentful Paint',    'speedlens' ) ),
	'ttfb' => array( 'label' => __( 'TTFB', 'speedlens' ), 'full' => __( 'Time to First Byte',        'speedlens' ) ),
);
?>
<div class="sl-page sl-page--vitals" id="sl-vitals">

	<div class="sl-page-header">
		<div>
			<h1><?php esc_html_e( 'Core Web Vitals', 'speedlens' ); ?></h1>
			<p class="sl-page-subtitle"><?php esc_html_e( 'Real User Monitoring data collected from your site visitors.', 'speedlens' ); ?></p>
		</div>
	</div>

	<!-- Period & Device Controls -->
	<div class="sl-controls-bar">
		<div role="group" aria-label="<?php esc_attr_e( 'Time period', 'speedlens' ); ?>">
			<label for="sl-vitals-period" class="sl-label"><?php esc_html_e( 'Period:', 'speedlens' ); ?></label>
			<select id="sl-vitals-period" class="sl-select" aria-label="<?php esc_attr_e( 'Select time period', 'speedlens' ); ?>">
				<option value="7"><?php esc_html_e( 'Last 7 days', 'speedlens' ); ?></option>
				<option value="30" selected><?php esc_html_e( 'Last 30 days', 'speedlens' ); ?></option>
				<option value="90"><?php esc_html_e( 'Last 90 days', 'speedlens' ); ?></option>
			</select>
		</div>
		<div class="sl-device-tabs" role="group" aria-label="<?php esc_attr_e( 'Filter by device', 'speedlens' ); ?>">
			<button type="button" class="sl-device-btn sl-device-btn--active" data-device="all"><?php esc_html_e( 'All', 'speedlens' ); ?></button>
			<button type="button" class="sl-device-btn" data-device="desktop"><?php esc_html_e( 'Desktop', 'speedlens' ); ?></button>
			<button type="button" class="sl-device-btn" data-device="mobile"><?php esc_html_e( 'Mobile', 'speedlens' ); ?></button>
		</div>
	</div>

	<!-- Vital Chips -->
	<div class="sl-vital-chips" aria-label="<?php esc_attr_e( 'Web Vitals summary', 'speedlens' ); ?>">
		<?php foreach ( $vitals as $key => $vital ) : ?>
		<div class="sl-vital-chip sl-loading" data-vital="<?php echo esc_attr( $key ); ?>">
			<div class="sl-vital-name" title="<?php echo esc_attr( $vital['full'] ); ?>"><?php echo esc_html( $vital['label'] ); ?></div>
			<div class="sl-vital-value" aria-live="polite">—</div>
			<div class="sl-vital-badge" aria-live="polite">—</div>
		</div>
		<?php endforeach; ?>
	</div>

	<!-- Trend Chart -->
	<div class="sl-panel">
		<div class="sl-panel-header">
			<h2 class="sl-panel-title"><?php esc_html_e( 'LCP Trend', 'speedlens' ); ?></h2>
			<span id="sl-vitals-sample-count" class="sl-text-muted" aria-live="polite"></span>
		</div>
		<div class="sl-panel-body">
			<div class="sl-chart-wrap">
				<canvas id="sl-vitals-chart" class="sl-chart-canvas" aria-label="<?php esc_attr_e( 'LCP trend chart', 'speedlens' ); ?>" role="img"></canvas>
			</div>
		</div>
	</div>

	<!-- Thresholds reference -->
	<div class="sl-panel">
		<div class="sl-panel-header">
			<h2 class="sl-panel-title"><?php esc_html_e( 'Thresholds Reference', 'speedlens' ); ?></h2>
		</div>
		<div class="sl-panel-body sl-panel-body--flush">
			<table class="sl-table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Metric', 'speedlens' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Good', 'speedlens' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Needs Improvement', 'speedlens' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Poor', 'speedlens' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><strong>LCP</strong> <span class="sl-text-muted">Largest Contentful Paint</span></td>
						<td><span class="sl-badge sl-badge--ok">&le; 2.5s</span></td>
						<td><span class="sl-badge sl-badge--warn">2.5 – 4s</span></td>
						<td><span class="sl-badge sl-badge--critical">&gt; 4s</span></td>
					</tr>
					<tr>
						<td><strong>CLS</strong> <span class="sl-text-muted">Cumulative Layout Shift</span></td>
						<td><span class="sl-badge sl-badge--ok">&le; 0.1</span></td>
						<td><span class="sl-badge sl-badge--warn">0.1 – 0.25</span></td>
						<td><span class="sl-badge sl-badge--critical">&gt; 0.25</span></td>
					</tr>
					<tr>
						<td><strong>INP</strong> <span class="sl-text-muted">Interaction to Next Paint</span></td>
						<td><span class="sl-badge sl-badge--ok">&le; 200ms</span></td>
						<td><span class="sl-badge sl-badge--warn">200 – 500ms</span></td>
						<td><span class="sl-badge sl-badge--critical">&gt; 500ms</span></td>
					</tr>
					<tr>
						<td><strong>FCP</strong> <span class="sl-text-muted">First Contentful Paint</span></td>
						<td><span class="sl-badge sl-badge--ok">&le; 1.8s</span></td>
						<td><span class="sl-badge sl-badge--warn">1.8 – 3s</span></td>
						<td><span class="sl-badge sl-badge--critical">&gt; 3s</span></td>
					</tr>
					<tr>
						<td><strong>TTFB</strong> <span class="sl-text-muted">Time to First Byte</span></td>
						<td><span class="sl-badge sl-badge--ok">&le; 800ms</span></td>
						<td><span class="sl-badge sl-badge--warn">800ms – 1.8s</span></td>
						<td><span class="sl-badge sl-badge--critical">&gt; 1.8s</span></td>
					</tr>
				</tbody>
			</table>
		</div>
	</div>

</div>

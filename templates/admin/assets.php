<?php
/**
 * Frontend Assets page template.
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
<div class="sl-page sl-page--assets" id="sl-assets">

	<div class="sl-page-header">
		<div>
			<h1><?php esc_html_e( 'Frontend Assets', 'speedlens' ); ?></h1>
			<p class="sl-page-subtitle"><?php esc_html_e( 'Scripts, stylesheets, render-blocking resources and duplicate libraries loaded on your site.', 'speedlens' ); ?></p>
		</div>
		<button type="button" class="sl-btn sl-btn--primary" data-action="analyse-assets">
			<span class="dashicons dashicons-search" aria-hidden="true"></span>
			<?php esc_html_e( 'Analyse Assets', 'speedlens' ); ?>
		</button>
	</div>

	<!-- Metric Cards -->
	<div class="sl-metric-grid" aria-label="<?php esc_attr_e( 'Asset summary', 'speedlens' ); ?>">
		<div class="sl-metric-card sl-loading" data-metric="total-scripts">
			<div class="sl-metric-label"><?php esc_html_e( 'Total Scripts', 'speedlens' ); ?></div>
			<div class="sl-metric-value">—</div>
		</div>
		<div class="sl-metric-card sl-loading" data-metric="total-styles">
			<div class="sl-metric-label"><?php esc_html_e( 'Total Styles', 'speedlens' ); ?></div>
			<div class="sl-metric-value">—</div>
		</div>
		<div class="sl-metric-card sl-loading" data-metric="render-blocking">
			<div class="sl-metric-label"><?php esc_html_e( 'Render-Blocking', 'speedlens' ); ?></div>
			<div class="sl-metric-value">—</div>
		</div>
		<div class="sl-metric-card sl-loading" data-metric="duplicate-libs">
			<div class="sl-metric-label"><?php esc_html_e( 'Duplicate Libraries', 'speedlens' ); ?></div>
			<div class="sl-metric-value">—</div>
		</div>
	</div>

	<!-- Filter Controls -->
	<div class="sl-controls-bar">
		<div class="sl-filter-tabs" role="group" aria-label="<?php esc_attr_e( 'Filter by type', 'speedlens' ); ?>">
			<button type="button" class="sl-filter-btn sl-filter-btn--active" data-filter="all"><?php esc_html_e( 'All', 'speedlens' ); ?></button>
			<button type="button" class="sl-filter-btn" data-filter="script"><?php esc_html_e( 'Scripts', 'speedlens' ); ?></button>
			<button type="button" class="sl-filter-btn" data-filter="style"><?php esc_html_e( 'Styles', 'speedlens' ); ?></button>
			<button type="button" class="sl-filter-btn" data-filter="blocking"><?php esc_html_e( 'Render-Blocking', 'speedlens' ); ?></button>
		</div>
		<input
			type="search"
			id="sl-asset-search"
			class="sl-search-input"
			placeholder="<?php esc_attr_e( 'Search handle or plugin…', 'speedlens' ); ?>"
			aria-label="<?php esc_attr_e( 'Search assets', 'speedlens' ); ?>"
		>
	</div>

	<!-- Assets Table -->
	<div class="sl-panel">
		<div class="sl-panel-header">
			<h2 class="sl-panel-title"><?php esc_html_e( 'Enqueued Assets', 'speedlens' ); ?></h2>
			<span id="sl-asset-count" class="sl-badge sl-badge--neutral" aria-live="polite"></span>
		</div>
		<div class="sl-panel-body sl-panel-body--flush">
			<table class="sl-table" id="sl-asset-table">
				<thead>
					<tr>
						<th class="sl-th--sortable" data-sort="plugin" scope="col"><?php esc_html_e( 'Plugin / Theme', 'speedlens' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Type', 'speedlens' ); ?></th>
						<th class="sl-th--sortable" data-sort="handle" scope="col"><?php esc_html_e( 'Handle', 'speedlens' ); ?></th>
						<th class="sl-th--sortable" data-sort="size" scope="col"><?php esc_html_e( 'Size', 'speedlens' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Render-Blocking', 'speedlens' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Loaded On', 'speedlens' ); ?></th>
					</tr>
				</thead>
				<tbody id="sl-asset-tbody" aria-live="polite">
					<tr class="sl-skeleton-row">
						<td colspan="6">
							<div class="sl-spinner" role="status" aria-label="<?php esc_attr_e( 'Loading assets…', 'speedlens' ); ?>"></div>
						</td>
					</tr>
				</tbody>
			</table>
		</div>
	</div>

</div>

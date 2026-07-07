<?php
/**
 * Reports page template — Snapshot history.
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
<div class="sl-page sl-page--reports" id="sl-reports">

	<div class="sl-page-header">
		<div>
			<h1><?php esc_html_e( 'Reports', 'speedlens' ); ?></h1>
			<p class="sl-page-subtitle"><?php esc_html_e( 'Historical performance snapshots captured from profiled page loads.', 'speedlens' ); ?></p>
		</div>
	</div>

	<!-- Summary Stats -->
	<div class="sl-metric-grid" id="sl-reports-summary" aria-live="polite">
		<div class="sl-metric-card sl-loading" data-metric="reports-total">
			<div class="sl-metric-label"><?php esc_html_e( 'Total Snapshots', 'speedlens' ); ?></div>
			<div class="sl-metric-value">—</div>
		</div>
		<div class="sl-metric-card sl-loading" data-metric="reports-avg-load">
			<div class="sl-metric-label"><?php esc_html_e( 'Avg Load Time', 'speedlens' ); ?></div>
			<div class="sl-metric-value">—</div>
		</div>
		<div class="sl-metric-card sl-loading" data-metric="reports-avg-queries">
			<div class="sl-metric-label"><?php esc_html_e( 'Avg Queries', 'speedlens' ); ?></div>
			<div class="sl-metric-value">—</div>
		</div>
		<div class="sl-metric-card sl-loading" data-metric="reports-avg-memory">
			<div class="sl-metric-label"><?php esc_html_e( 'Avg Memory', 'speedlens' ); ?></div>
			<div class="sl-metric-value">—</div>
		</div>
	</div>

	<!-- Filter Controls -->
	<div class="sl-controls-bar">
		<div class="sl-filter-form">
			<label for="sl-reports-url-filter" class="sl-label"><?php esc_html_e( 'URL:', 'speedlens' ); ?></label>
			<input
				type="search"
				id="sl-reports-url-filter"
				class="sl-search-input"
				placeholder="<?php esc_attr_e( 'Filter by URL…', 'speedlens' ); ?>"
				aria-label="<?php esc_attr_e( 'Filter reports by URL', 'speedlens' ); ?>"
			>
		</div>
	</div>

	<!-- Snapshots Table -->
	<div class="sl-panel">
		<div class="sl-panel-header">
			<h2 class="sl-panel-title"><?php esc_html_e( 'Performance Snapshots', 'speedlens' ); ?></h2>
			<span id="sl-reports-total-count" class="sl-badge sl-badge--neutral" aria-live="polite"></span>
		</div>
		<div class="sl-panel-body sl-panel-body--flush">
			<table class="sl-table" id="sl-reports-table">
				<thead>
					<tr>
						<th class="sl-th--sortable" data-sort="created_at" scope="col"><?php esc_html_e( 'Date / Time', 'speedlens' ); ?></th>
						<th scope="col"><?php esc_html_e( 'URL', 'speedlens' ); ?></th>
						<th class="sl-th--sortable" data-sort="load_time_ms" scope="col"><?php esc_html_e( 'Load Time', 'speedlens' ); ?></th>
						<th class="sl-th--sortable" data-sort="query_count" scope="col"><?php esc_html_e( 'Queries', 'speedlens' ); ?></th>
						<th class="sl-th--sortable" data-sort="memory_bytes" scope="col"><?php esc_html_e( 'Memory', 'speedlens' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Status', 'speedlens' ); ?></th>
					</tr>
				</thead>
				<tbody id="sl-reports-tbody" aria-live="polite">
					<tr class="sl-skeleton-row">
						<td colspan="6">
							<div class="sl-spinner" role="status" aria-label="<?php esc_attr_e( 'Loading snapshots…', 'speedlens' ); ?>"></div>
						</td>
					</tr>
				</tbody>
			</table>
		</div>
	</div>

	<!-- Pagination -->
	<div id="sl-reports-pagination" class="sl-pagination" aria-live="polite" aria-label="<?php esc_attr_e( 'Snapshot pages', 'speedlens' ); ?>"></div>

	<!-- Snapshot Detail Slide-in Panel -->
	<div id="sl-snapshot-detail" class="sl-detail-panel" hidden aria-modal="true" role="dialog" aria-label="<?php esc_attr_e( 'Snapshot details', 'speedlens' ); ?>">
		<div class="sl-detail-panel-header">
			<h2 class="sl-detail-panel-title"><?php esc_html_e( 'Snapshot Details', 'speedlens' ); ?></h2>
			<button type="button" class="sl-btn sl-btn--close" data-action="close-detail" aria-label="<?php esc_attr_e( 'Close details panel', 'speedlens' ); ?>">
				<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
			</button>
		</div>
		<div class="sl-detail-panel-body" id="sl-snapshot-detail-body">
		</div>
	</div>

</div>

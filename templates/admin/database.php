<?php
/**
 * Database Scanner page template.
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
<div class="sl-page sl-page--database" id="sl-database">

	<div class="sl-page-header">
		<div>
			<h1><?php esc_html_e( 'Database', 'speedlens' ); ?></h1>
			<p class="sl-page-subtitle"><?php esc_html_e( 'Autoload bloat, transient cleanup, table health and slow query analysis.', 'speedlens' ); ?></p>
		</div>
		<?php if ( $can_manage ) : ?>
		<button type="button" class="sl-btn sl-btn--primary" data-action="scan-database">
			<span class="dashicons dashicons-search" aria-hidden="true"></span>
			<?php esc_html_e( 'Scan Now', 'speedlens' ); ?>
		</button>
		<?php endif; ?>
	</div>

	<!-- Metric Cards -->
	<div class="sl-metric-grid">
		<div class="sl-metric-card sl-loading" data-metric="db-health-score">
			<div class="sl-metric-label"><?php esc_html_e( 'Health Score', 'speedlens' ); ?></div>
			<div class="sl-metric-value">—</div>
		</div>
		<div class="sl-metric-card sl-loading" data-metric="db-total-queries">
			<div class="sl-metric-label"><?php esc_html_e( 'Queries (Last Load)', 'speedlens' ); ?></div>
			<div class="sl-metric-value">—</div>
		</div>
		<div class="sl-metric-card sl-loading" data-metric="db-slow-queries">
			<div class="sl-metric-label"><?php esc_html_e( 'Slow Queries', 'speedlens' ); ?></div>
			<div class="sl-metric-value">—</div>
		</div>
		<div class="sl-metric-card sl-loading" data-metric="db-autoload-size">
			<div class="sl-metric-label"><?php esc_html_e( 'Autoload Size', 'speedlens' ); ?></div>
			<div class="sl-metric-value">—</div>
		</div>
	</div>

	<!-- Two-column panels -->
	<div class="sl-two-col">

		<!-- Autoload Bloat -->
		<div class="sl-panel">
			<div class="sl-panel-header">
				<h2 class="sl-panel-title"><?php esc_html_e( 'Autoload Bloat', 'speedlens' ); ?></h2>
			</div>
			<div class="sl-panel-body" id="sl-db-autoload-body" aria-live="polite">
				<div class="sl-spinner" role="status" aria-label="<?php esc_attr_e( 'Loading autoload data…', 'speedlens' ); ?>"></div>
			</div>
		</div>

		<!-- Transients -->
		<div class="sl-panel">
			<div class="sl-panel-header">
				<h2 class="sl-panel-title"><?php esc_html_e( 'Expired Transients', 'speedlens' ); ?></h2>
			</div>
			<div class="sl-panel-body" id="sl-db-transients-body" aria-live="polite">
				<div class="sl-spinner" role="status" aria-label="<?php esc_attr_e( 'Loading transient data…', 'speedlens' ); ?>"></div>
			</div>
		</div>

	</div>

	<!-- Table Health -->
	<div class="sl-panel">
		<div class="sl-panel-header">
			<h2 class="sl-panel-title"><?php esc_html_e( 'Table Health', 'speedlens' ); ?></h2>
		</div>
		<div class="sl-panel-body sl-panel-body--flush">
			<table class="sl-table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Table', 'speedlens' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Engine', 'speedlens' ); ?></th>
						<th class="sl-th--sortable" data-sort="rows" scope="col"><?php esc_html_e( 'Rows', 'speedlens' ); ?></th>
						<th class="sl-th--sortable" data-sort="data_size" scope="col"><?php esc_html_e( 'Data Size', 'speedlens' ); ?></th>
						<th class="sl-th--sortable" data-sort="fragmentation" scope="col"><?php esc_html_e( 'Fragmentation', 'speedlens' ); ?></th>
					</tr>
				</thead>
				<tbody id="sl-db-tables-tbody" aria-live="polite">
					<tr class="sl-skeleton-row">
						<td colspan="5">
							<div class="sl-spinner" role="status" aria-label="<?php esc_attr_e( 'Loading table data…', 'speedlens' ); ?>"></div>
						</td>
					</tr>
				</tbody>
			</table>
		</div>
	</div>

	<!-- Slow Queries -->
	<div class="sl-panel">
		<div class="sl-panel-header">
			<h2 class="sl-panel-title"><?php esc_html_e( 'Slow Queries', 'speedlens' ); ?></h2>
			<span class="sl-text-muted sl-panel-subtitle"><?php esc_html_e( 'Queries exceeding the configured slow query threshold', 'speedlens' ); ?></span>
		</div>
		<div class="sl-panel-body sl-panel-body--flush">
			<table class="sl-table">
				<thead>
					<tr>
						<th class="sl-th--sortable" data-sort="duration" scope="col"><?php esc_html_e( 'Duration', 'speedlens' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Query', 'speedlens' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Plugin', 'speedlens' ); ?></th>
					</tr>
				</thead>
				<tbody id="sl-db-slow-tbody" aria-live="polite">
					<tr class="sl-skeleton-row">
						<td colspan="3">
							<div class="sl-spinner" role="status" aria-label="<?php esc_attr_e( 'Loading slow queries…', 'speedlens' ); ?>"></div>
						</td>
					</tr>
				</tbody>
			</table>
		</div>
	</div>

</div>

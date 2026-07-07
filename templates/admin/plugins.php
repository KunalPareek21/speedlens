<?php
/**
 * Plugin Performance Profiler page.
 *
 * @package SpeedLens
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="sl-page sl-page--plugins" id="sl-plugins">

	<div class="sl-page-header">
		<h1 class="sl-page-title"><?php esc_html_e( 'Plugin Performance Profiler', 'speedlens' ); ?></h1>
		<p class="sl-page-desc"><?php esc_html_e( 'Execution time, memory consumption, and database query counts for each active plugin.', 'speedlens' ); ?></p>
		<button class="sl-btn sl-btn--primary" data-action="refresh-plugins">
			<span class="dashicons dashicons-update" aria-hidden="true"></span>
			<?php esc_html_e( 'Run Profile', 'speedlens' ); ?>
		</button>
	</div>

	<section class="sl-panel" aria-labelledby="sl-plugin-table-title">
		<div class="sl-panel-header">
			<h2 class="sl-panel-title" id="sl-plugin-table-title"><?php esc_html_e( 'Active Plugin Impact', 'speedlens' ); ?></h2>
			<div class="sl-panel-controls">
				<input
					type="search"
					class="sl-search-input"
					id="sl-plugin-search"
					placeholder="<?php esc_attr_e( 'Search plugins…', 'speedlens' ); ?>"
					aria-label="<?php esc_attr_e( 'Search plugins', 'speedlens' ); ?>"
				>
			</div>
		</div>
		<div class="sl-panel-body sl-panel-body--no-pad">
			<div class="sl-table-wrap" role="region" aria-label="<?php esc_attr_e( 'Plugin profiler results', 'speedlens' ); ?>" tabindex="0">
				<table class="sl-table" id="sl-plugin-table">
					<thead>
						<tr>
							<th scope="col" class="sl-th sl-th--severity" aria-label="<?php esc_attr_e( 'Severity', 'speedlens' ); ?>"></th>
							<th scope="col" class="sl-th sl-th--name"><?php esc_html_e( 'Plugin', 'speedlens' ); ?></th>
							<th scope="col" class="sl-th sl-th--time sl-th--sortable" data-sort="execution_ms" aria-sort="descending">
								<?php esc_html_e( 'Load Time', 'speedlens' ); ?>
								<span class="sl-sort-icon" aria-hidden="true"></span>
							</th>
							<th scope="col" class="sl-th sl-th--memory sl-th--sortable" data-sort="memory_bytes">
								<?php esc_html_e( 'Memory', 'speedlens' ); ?>
								<span class="sl-sort-icon" aria-hidden="true"></span>
							</th>
							<th scope="col" class="sl-th sl-th--queries sl-th--sortable" data-sort="query_count">
								<?php esc_html_e( 'Queries', 'speedlens' ); ?>
								<span class="sl-sort-icon" aria-hidden="true"></span>
							</th>
							<th scope="col" class="sl-th sl-th--bar" aria-label="<?php esc_attr_e( 'Relative impact', 'speedlens' ); ?>"></th>
						</tr>
					</thead>
					<tbody id="sl-plugin-tbody" aria-live="polite">
						<tr class="sl-row--loading">
							<td colspan="6" class="sl-cell--center">
								<div class="sl-spinner" role="status"><span class="screen-reader-text"><?php esc_html_e( 'Loading…', 'speedlens' ); ?></span></div>
							</td>
						</tr>
					</tbody>
				</table>
			</div>
		</div>
	</section>

	<div id="sl-plugin-detail" class="sl-detail-panel" aria-live="polite" hidden>
		<div class="sl-panel">
			<div class="sl-panel-header">
				<h2 class="sl-panel-title" id="sl-plugin-detail-title"><?php esc_html_e( 'Plugin Detail', 'speedlens' ); ?></h2>
				<button class="sl-btn sl-btn--ghost sl-btn--close" data-action="close-detail" aria-label="<?php esc_attr_e( 'Close detail panel', 'speedlens' ); ?>">
					<span class="dashicons dashicons-no" aria-hidden="true"></span>
				</button>
			</div>
			<div class="sl-panel-body" id="sl-plugin-detail-content"></div>
		</div>
	</div>

</div>

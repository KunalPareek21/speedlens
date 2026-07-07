<?php
/**
 * Query Log Browser page template.
 *
 * Renders directly from the database — no REST API call needed.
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

global $wpdb;

// ── Filter parameters from GET (read-only, no modifications) ───────────────
$search       = isset( $_GET['sl_q'] )      ? sanitize_text_field( wp_unslash( $_GET['sl_q'] ) )           : ''; // phpcs:ignore WordPress.Security.NonceVerification
$min_duration = isset( $_GET['sl_dur'] )    ? absint( $_GET['sl_dur'] )                                     : 0;  // phpcs:ignore WordPress.Security.NonceVerification
$plugin_filter = isset( $_GET['sl_plugin'] ) ? sanitize_text_field( wp_unslash( $_GET['sl_plugin'] ) )      : ''; // phpcs:ignore WordPress.Security.NonceVerification
$current_page = max( 1, isset( $_GET['sl_p'] ) ? absint( $_GET['sl_p'] ) : 1 ); // phpcs:ignore WordPress.Security.NonceVerification
$per_page     = 50;
$offset       = ( $current_page - 1 ) * $per_page;

// ── Table existence check ──────────────────────────────────────────────────
$table = $wpdb->prefix . 'speedlens_query_log';
$table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table; // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery

$rows       = array();
$total_rows = 0;

if ( $table_exists ) {
	// Build WHERE clauses.
	$where_parts = array( '1=1' );
	$placeholders = array();

	if ( $search ) {
		$where_parts[]  = 'query LIKE %s';
		$placeholders[] = '%' . $wpdb->esc_like( $search ) . '%';
	}
	if ( $min_duration > 0 ) {
		$where_parts[]  = 'duration_ms >= %d';
		$placeholders[] = $min_duration;
	}
	if ( $plugin_filter ) {
		$where_parts[]  = 'plugin = %s';
		$placeholders[] = $plugin_filter;
	}

	$where_sql = implode( ' AND ', $where_parts );

	if ( $placeholders ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total_rows = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM `{$table}` WHERE {$where_sql}", ...$placeholders ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM `{$table}` WHERE {$where_sql} ORDER BY duration_ms DESC LIMIT %d OFFSET %d", ...array_merge( $placeholders, array( $per_page, $offset ) ) ), ARRAY_A );
	} else {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total_rows = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$table}`" );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM `{$table}` ORDER BY duration_ms DESC LIMIT %d OFFSET %d", $per_page, $offset ), ARRAY_A );
	}
}

$rows       = $rows ?: array();
$total_pages = $total_rows > 0 ? (int) ceil( $total_rows / $per_page ) : 1;

// ── Distinct plugins for filter dropdown ──────────────────────────────────
$plugins_list = array();
if ( $table_exists ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$plugins_list = $wpdb->get_col( "SELECT DISTINCT plugin FROM `{$table}` WHERE plugin IS NOT NULL AND plugin != '' ORDER BY plugin ASC LIMIT 100" );
	$plugins_list = $plugins_list ?: array();
}

// ── Base URL for filter form ───────────────────────────────────────────────
$base_url = add_query_arg( 'page', 'speedlens-logs', admin_url( 'admin.php' ) );
?>
<div class="sl-page sl-page--logs" id="sl-logs">

	<div class="sl-page-header">
		<div>
			<h1><?php esc_html_e( 'Query Log', 'speedlens' ); ?></h1>
			<p class="sl-page-subtitle"><?php esc_html_e( 'Database queries captured from profiled page loads, sorted by duration.', 'speedlens' ); ?></p>
		</div>
	</div>

	<?php if ( ! $table_exists ) : ?>

	<div class="sl-notice sl-notice--warn">
		<span class="dashicons dashicons-warning" aria-hidden="true"></span>
		<?php esc_html_e( 'The query log table does not exist yet. Activate SpeedLens and visit a page on your site to start collecting data.', 'speedlens' ); ?>
	</div>

	<?php else : ?>

	<!-- Filter Form (GET, no JS required) -->
	<div class="sl-panel">
		<div class="sl-panel-body">
			<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="sl-filter-form sl-filter-form--inline">
				<input type="hidden" name="page" value="speedlens-logs">

				<label for="sl-log-search" class="sl-label"><?php esc_html_e( 'Search:', 'speedlens' ); ?></label>
				<input
					type="search"
					id="sl-log-search"
					name="sl_q"
					class="sl-search-input"
					value="<?php echo esc_attr( $search ); ?>"
					placeholder="<?php esc_attr_e( 'Query text…', 'speedlens' ); ?>"
					aria-label="<?php esc_attr_e( 'Search query text', 'speedlens' ); ?>"
				>

				<label for="sl-log-dur" class="sl-label"><?php esc_html_e( 'Min duration (ms):', 'speedlens' ); ?></label>
				<input
					type="number"
					id="sl-log-dur"
					name="sl_dur"
					class="sl-number-input"
					value="<?php echo esc_attr( (string) $min_duration ); ?>"
					min="0"
					step="1"
					style="width:90px;"
					aria-label="<?php esc_attr_e( 'Minimum query duration in milliseconds', 'speedlens' ); ?>"
				>

				<?php if ( $plugins_list ) : ?>
				<label for="sl-log-plugin" class="sl-label"><?php esc_html_e( 'Plugin:', 'speedlens' ); ?></label>
				<select id="sl-log-plugin" name="sl_plugin" class="sl-select">
					<option value=""><?php esc_html_e( 'All plugins', 'speedlens' ); ?></option>
					<?php foreach ( $plugins_list as $pname ) : ?>
					<option value="<?php echo esc_attr( $pname ); ?>"<?php selected( $plugin_filter, $pname ); ?>>
						<?php echo esc_html( $pname ); ?>
					</option>
					<?php endforeach; ?>
				</select>
				<?php endif; ?>

				<button type="submit" class="sl-btn sl-btn--primary">
					<span class="dashicons dashicons-search" aria-hidden="true"></span>
					<?php esc_html_e( 'Filter', 'speedlens' ); ?>
				</button>

				<?php if ( $search || $min_duration || $plugin_filter ) : ?>
				<a href="<?php echo esc_url( $base_url ); ?>" class="sl-btn sl-btn--ghost">
					<?php esc_html_e( 'Clear', 'speedlens' ); ?>
				</a>
				<?php endif; ?>
			</form>
		</div>
	</div>

	<!-- Results count -->
	<p class="sl-text-muted" style="margin-bottom:8px;">
		<?php
		/* translators: 1: number of results, 2: per-page count, 3: current page, 4: total pages */
		printf(
			esc_html__( 'Showing %1$s queries (page %3$s of %4$s)', 'speedlens' ),
			esc_html( number_format_i18n( $total_rows ) ),
			esc_html( (string) $per_page ),
			esc_html( (string) $current_page ),
			esc_html( (string) $total_pages )
		);
		?>
	</p>

	<!-- Query Log Table -->
	<div class="sl-panel">
		<div class="sl-panel-body sl-panel-body--flush">
			<?php if ( $rows ) : ?>
			<table class="sl-table sl-table--logs">
				<thead>
					<tr>
						<th scope="col" style="width:90px;"><?php esc_html_e( 'Duration', 'speedlens' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Query', 'speedlens' ); ?></th>
						<th scope="col" style="width:160px;"><?php esc_html_e( 'Plugin', 'speedlens' ); ?></th>
						<th scope="col" style="width:140px;"><?php esc_html_e( 'Hook', 'speedlens' ); ?></th>
						<th scope="col" style="width:140px;"><?php esc_html_e( 'Page', 'speedlens' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rows as $row ) :
						$ms = isset( $row['duration_ms'] ) ? (float) $row['duration_ms'] : 0;
						if ( $ms >= 200 ) {
							$severity_class = 'sl-badge--critical';
						} elseif ( $ms >= 50 ) {
							$severity_class = 'sl-badge--warn';
						} else {
							$severity_class = 'sl-badge--ok';
						}
						$query_text = isset( $row['query'] ) ? (string) $row['query'] : '';
						$truncated  = strlen( $query_text ) > 120;
						$display    = $truncated ? substr( $query_text, 0, 120 ) : $query_text;
					?>
					<tr>
						<td>
							<span class="sl-badge <?php echo esc_attr( $severity_class ); ?>">
								<?php echo esc_html( number_format( $ms, 2 ) . 'ms' ); ?>
							</span>
						</td>
						<td class="sl-query-cell">
							<code class="sl-query-text"><?php echo esc_html( $display ); ?></code>
							<?php if ( $truncated ) : ?>
							<button
								type="button"
								class="sl-btn-link sl-expand-query"
								data-full="<?php echo esc_attr( $query_text ); ?>"
								aria-expanded="false">
								<?php esc_html_e( 'show full', 'speedlens' ); ?>
							</button>
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( $row['plugin'] ?? '—' ); ?></td>
						<td class="sl-text-mono"><?php echo esc_html( $row['hook'] ?? '—' ); ?></td>
						<td>
							<?php
							$pg = $row['page_url'] ?? '';
							if ( $pg ) {
								echo '<a href="' . esc_url( $pg ) . '" target="_blank" rel="noopener noreferrer" class="sl-external-link">' . esc_html( wp_parse_url( $pg, PHP_URL_PATH ) ?: $pg ) . '</a>';
							} else {
								echo '—';
							}
							?>
						</td>
					</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php else : ?>
			<div class="sl-empty-state">
				<span class="dashicons dashicons-list-view" aria-hidden="true"></span>
				<p><?php esc_html_e( 'No queries found matching your filters.', 'speedlens' ); ?></p>
			</div>
			<?php endif; ?>
		</div>
	</div>

	<!-- Pagination -->
	<?php if ( $total_pages > 1 ) : ?>
	<nav class="sl-pagination" aria-label="<?php esc_attr_e( 'Log pages', 'speedlens' ); ?>">
		<?php
		for ( $p = 1; $p <= $total_pages; $p++ ) {
			$page_url = add_query_arg(
				array_filter( array(
					'page'      => 'speedlens-logs',
					'sl_p'      => $p > 1 ? $p : false,
					'sl_q'      => $search      ?: false,
					'sl_dur'    => $min_duration ?: false,
					'sl_plugin' => $plugin_filter ?: false,
				) ),
				admin_url( 'admin.php' )
			);

			if ( $p === $current_page ) {
				echo '<span class="sl-page-btn sl-page-btn--current" aria-current="page">' . esc_html( (string) $p ) . '</span>';
			} else {
				echo '<a href="' . esc_url( $page_url ) . '" class="sl-page-btn">' . esc_html( (string) $p ) . '</a>';
			}
		}
		?>
	</nav>
	<?php endif; ?>

	<?php endif; ?>

</div>

<script>
// Inline expand/collapse for truncated query text (logs page only).
document.addEventListener( 'click', function ( e ) {
	var btn = e.target.closest( '.sl-expand-query' );
	if ( ! btn ) { return; }
	var cell = btn.closest( '.sl-query-cell' );
	var code = cell && cell.querySelector( '.sl-query-text' );
	if ( ! code ) { return; }
	var expanded = btn.getAttribute( 'aria-expanded' ) === 'true';
	if ( expanded ) {
		code.textContent = btn.getAttribute( 'data-short' );
		btn.setAttribute( 'aria-expanded', 'false' );
		btn.textContent = <?php echo wp_json_encode( __( 'show full', 'speedlens' ) ); ?>;
	} else {
		btn.setAttribute( 'data-short', code.textContent );
		code.textContent = btn.getAttribute( 'data-full' );
		btn.setAttribute( 'aria-expanded', 'true' );
		btn.textContent = <?php echo wp_json_encode( __( 'show less', 'speedlens' ) ); ?>;
	}
} );
</script>

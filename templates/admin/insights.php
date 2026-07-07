<?php
/**
 * Insights page template — System Analysis + optional AI.
 *
 * @package SpeedLens
 * @var string $nonce
 * @var string $rest_base
 * @var array  $settings
 * @var bool   $can_manage
 * @var bool   $ai_enabled
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$analysis_types = array(
	'overview'  => __( 'Overview',  'speedlens' ),
	'plugins'   => __( 'Plugins',   'speedlens' ),
	'assets'    => __( 'Assets',    'speedlens' ),
	'database'  => __( 'Database',  'speedlens' ),
);
?>
<div class="sl-page sl-page--insights" id="sl-insights">

	<div class="sl-page-header">
		<div>
			<h1><?php esc_html_e( 'Insights', 'speedlens' ); ?></h1>
			<p class="sl-page-subtitle"><?php esc_html_e( 'Automated performance analysis and recommendations.', 'speedlens' ); ?></p>
		</div>
	</div>

	<!-- System Analysis -->
	<div class="sl-panel">
		<div class="sl-panel-header">
			<h2 class="sl-panel-title"><?php esc_html_e( 'System Analysis', 'speedlens' ); ?></h2>
		</div>
		<div class="sl-panel-body">

			<!-- Analysis type tabs -->
			<div class="sl-tab-bar" role="tablist" aria-label="<?php esc_attr_e( 'Analysis type', 'speedlens' ); ?>">
				<?php foreach ( $analysis_types as $type => $label ) : ?>
				<button
					type="button"
					class="sl-tab<?php echo 'overview' === $type ? ' sl-tab--active' : ''; ?>"
					role="tab"
					data-analysis-type="<?php echo esc_attr( $type ); ?>"
					aria-selected="<?php echo 'overview' === $type ? 'true' : 'false'; ?>">
					<?php echo esc_html( $label ); ?>
				</button>
				<?php endforeach; ?>
			</div>

			<input type="hidden" id="sl-analysis-type" value="overview">

			<div class="sl-insights-actions">
				<button type="button" class="sl-btn sl-btn--primary" data-action="run-analysis" id="sl-analyse-btn">
					<span class="dashicons dashicons-chart-area" aria-hidden="true"></span>
					<?php esc_html_e( 'Analyse', 'speedlens' ); ?>
				</button>
			</div>

			<div
				id="sl-system-output"
				class="sl-prose"
				aria-live="polite"
				aria-label="<?php esc_attr_e( 'System analysis output', 'speedlens' ); ?>">
				<p class="sl-text-muted"><?php esc_html_e( 'Click Analyse to run a performance analysis.', 'speedlens' ); ?></p>
			</div>

		</div>
	</div>

	<?php if ( $ai_enabled ) : ?>

	<!-- AI Explanation -->
	<div class="sl-panel">
		<div class="sl-panel-header">
			<h2 class="sl-panel-title">
				<span class="dashicons dashicons-lightbulb" aria-hidden="true"></span>
				<?php esc_html_e( 'AI Explanation', 'speedlens' ); ?>
			</h2>
		</div>
		<div class="sl-panel-body">
			<p class="sl-text-muted" style="margin-bottom:12px;">
				<?php esc_html_e( 'Get an AI-generated explanation of your performance results and prioritised recommendations.', 'speedlens' ); ?>
			</p>
			<button type="button" class="sl-btn sl-btn--primary" data-action="run-ai-explain" id="sl-ai-explain-btn">
				<span class="dashicons dashicons-lightbulb" aria-hidden="true"></span>
				<?php esc_html_e( 'Generate AI Explanation', 'speedlens' ); ?>
			</button>
			<div
				id="sl-ai-output"
				class="sl-prose"
				aria-live="polite"
				aria-label="<?php esc_attr_e( 'AI explanation output', 'speedlens' ); ?>"
				style="margin-top:16px;">
			</div>
			<div id="sl-ai-usage" class="sl-text-muted" aria-live="polite" style="margin-top:8px;font-size:12px;"></div>
		</div>
	</div>

	<?php else : ?>

	<!-- AI Disabled notice -->
	<div class="sl-panel">
		<div class="sl-panel-body">
			<div class="sl-empty-state">
				<span class="dashicons dashicons-lightbulb" aria-hidden="true" style="color:#94a3b8;font-size:32px;"></span>
				<p>
					<?php esc_html_e( 'AI explanations are disabled.', 'speedlens' ); ?>
					<?php if ( $can_manage ) : ?>
					<a href="<?php echo esc_url( add_query_arg( 'page', 'speedlens-settings', admin_url( 'admin.php' ) ) . '#sl-tab-ai' ); ?>">
						<?php esc_html_e( 'Enable AI in Settings', 'speedlens' ); ?>
					</a>
					<?php else : ?>
					<?php esc_html_e( 'Contact your site administrator to enable AI-powered analysis.', 'speedlens' ); ?>
					<?php endif; ?>
				</p>
			</div>
		</div>
	</div>

	<?php endif; ?>

</div>

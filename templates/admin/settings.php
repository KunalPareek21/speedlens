<?php
/**
 * Settings page template — General + AI tabs.
 *
 * Form values are pre-populated from $settings (passed from renderLayout()).
 * JS intercepts submit and POSTs to REST API.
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

if ( ! $can_manage ) {
	wp_die( esc_html__( 'You do not have permission to manage SpeedLens settings.', 'speedlens' ) );
}

// Helper to safely get a setting value.
$s = function ( string $key, $default = '' ) use ( $settings ) {
	return $settings[ $key ] ?? $default;
};

$ai_provider = (string) $s( 'ai_provider', 'openai' );

$providers = array(
	'openai'     => array( 'label' => 'OpenAI',      'models' => array( 'gpt-4o', 'gpt-4o-mini', 'gpt-4-turbo', 'gpt-3.5-turbo' ) ),
	'claude'     => array( 'label' => 'Claude',      'models' => array( 'claude-opus-4-5', 'claude-sonnet-4-5', 'claude-haiku-3-5' ) ),
	'gemini'     => array( 'label' => 'Gemini',      'models' => array( 'gemini-2.0-flash', 'gemini-1.5-pro' ) ),
	'openrouter' => array( 'label' => 'OpenRouter',  'models' => array( 'openrouter/auto', 'meta-llama/llama-3.1-8b-instruct' ) ),
);
?>
<div class="sl-page sl-page--settings" id="sl-settings">

	<div class="sl-page-header">
		<div>
			<h1><?php esc_html_e( 'Settings', 'speedlens' ); ?></h1>
			<p class="sl-page-subtitle"><?php esc_html_e( 'Configure SpeedLens collection, retention and AI integration.', 'speedlens' ); ?></p>
		</div>
	</div>

	<!-- Feedback area -->
	<div id="sl-settings-feedback" class="sl-notice" role="alert" aria-live="assertive" hidden></div>

	<form id="sl-settings-form" novalidate>

		<!-- Tab bar -->
		<div class="sl-tab-bar" role="tablist" aria-label="<?php esc_attr_e( 'Settings sections', 'speedlens' ); ?>">
			<button type="button" class="sl-tab sl-tab--active" role="tab" id="sl-tab-general-btn" data-tab="general" aria-selected="true" aria-controls="sl-tab-general">
				<?php esc_html_e( 'General', 'speedlens' ); ?>
			</button>
			<button type="button" class="sl-tab" role="tab" id="sl-tab-ai-btn" data-tab="ai" aria-selected="false" aria-controls="sl-tab-ai">
				<?php esc_html_e( 'AI Settings', 'speedlens' ); ?>
			</button>
		</div>

		<!-- ── General Tab ──────────────────────────────────────────────────── -->
		<div class="sl-tab-panel" id="sl-tab-general" role="tabpanel" aria-labelledby="sl-tab-general-btn">

			<div class="sl-panel">
				<div class="sl-panel-header">
					<h2 class="sl-panel-title"><?php esc_html_e( 'Collection', 'speedlens' ); ?></h2>
				</div>
				<div class="sl-panel-body">

					<div class="sl-field">
						<label class="sl-field-label" for="sl-monitoring-mode">
							<?php esc_html_e( 'Monitoring Mode', 'speedlens' ); ?>
						</label>
						<select id="sl-monitoring-mode" name="monitoring_mode" class="sl-select">
							<option value="always" <?php selected( $s( 'monitoring_mode', 'always' ), 'always' ); ?>><?php esc_html_e( 'Always On', 'speedlens' ); ?></option>
							<option value="sampled" <?php selected( $s( 'monitoring_mode' ), 'sampled' ); ?>><?php esc_html_e( 'Sampled', 'speedlens' ); ?></option>
							<option value="admin_only" <?php selected( $s( 'monitoring_mode' ), 'admin_only' ); ?>><?php esc_html_e( 'Admin Only', 'speedlens' ); ?></option>
							<option value="off" <?php selected( $s( 'monitoring_mode' ), 'off' ); ?>><?php esc_html_e( 'Off', 'speedlens' ); ?></option>
						</select>
						<p class="sl-field-help"><?php esc_html_e( 'Controls when server-side profiling runs. "Sampled" uses the sample rate below.', 'speedlens' ); ?></p>
					</div>

					<div class="sl-field">
						<label class="sl-field-label" for="sl-sample-rate">
							<?php esc_html_e( 'Profiling Sample Rate', 'speedlens' ); ?>
						</label>
						<div class="sl-field-inline">
							<input
								type="range"
								id="sl-sample-rate"
								name="sample_rate"
								min="0.01"
								max="1"
								step="0.01"
								value="<?php echo esc_attr( (string) $s( 'sample_rate', 0.1 ) ); ?>"
								class="sl-range"
								aria-valuemin="1"
								aria-valuemax="100"
								aria-valuenow="<?php echo esc_attr( (string) round( (float) $s( 'sample_rate', 0.1 ) * 100 ) ); ?>"
							>
							<output for="sl-sample-rate" id="sl-sample-rate-val" class="sl-range-output">
								<?php echo esc_html( round( (float) $s( 'sample_rate', 0.1 ) * 100 ) . '%' ); ?>
							</output>
						</div>
						<p class="sl-field-help"><?php esc_html_e( 'Percentage of page loads to profile server-side. Lower values reduce overhead.', 'speedlens' ); ?></p>
					</div>

					<div class="sl-field">
						<label class="sl-field-label" for="sl-rum-sample-rate">
							<?php esc_html_e( 'RUM Sample Rate', 'speedlens' ); ?>
						</label>
						<div class="sl-field-inline">
							<input
								type="range"
								id="sl-rum-sample-rate"
								name="rum_sample_rate"
								min="0.01"
								max="1"
								step="0.01"
								value="<?php echo esc_attr( (string) $s( 'rum_sample_rate', 0.25 ) ); ?>"
								class="sl-range"
							>
							<output for="sl-rum-sample-rate" id="sl-rum-sample-rate-val" class="sl-range-output">
								<?php echo esc_html( round( (float) $s( 'rum_sample_rate', 0.25 ) * 100 ) . '%' ); ?>
							</output>
						</div>
						<p class="sl-field-help"><?php esc_html_e( 'Percentage of visitor sessions to send Core Web Vitals data.', 'speedlens' ); ?></p>
					</div>

					<div class="sl-field">
						<label class="sl-field-label" for="sl-slow-query-threshold">
							<?php esc_html_e( 'Slow Query Threshold (ms)', 'speedlens' ); ?>
						</label>
						<input
							type="number"
							id="sl-slow-query-threshold"
							name="slow_query_threshold_ms"
							value="<?php echo esc_attr( (string) $s( 'slow_query_threshold_ms', 50 ) ); ?>"
							min="1"
							step="1"
							class="sl-number-input"
							style="width:100px;"
						>
						<p class="sl-field-help"><?php esc_html_e( 'Database queries taking longer than this are flagged as slow.', 'speedlens' ); ?></p>
					</div>

				</div>
			</div>

			<div class="sl-panel">
				<div class="sl-panel-header">
					<h2 class="sl-panel-title"><?php esc_html_e( 'Retention', 'speedlens' ); ?></h2>
				</div>
				<div class="sl-panel-body">

					<div class="sl-field">
						<label class="sl-field-label" for="sl-retention-days">
							<?php esc_html_e( 'Data Retention (days)', 'speedlens' ); ?>
						</label>
						<input
							type="number"
							id="sl-retention-days"
							name="retention_days"
							value="<?php echo esc_attr( (string) $s( 'retention_days', 30 ) ); ?>"
							min="1"
							max="365"
							step="1"
							class="sl-number-input"
							style="width:100px;"
						>
						<p class="sl-field-help"><?php esc_html_e( 'Snapshots and query logs older than this will be automatically pruned.', 'speedlens' ); ?></p>
					</div>

					<div class="sl-field">
						<label class="sl-field-label" for="sl-vitals-retention-days">
							<?php esc_html_e( 'Vitals Retention (days)', 'speedlens' ); ?>
						</label>
						<input
							type="number"
							id="sl-vitals-retention-days"
							name="vitals_retention_days"
							value="<?php echo esc_attr( (string) $s( 'vitals_retention_days', 90 ) ); ?>"
							min="1"
							max="365"
							step="1"
							class="sl-number-input"
							style="width:100px;"
						>
						<p class="sl-field-help"><?php esc_html_e( 'RUM Web Vitals records older than this will be pruned.', 'speedlens' ); ?></p>
					</div>

				</div>
			</div>

		</div><!-- /sl-tab-general -->

		<!-- ── AI Settings Tab ──────────────────────────────────────────────── -->
		<div class="sl-tab-panel" id="sl-tab-ai" role="tabpanel" aria-labelledby="sl-tab-ai-btn" hidden>

			<div class="sl-panel">
				<div class="sl-panel-header">
					<h2 class="sl-panel-title"><?php esc_html_e( 'AI Integration', 'speedlens' ); ?></h2>
				</div>
				<div class="sl-panel-body">

					<!-- Enable AI toggle -->
					<div class="sl-field">
						<label class="sl-field-label sl-toggle-label" for="sl-ai-enabled">
							<input
								type="checkbox"
								id="sl-ai-enabled"
								name="ai_enabled"
								value="1"
								class="sl-toggle"
								<?php checked( ! empty( $settings['ai_enabled'] ) ); ?>
							>
							<?php esc_html_e( 'Enable AI Explanations', 'speedlens' ); ?>
						</label>
						<p class="sl-field-help"><?php esc_html_e( 'When enabled, SpeedLens can generate AI-powered performance explanations on the Insights page.', 'speedlens' ); ?></p>
					</div>

					<!-- Provider selector -->
					<div class="sl-field" id="sl-ai-provider-field">
						<span class="sl-field-label"><?php esc_html_e( 'AI Provider', 'speedlens' ); ?></span>
						<div class="sl-provider-cards" role="radiogroup" aria-label="<?php esc_attr_e( 'Select AI provider', 'speedlens' ); ?>">
							<?php foreach ( $providers as $pkey => $pdata ) : ?>
							<label class="sl-provider-card<?php echo $ai_provider === $pkey ? ' sl-provider-card--selected' : ''; ?>">
								<input
									type="radio"
									name="ai_provider"
									value="<?php echo esc_attr( $pkey ); ?>"
									class="sl-provider-radio"
									<?php checked( $ai_provider, $pkey ); ?>
								>
								<span class="sl-provider-name"><?php echo esc_html( $pdata['label'] ); ?></span>
							</label>
							<?php endforeach; ?>
						</div>
					</div>

					<!-- Per-provider settings -->
					<?php foreach ( $providers as $pkey => $pdata ) :
						$api_key_val  = (string) $s( 'ai_api_key_' . $pkey, '' );
						$has_key      = $api_key_val !== '' && $api_key_val !== '***';
						$model_val    = (string) $s( 'ai_model_' . $pkey, $pdata['models'][0] );
					?>
					<div
						class="sl-provider-settings"
						id="sl-provider-settings-<?php echo esc_attr( $pkey ); ?>"
						<?php echo $ai_provider !== $pkey ? 'hidden' : ''; ?>>

						<!-- API Key -->
						<div class="sl-field">
							<label class="sl-field-label" for="sl-api-key-<?php echo esc_attr( $pkey ); ?>">
								<?php
								/* translators: %s is the provider name */
								printf( esc_html__( '%s API Key', 'speedlens' ), esc_html( $pdata['label'] ) );
								?>
							</label>
							<div class="sl-password-wrap">
								<input
									type="password"
									id="sl-api-key-<?php echo esc_attr( $pkey ); ?>"
									name="ai_api_key_<?php echo esc_attr( $pkey ); ?>"
									class="sl-text-input sl-api-key-input"
									data-provider="<?php echo esc_attr( $pkey ); ?>"
									autocomplete="off"
									placeholder="<?php echo $has_key ? esc_attr__( '(key saved — enter new to change)', 'speedlens' ) : esc_attr__( 'sk-…', 'speedlens' ); ?>"
								>
								<button type="button" class="sl-btn sl-btn--ghost sl-key-toggle" aria-label="<?php esc_attr_e( 'Show/hide API key', 'speedlens' ); ?>">
									<span class="dashicons dashicons-visibility" aria-hidden="true"></span>
								</button>
							</div>
							<?php if ( $has_key ) : ?>
							<p class="sl-field-help sl-key-saved">
								<span class="dashicons dashicons-yes-alt" aria-hidden="true" style="color:#10b981;"></span>
								<?php esc_html_e( 'Key is saved. Leave blank to keep current key.', 'speedlens' ); ?>
							</p>
							<?php endif; ?>
							<button
								type="button"
								class="sl-btn sl-btn--ghost sl-test-connection"
								data-provider="<?php echo esc_attr( $pkey ); ?>"
								style="margin-top:8px;">
								<?php esc_html_e( 'Test Connection', 'speedlens' ); ?>
							</button>
							<span class="sl-connection-result" id="sl-conn-result-<?php echo esc_attr( $pkey ); ?>" aria-live="polite"></span>
						</div>

						<!-- Model -->
						<div class="sl-field">
							<label class="sl-field-label" for="sl-ai-model-<?php echo esc_attr( $pkey ); ?>">
								<?php esc_html_e( 'Model', 'speedlens' ); ?>
							</label>
							<select id="sl-ai-model-<?php echo esc_attr( $pkey ); ?>" name="ai_model_<?php echo esc_attr( $pkey ); ?>" class="sl-select">
								<?php foreach ( $pdata['models'] as $model ) : ?>
								<option value="<?php echo esc_attr( $model ); ?>" <?php selected( $model_val, $model ); ?>>
									<?php echo esc_html( $model ); ?>
								</option>
								<?php endforeach; ?>
							</select>
						</div>

					</div><!-- /sl-provider-settings -->
					<?php endforeach; ?>

					<!-- Global AI options -->
					<div class="sl-field">
						<label class="sl-field-label" for="sl-ai-max-tokens">
							<?php esc_html_e( 'Max Tokens', 'speedlens' ); ?>
						</label>
						<input
							type="number"
							id="sl-ai-max-tokens"
							name="ai_max_tokens"
							value="<?php echo esc_attr( (string) $s( 'ai_max_tokens', 1024 ) ); ?>"
							min="256"
							max="8192"
							step="64"
							class="sl-number-input"
							style="width:100px;"
						>
					</div>

					<div class="sl-field">
						<label class="sl-field-label" for="sl-ai-daily-limit">
							<?php esc_html_e( 'Daily Request Limit', 'speedlens' ); ?>
						</label>
						<input
							type="number"
							id="sl-ai-daily-limit"
							name="ai_daily_limit"
							value="<?php echo esc_attr( (string) $s( 'ai_daily_limit', 50 ) ); ?>"
							min="1"
							max="10000"
							step="1"
							class="sl-number-input"
							style="width:100px;"
						>
						<p class="sl-field-help"><?php esc_html_e( 'Maximum AI requests per day across all users.', 'speedlens' ); ?></p>
					</div>

				</div>
			</div>

			<!-- AI Usage -->
			<div class="sl-panel">
				<div class="sl-panel-header">
					<h2 class="sl-panel-title"><?php esc_html_e( 'AI Usage Today', 'speedlens' ); ?></h2>
				</div>
				<div class="sl-panel-body" id="sl-ai-usage-body" aria-live="polite">
					<div class="sl-spinner" role="status" aria-label="<?php esc_attr_e( 'Loading usage…', 'speedlens' ); ?>"></div>
				</div>
			</div>

		</div><!-- /sl-tab-ai -->

		<!-- Save button -->
		<div class="sl-settings-footer">
			<button type="submit" id="sl-save-btn" class="sl-btn sl-btn--primary sl-btn--lg">
				<span class="dashicons dashicons-saved" aria-hidden="true"></span>
				<?php esc_html_e( 'Save Settings', 'speedlens' ); ?>
			</button>
		</div>

	</form>

</div>

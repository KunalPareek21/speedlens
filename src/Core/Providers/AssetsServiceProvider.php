<?php
/**
 * Enqueues the RUM collector script on public frontend pages.
 *
 * @package SpeedLens\Core\Providers
 */

declare(strict_types=1);

namespace SpeedLens\Core\Providers;

use SpeedLens\Core\AbstractServiceProvider;
use SpeedLens\Core\Settings;

class AssetsServiceProvider extends AbstractServiceProvider {

	public function register(): void {}

	public function boot(): void {
		if ( is_admin() || wp_doing_ajax() ) {
			return;
		}
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueueRum' ] );
	}

	public function enqueueRum(): void {
		/** @var Settings $settings */
		$settings    = $this->container->make( Settings::class );
		$sample_rate = (float) $settings->get( 'rum_sample_rate', 0.25 );

		wp_enqueue_script(
			'speedlens-rum',
			SPEEDLENS_PLUGIN_URL . 'assets/js/speedlens-rum-collector.js',
			[],
			SPEEDLENS_VERSION,
			[ 'strategy' => 'defer', 'in_footer' => true ]
		);

		wp_localize_script(
			'speedlens-rum',
			'speedlensRUM',
			[
				'restBase'   => esc_url_raw( rest_url( 'speedlens/v1' ) ),
				'nonce'      => wp_create_nonce( 'speedlens_rum' ),
				'sampleRate' => $sample_rate,
			]
		);
	}
}

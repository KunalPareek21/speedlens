<?php
declare(strict_types=1);

namespace SpeedLens\Core\Providers;

use SpeedLens\Core\AbstractServiceProvider;
use SpeedLens\Admin\Dashboard;
use SpeedLens\Admin\AdminAssets;
use SpeedLens\Core\Settings;

class AdminServiceProvider extends AbstractServiceProvider {

	public function register(): void {
		$this->container->singleton(
			Dashboard::class,
			fn ( $c ) => new Dashboard( $c->make( Settings::class ) )
		);
		$this->container->singleton(
			AdminAssets::class,
			fn ( $c ) => new AdminAssets( $c->make( Settings::class ) )
		);
	}

	public function boot(): void {
		if ( ! is_admin() && ! wp_doing_ajax() ) {
			return;
		}

		/** @var Dashboard $dashboard */
		$dashboard = $this->container->make( Dashboard::class );
		add_action( 'admin_menu', array( $dashboard, 'registerMenus' ) );

		/** @var AdminAssets $assets */
		$assets = $this->container->make( AdminAssets::class );
		add_action( 'admin_enqueue_scripts', array( $assets, 'enqueue' ) );
	}
}

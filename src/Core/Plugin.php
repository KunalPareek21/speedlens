<?php
/**
 * Main plugin orchestrator.
 *
 * Boots the service container, registers all service providers in two distinct
 * passes (register, then boot), and wires up WordPress integration points.
 *
 * @package SpeedLens\Core
 */

declare(strict_types=1);

namespace SpeedLens\Core;

use SpeedLens\Core\Container\Container;
use SpeedLens\Core\Providers\AdminServiceProvider;
use SpeedLens\Core\Providers\APIServiceProvider;
use SpeedLens\Core\Providers\ProfilingServiceProvider;
use SpeedLens\Core\Providers\DatabaseServiceProvider;
use SpeedLens\Core\Providers\TelemetryServiceProvider;
use SpeedLens\Core\Providers\AIServiceProvider;
use SpeedLens\Core\Providers\AssetsServiceProvider;
use SpeedLens\Core\Providers\MonitoringServiceProvider;

/**
 * Class Plugin
 *
 * Single-entry bootstrap. All dependencies flow through service providers.
 */
final class Plugin {

	private static ?self $instance = null;
	private Container $container;
	private bool $booted = false;

	/** @var array<class-string<ServiceProviderInterface>> Ordered list of service providers. */
	private array $providers = [
		TelemetryServiceProvider::class,
		ProfilingServiceProvider::class,
		DatabaseServiceProvider::class,
		AssetsServiceProvider::class,
		MonitoringServiceProvider::class,
		AIServiceProvider::class,
		APIServiceProvider::class,
		AdminServiceProvider::class,
	];

	/** @var array<ServiceProviderInterface> Instantiated providers (single set, shared between register and boot). */
	private array $providerInstances = [];

	private function __construct() {
		$this->container = new Container();
	}

	private function __clone() {}

	public static function getInstance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Boot the plugin — called once on plugins_loaded.
	 * Instantiates each provider ONCE, runs all register() calls, then all boot() calls.
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}

		$this->booted = true;

		load_plugin_textdomain(
			'speedlens',
			false,
			dirname( SPEEDLENS_PLUGIN_BASENAME ) . '/languages'
		);

		$this->bindCoreServices();

		// Pass 1: register — build container bindings for all providers.
		foreach ( $this->providers as $class ) {
			$provider = new $class( $this->container );
			$provider->register();
			$this->providerInstances[] = $provider;
		}

		// Pass 2: boot — hook into WordPress using already-registered bindings.
		foreach ( $this->providerInstances as $provider ) {
			$provider->boot();
		}

		/**
		 * Fires after SpeedLens has fully booted.
		 *
		 * Third-party code may use this hook to safely interact with
		 * SpeedLens services after the container is populated.
		 *
		 * @param Container $container The fully initialised service container.
		 */
		do_action( 'speedlens_booted', $this->container );
	}

	/**
	 * Register fundamental services needed by all providers.
	 */
	private function bindCoreServices(): void {
		$this->container->singleton(
			Config::class,
			static fn () => new Config()
		);

		$this->container->singleton(
			'config',
			fn ( Container $c ) => $c->make( Config::class )
		);

		$this->container->singleton(
			Settings::class,
			fn ( Container $c ) => new Settings( $c->make( Config::class ) )
		);

		$this->container->singleton(
			'settings',
			fn ( Container $c ) => $c->make( Settings::class )
		);
	}

	/**
	 * Expose the service container.
	 *
	 * @internal External code should use the speedlens_container() helper when provided.
	 */
	public function getContainer(): Container {
		return $this->container;
	}
}

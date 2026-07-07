<?php
/**
 * Contract for all SpeedLens service providers.
 *
 * @package SpeedLens\Core
 */

declare(strict_types=1);

namespace SpeedLens\Core;

use SpeedLens\Core\Container\Container;

interface ServiceProviderInterface {

	public function __construct( Container $container );

	/**
	 * Register bindings into the container.
	 * No WordPress hooks should be called here.
	 */
	public function register(): void;

	/**
	 * Perform boot-time operations (register WordPress hooks etc.).
	 * Called after all providers have registered.
	 */
	public function boot(): void;
}

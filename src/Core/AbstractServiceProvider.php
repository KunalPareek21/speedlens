<?php
/**
 * Base service provider with container access.
 *
 * @package SpeedLens\Core
 */

declare(strict_types=1);

namespace SpeedLens\Core;

use SpeedLens\Core\Container\Container;

abstract class AbstractServiceProvider implements ServiceProviderInterface {

	public function __construct( protected readonly Container $container ) {}

	public function register(): void {}
	public function boot(): void {}
}

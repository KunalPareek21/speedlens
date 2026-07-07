<?php
/**
 * PSR-11 compatible container interface.
 *
 * @package SpeedLens\Core\Container
 */

declare(strict_types=1);

namespace SpeedLens\Core\Container;

interface ContainerInterface {
	public function get( string $id ): mixed;
	public function has( string $id ): bool;
	public function make( string $abstract, array $parameters = [] ): mixed;
	public function singleton( string $abstract, \Closure|string|null $concrete = null ): void;
	public function bind( string $abstract, \Closure|string|null $concrete = null, bool $shared = false ): void;
	public function instance( string $abstract, mixed $instance ): void;
}

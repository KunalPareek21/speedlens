<?php
/**
 * Lightweight PSR-11-compatible dependency injection container.
 *
 * Supports:
 *  - Singleton bindings
 *  - Transient (factory) bindings
 *  - Contextual / tagged bindings
 *  - Auto-wiring via reflection
 *
 * @package SpeedLens\Core\Container
 */

declare(strict_types=1);

namespace SpeedLens\Core\Container;

use Closure;
use ReflectionClass;
use ReflectionException;
use ReflectionNamedType;
use SpeedLens\Core\Container\Exceptions\BindingResolutionException;
use SpeedLens\Core\Container\Exceptions\EntryNotFoundException;

/**
 * Class Container
 */
class Container implements ContainerInterface {

	/** @var array<string, Closure> Factory bindings. */
	private array $bindings = [];

	/** @var array<string, mixed> Singleton instances already resolved. */
	private array $singletons = [];

	/** @var array<string, bool> Marks which bindings are singletons. */
	private array $singletonFlags = [];

	/** @var array<string, array<mixed>> Tagged groups of bindings. */
	private array $tags = [];

	/**
	 * Register a singleton binding.
	 *
	 * @param string               $abstract Abstract key or class name.
	 * @param Closure|string|null  $concrete Factory closure or concrete class name.
	 */
	public function singleton( string $abstract, Closure|string|null $concrete = null ): void {
		$this->bind( $abstract, $concrete, true );
	}

	/**
	 * Register a transient (new instance each call) binding.
	 *
	 * @param string               $abstract Abstract key or class name.
	 * @param Closure|string|null  $concrete Factory closure or concrete class name.
	 */
	public function bind( string $abstract, Closure|string|null $concrete = null, bool $shared = false ): void {
		$concrete ??= $abstract;

		if ( ! $concrete instanceof Closure ) {
			$concrete_class = $concrete;
			$concrete       = fn ( self $container ) => $container->build( $concrete_class );
		}

		$this->bindings[ $abstract ]      = $concrete;
		$this->singletonFlags[ $abstract ] = $shared;

		// If a singleton was already resolved but is being re-bound, clear it.
		unset( $this->singletons[ $abstract ] );
	}

	/**
	 * Bind an existing instance as a singleton.
	 */
	public function instance( string $abstract, mixed $instance ): void {
		$this->singletons[ $abstract ]     = $instance;
		$this->singletonFlags[ $abstract ] = true;
	}

	/**
	 * Resolve an abstract key from the container.
	 *
	 * @param string $abstract Abstract key or class name.
	 * @param array  $parameters Optional override parameters for auto-wiring.
	 *
	 * @throws EntryNotFoundException       When the abstract cannot be resolved.
	 * @throws BindingResolutionException   When the class has unresolvable dependencies.
	 */
	public function make( string $abstract, array $parameters = [] ): mixed {
		// Return existing singleton.
		if ( isset( $this->singletons[ $abstract ] ) ) {
			return $this->singletons[ $abstract ];
		}

		// Use registered binding or attempt to auto-wire.
		$concrete = $this->bindings[ $abstract ] ?? null;

		if ( null === $concrete ) {
			// Attempt direct auto-wire if the abstract looks like a class.
			if ( class_exists( $abstract ) ) {
				$instance = $this->build( $abstract, $parameters );
			} else {
				throw new EntryNotFoundException(
					"No binding found for [{$abstract}]."
				);
			}
		} else {
			$instance = $concrete( $this, $parameters );
		}

		// Cache singleton.
		if ( $this->singletonFlags[ $abstract ] ?? false ) {
			$this->singletons[ $abstract ] = $instance;
		}

		return $instance;
	}

	/**
	 * PSR-11: has().
	 */
	public function has( string $id ): bool {
		return isset( $this->bindings[ $id ] ) || isset( $this->singletons[ $id ] ) || class_exists( $id );
	}

	/**
	 * PSR-11: get().
	 */
	public function get( string $id ): mixed {
		return $this->make( $id );
	}

	/**
	 * Tag multiple abstracts under a single group name.
	 *
	 * @param array<string> $abstracts
	 */
	public function tag( array $abstracts, string $tag ): void {
		$this->tags[ $tag ] = array_merge( $this->tags[ $tag ] ?? [], $abstracts );
	}

	/**
	 * Resolve all bindings registered under a tag.
	 *
	 * @return array<mixed>
	 */
	public function tagged( string $tag ): array {
		return array_map(
			fn ( string $abstract ) => $this->make( $abstract ),
			$this->tags[ $tag ] ?? []
		);
	}

	/**
	 * Instantiate a concrete class and auto-wire its constructor dependencies.
	 *
	 * @param string $concrete Fully-qualified class name.
	 * @param array  $parameters Parameter overrides (positional or named).
	 *
	 * @throws BindingResolutionException When the class cannot be instantiated.
	 */
	public function build( string $concrete, array $parameters = [] ): mixed {
		try {
			$reflector = new ReflectionClass( $concrete );
		} catch ( ReflectionException $e ) {
			throw new BindingResolutionException(
				"Target class [{$concrete}] does not exist.",
				0,
				$e
			);
		}

		if ( ! $reflector->isInstantiable() ) {
			throw new BindingResolutionException(
				"Target [{$concrete}] is not instantiable."
			);
		}

		$constructor = $reflector->getConstructor();

		if ( null === $constructor ) {
			return new $concrete();
		}

		$dependencies = [];
		foreach ( $constructor->getParameters() as $param ) {
			$name = $param->getName();

			// Check explicit parameter override.
			if ( array_key_exists( $name, $parameters ) ) {
				$dependencies[] = $parameters[ $name ];
				continue;
			}

			$type = $param->getType();

			if ( $type instanceof ReflectionNamedType && ! $type->isBuiltin() ) {
				try {
					$dependencies[] = $this->make( $type->getName() );
				} catch ( EntryNotFoundException $e ) {
					if ( $param->isDefaultValueAvailable() ) {
						$dependencies[] = $param->getDefaultValue();
					} else {
						throw new BindingResolutionException(
							"Cannot resolve dependency [{$name}] in class [{$concrete}].",
							0,
							$e
						);
					}
				}
			} elseif ( $param->isDefaultValueAvailable() ) {
				$dependencies[] = $param->getDefaultValue();
			} else {
				throw new BindingResolutionException(
					"Cannot resolve untyped dependency [{$name}] in class [{$concrete}]."
				);
			}
		}

		return $reflector->newInstanceArgs( $dependencies );
	}

	/**
	 * Call a method or closure, auto-wiring its dependencies.
	 *
	 * @param callable|array{0:object,1:string} $callable
	 * @param array                             $parameters Explicit overrides.
	 */
	public function call( callable|array $callable, array $parameters = [] ): mixed {
		if ( is_array( $callable ) ) {
			[ $object, $method ] = $callable;
			try {
				$reflection = new \ReflectionMethod( $object, $method );
			} catch ( ReflectionException $e ) {
				throw new BindingResolutionException( "Method not found.", 0, $e );
			}
			$args = $this->resolveMethodDependencies( $reflection, $parameters );
			return $reflection->invokeArgs( $object, $args );
		}

		$reflection = new \ReflectionFunction( $callable );
		$args       = $this->resolveMethodDependencies( $reflection, $parameters );
		return $reflection->invokeArgs( $args );
	}

	/**
	 * Resolve method/function dependencies for call().
	 *
	 * @param \ReflectionFunctionAbstract $reflection
	 * @param array                       $overrides
	 * @return array<mixed>
	 */
	private function resolveMethodDependencies(
		\ReflectionFunctionAbstract $reflection,
		array $overrides = []
	): array {
		$dependencies = [];
		foreach ( $reflection->getParameters() as $param ) {
			$name = $param->getName();
			if ( array_key_exists( $name, $overrides ) ) {
				$dependencies[] = $overrides[ $name ];
				continue;
			}

			$type = $param->getType();
			if ( $type instanceof ReflectionNamedType && ! $type->isBuiltin() ) {
				$dependencies[] = $this->make( $type->getName() );
			} elseif ( $param->isDefaultValueAvailable() ) {
				$dependencies[] = $param->getDefaultValue();
			}
		}
		return $dependencies;
	}
}

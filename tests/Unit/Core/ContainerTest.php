<?php
/**
 * Unit tests for the service container.
 *
 * @package SpeedLens\Tests\Unit\Core
 */

declare(strict_types=1);

namespace SpeedLens\Tests\Unit\Core;

use PHPUnit\Framework\TestCase;
use SpeedLens\Core\Container\Container;
use SpeedLens\Core\Container\Exceptions\EntryNotFoundException;
use SpeedLens\Core\Container\Exceptions\BindingResolutionException;

class ContainerTest extends TestCase {

	private Container $container;

	protected function setUp(): void {
		$this->container = new Container();
	}

	public function test_bind_and_make_transient(): void {
		$this->container->bind( 'foo', fn () => new \stdClass() );

		$a = $this->container->make( 'foo' );
		$b = $this->container->make( 'foo' );

		$this->assertNotSame( $a, $b, 'Transient binding should return new instances.' );
	}

	public function test_singleton_returns_same_instance(): void {
		$this->container->singleton( 'bar', fn () => new \stdClass() );

		$a = $this->container->make( 'bar' );
		$b = $this->container->make( 'bar' );

		$this->assertSame( $a, $b, 'Singleton binding must return the same instance.' );
	}

	public function test_instance_binding(): void {
		$obj = new \stdClass();
		$obj->value = 42;

		$this->container->instance( 'baz', $obj );

		$resolved = $this->container->make( 'baz' );
		$this->assertSame( $obj, $resolved );
		$this->assertSame( 42, $resolved->value );
	}

	public function test_throws_for_unknown_abstract(): void {
		$this->expectException( EntryNotFoundException::class );
		$this->container->make( 'nonexistent_binding_xyz' );
	}

	public function test_has_returns_true_for_registered_binding(): void {
		$this->container->bind( 'registered', fn () => null );
		$this->assertTrue( $this->container->has( 'registered' ) );
	}

	public function test_has_returns_false_for_unregistered(): void {
		$this->assertFalse( $this->container->has( 'notregistered_xyz' ) );
	}

	public function test_auto_wiring_resolves_class(): void {
		// Container should auto-wire a class with no dependencies.
		$resolved = $this->container->make( \stdClass::class );
		$this->assertInstanceOf( \stdClass::class, $resolved );
	}

	public function test_tagged_returns_all_tagged_instances(): void {
		$this->container->bind( 'provider_a', fn () => (object)['name' => 'A'] );
		$this->container->bind( 'provider_b', fn () => (object)['name' => 'B'] );
		$this->container->tag( ['provider_a', 'provider_b'], 'providers' );

		$all = $this->container->tagged( 'providers' );
		$this->assertCount( 2, $all );
	}
}

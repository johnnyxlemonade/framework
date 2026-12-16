<?php

declare(strict_types=1);

namespace Lemonade\Framework\Tests\Unit\Container;

use Lemonade\Framework\Container\Container;
use Lemonade\Framework\Container\ContainerBuilder;
use Lemonade\Framework\Container\Exception\ContainerException;
use Lemonade\Framework\Container\Exception\ServiceNotFoundException;
use Lemonade\Framework\Container\ScopeKind;
use PHPUnit\Framework\TestCase;

interface TestContractInterface
{
    public function id(): string;
}

final class TestContractImplementation implements TestContractInterface
{
    public function id(): string
    {
        return 'impl';
    }
}

final class NeedsInterfaceWithoutBinding
{
    public function __construct(
        public readonly TestContractInterface $dependency,
    ) {}
}

final class NeedsInterfaceWithBinding
{
    public function __construct(
        public readonly TestContractInterface $dependency,
    ) {}
}

final class PlainConcreteClass
{
    public function id(): string
    {
        return 'plain';
    }
}

abstract class NonInstantiableClass {}

final class DependencyClass
{
    public function value(): string
    {
        return 'dep';
    }
}

final class NeedsConcreteDependency
{
    public function __construct(
        public readonly DependencyClass $dependency,
    ) {}
}

final class NeedsDefaultScalarValue
{
    public function __construct(
        public readonly string $name = 'default-name',
    ) {}
}

interface DefaultObjectContract
{
    public function value(): int;

    public function setValue(int $value): void;
}

final class MutableDefaultObject implements DefaultObjectContract
{
    public int $state = 0;

    public function value(): int
    {
        return $this->state;
    }

    public function setValue(int $value): void
    {
        $this->state = $value;
    }
}

final class CountingDefaultObject implements DefaultObjectContract
{
    public static int $instances = 0;

    private int $state = 0;

    public function __construct()
    {
        self::$instances++;
    }

    public function value(): int
    {
        return $this->state;
    }

    public function setValue(int $value): void
    {
        $this->state = $value;
    }
}

final class NeedsDefaultObject
{
    public function __construct(
        public readonly DefaultObjectContract $dependency = new MutableDefaultObject(),
    ) {}
}

final class NeedsDefaultInterfaceObject
{
    public function __construct(
        public readonly DefaultObjectContract $dependency = new MutableDefaultObject(),
    ) {}
}

final class NeedsBoundInterfaceWithDefaultObject
{
    public function __construct(
        public readonly DefaultObjectContract $dependency = new CountingDefaultObject(),
    ) {}
}

final class NeedsOptionalNonInstantiableDependency
{
    public function __construct(
        public readonly ?\Closure $callback = null,
    ) {}
}

final class SingletonDependency
{
    public function __construct(
        public readonly string $id = 'singleton-dependency',
    ) {}
}

final class NeedsSingletonDependency
{
    public function __construct(
        public readonly SingletonDependency $dependency,
    ) {}
}

final class InvokableFactory
{
    public function __invoke(): \stdClass
    {
        return new \stdClass();
    }
}

final class ContainerTest extends TestCase
{
    public function testIsBoundReturnsTrueOnlyForExplicitBinding(): void
    {
        $container = new Container();
        $container->singleton('service.id', new \stdClass());

        self::assertTrue($container->isBound('service.id'));
        self::assertFalse($container->isBound(PlainConcreteClass::class));
    }

    public function testHasReturnsTrueForExplicitBinding(): void
    {
        $container = new Container();
        $container->singleton('service.id', new \stdClass());

        self::assertTrue($container->has('service.id'));
    }

    public function testHasReturnsFalseForAnUnregisteredAutowireCandidate(): void
    {
        $container = new Container();

        self::assertFalse($container->has(PlainConcreteClass::class));
    }

    public function testIsBoundReturnsFalseForExistingButUnboundConcreteClass(): void
    {
        $container = new Container();

        self::assertFalse($container->isBound(PlainConcreteClass::class));
    }

    public function testInterfaceDependencyWithoutBindingThrows(): void
    {
        $container = new Container();

        $this->expectException(ServiceNotFoundException::class);
        $container->get(NeedsInterfaceWithoutBinding::class);
    }

    public function testInterfaceDependencyWithBindingResolves(): void
    {
        $container = new Container();
        $container->singleton(TestContractInterface::class, TestContractImplementation::class);

        $resolved = $container->get(NeedsInterfaceWithBinding::class);

        self::assertInstanceOf(NeedsInterfaceWithBinding::class, $resolved);
        self::assertInstanceOf(TestContractImplementation::class, $resolved->dependency);
    }

    public function testSetReturnsNewInstanceOnEachGetWhenFactoryCreatesNewObject(): void
    {
        $container = new Container();
        $container->set('factory.service', static fn(): \stdClass => new \stdClass());

        $first = $container->get('factory.service');
        $second = $container->get('factory.service');

        self::assertNotSame($first, $second);
    }

    public function testSingletonReturnsSameInstanceOnRepeatedGet(): void
    {
        $container = new Container();
        $container->singleton('singleton.service', static fn(): \stdClass => new \stdClass());

        $first = $container->get('singleton.service');
        $second = $container->get('singleton.service');

        self::assertSame($first, $second);
    }

    public function testSingletonWithObjectInstanceReturnsSameObject(): void
    {
        $container = new Container();
        $instance = new \stdClass();
        $container->singleton('singleton.object', $instance);

        $first = $container->get('singleton.object');
        self::assertInstanceOf(\stdClass::class, $first);
        $first->value = 'shared';

        $second = $container->get('singleton.object');
        self::assertInstanceOf(\stdClass::class, $second);
        self::assertSame('shared', $second->value);
    }

    public function testInstanceRegistrationReturnsTheExactExistingObject(): void
    {
        $container = new Container();
        $instance = new \stdClass();
        $container->instance('existing.instance', $instance);

        self::assertSame(
            [spl_object_id($instance), spl_object_id($instance)],
            [
                spl_object_id($container->get('existing.instance')),
                spl_object_id($container->get('existing.instance')),
            ],
        );
    }

    public function testScopedFactoryCreatesOneInstancePerScope(): void
    {
        $container = new Container();
        $container->scoped('scoped.factory', static fn(): \stdClass => new \stdClass());
        $firstScope = $container->beginScope(ScopeKind::Request);
        $secondScope = $container->beginScope(ScopeKind::Request);

        $first = $firstScope->get('scoped.factory');
        self::assertSame($first, $firstScope->get('scoped.factory'));
        self::assertNotSame($first, $secondScope->get('scoped.factory'));

        $firstScope->close();
        $secondScope->close();
    }

    public function testExplicitlyBoundServiceCanBeTaggedAndResolved(): void
    {
        $container = new Container();
        $service = new \stdClass();
        $container->set('tagged.service', $service);
        $container->tag('tagged.service', 'capability.example');

        self::assertSame(['tagged.service' => $service], $this->taggedServices($container->tagged('capability.example')));
    }

    public function testUnboundServiceCannotBeTagged(): void
    {
        $container = new Container();

        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage('must be explicitly bound');
        $container->tag('unbound.service', 'capability.example');
    }

    public function testRejectsDuplicateTagForTheSameService(): void
    {
        $container = new Container();
        $container->singleton('tagged.service', new \stdClass());
        $container->tag('tagged.service', 'capability.example');

        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage('already tagged');
        $container->tag('tagged.service', 'capability.example');
    }

    public function testTagNormalizesWhitespaceAndRejectsAnEmptyTag(): void
    {
        $container = new Container();
        $service = new \stdClass();
        $container->singleton('tagged.service', $service);
        $container->tag('tagged.service', ' capability.example ');

        self::assertSame(['tagged.service' => $service], $this->taggedServices($container->tagged('capability.example')));

        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage('must not be empty');
        $container->tag('tagged.service', ' ');
    }

    public function testServiceCanHaveMultipleTagsAndTagKeepsDeclarationOrder(): void
    {
        $container = new Container();
        $first = new \stdClass();
        $second = new \stdClass();
        $container->singleton('tagged.first', $first);
        $container->singleton('tagged.second', $second);
        $container->tag('tagged.first', 'capability.first');
        $container->tag('tagged.first', 'capability.second');
        $container->tag('tagged.second', 'capability.first');

        self::assertSame(
            ['tagged.first' => $first, 'tagged.second' => $second],
            $this->taggedServices($container->tagged('capability.first')),
        );
        self::assertSame(['tagged.first' => $first], $this->taggedServices($container->tagged('capability.second')));
    }

    public function testTaggedResolutionPreservesSingletonIdentity(): void
    {
        $container = new Container();
        $container->singleton('tagged.singleton', static fn(): \stdClass => new \stdClass());
        $container->tag('tagged.singleton', 'capability.example');

        $services = $this->taggedServices($container->tagged('capability.example'));

        self::assertSame($container->get('tagged.singleton'), $services['tagged.singleton']);
    }

    public function testSingletonTaggedUsesTheStandardBindingAndTagContracts(): void
    {
        $container = new Container();
        $container->singletonTagged('tagged.singleton', static fn(): \stdClass => new \stdClass(), 'capability.first', 'capability.second');

        $first = $this->taggedServices($container->tagged('capability.first'));
        $second = $this->taggedServices($container->tagged('capability.second'));

        self::assertSame($container->get('tagged.singleton'), $first['tagged.singleton']);
        self::assertSame($first['tagged.singleton'], $second['tagged.singleton']);
    }

    public function testTaggedServicesMustResolveToObjects(): void
    {
        $container = new Container();
        $container->singleton('tagged.scalar', static fn(): string => 'not-an-object');
        $container->tag('tagged.scalar', 'capability.example');

        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage('must resolve to an object');
        self::assertSame([], $this->taggedServices($container->tagged('capability.example')));
    }

    /**
     * @param iterable<string, object> $services
     * @return array<string, object>
     */
    private function taggedServices(iterable $services): array
    {
        $resolved = [];

        foreach ($services as $serviceId => $service) {
            $resolved[$serviceId] = $service;
        }

        return $resolved;
    }

    public function testSetAfterExistingSingletonInvalidatesStoredInstance(): void
    {
        $container = new Container();
        $container->singleton('service', static fn(): \stdClass => new \stdClass());

        $first = $container->get('service');
        $container->set('service', static fn(): \stdClass => new \stdClass());
        $second = $container->get('service');

        self::assertNotSame($first, $second);
    }

    public function testRebindingTaggedServicePreservesItsTag(): void
    {
        $container = new Container();
        $container->singleton('tagged.service', static fn(): \stdClass => new \stdClass());
        $container->tag('tagged.service', 'capability.example');
        $container->set('tagged.service', static fn(): \stdClass => new \stdClass());

        self::assertArrayHasKey(
            'tagged.service',
            $this->taggedServices($container->tagged('capability.example')),
        );
    }

    public function testGetForMissingServiceThrowsServiceNotFoundException(): void
    {
        $container = new Container();

        $this->expectException(ServiceNotFoundException::class);
        $container->get('missing.service');
    }

    public function testGetForNonInstantiableClassThrowsContainerException(): void
    {
        $container = new Container();

        $this->expectException(ContainerException::class);
        $container->get(NonInstantiableClass::class);
    }

    public function testConcreteConstructorDependencyIsAutowired(): void
    {
        $container = new Container();

        $resolved = $container->get(NeedsConcreteDependency::class);

        self::assertInstanceOf(NeedsConcreteDependency::class, $resolved);
        self::assertInstanceOf(DependencyClass::class, $resolved->dependency);
        self::assertSame('dep', $resolved->dependency->value());
    }

    public function testUnboundConcreteClassIsAutowiredAsTransient(): void
    {
        $errorLog = tempnam(sys_get_temp_dir(), 'lemonade-container-error-log-');
        self::assertIsString($errorLog);

        $previousErrorLog = ini_get('error_log');
        $previousLogErrors = ini_get('log_errors');
        ini_set('error_log', $errorLog);
        ini_set('log_errors', '1');

        try {
            $container = new Container();
            $first = $container->get(PlainConcreteClass::class);
            $second = $container->get(PlainConcreteClass::class);

            self::assertInstanceOf(PlainConcreteClass::class, $first);
            self::assertNotSame($first, $second);
            self::assertSame('', (string) file_get_contents($errorLog));
        } finally {
            ini_set('error_log', is_string($previousErrorLog) ? $previousErrorLog : '');
            ini_set('log_errors', is_string($previousLogErrors) ? $previousLogErrors : '1');
            @unlink($errorLog);
        }
    }

    public function testClassStringBindingResolvesConcreteImplementation(): void
    {
        $container = new Container();
        $container->singleton('plain.service', PlainConcreteClass::class);

        $resolved = $container->get('plain.service');

        self::assertInstanceOf(PlainConcreteClass::class, $resolved);
    }

    public function testInvokableFactoryBindingReturnsNewInstancePerGet(): void
    {
        $container = new Container();
        $container->set('invokable.factory', new InvokableFactory());

        $first = $container->get('invokable.factory');
        $second = $container->get('invokable.factory');

        self::assertInstanceOf(\stdClass::class, $first);
        self::assertInstanceOf(\stdClass::class, $second);
        self::assertNotSame($first, $second);
    }

    public function testDefaultConstructorValueIsUsedForUnresolvableBuiltinParameter(): void
    {
        $container = new Container();

        $resolved = $container->get(NeedsDefaultScalarValue::class);

        self::assertSame('default-name', $resolved->name);
    }

    public function testTransientConsumersReceiveDistinctDefaultObjects(): void
    {
        $container = new Container();

        $first = $container->get(NeedsDefaultObject::class);
        $second = $container->get(NeedsDefaultObject::class);

        self::assertNotSame($first, $second);
        self::assertNotSame($first->dependency, $second->dependency);
    }

    public function testMutableDefaultObjectStateIsIsolatedBetweenTransientConsumers(): void
    {
        $container = new Container();

        $first = $container->get(NeedsDefaultObject::class);
        $first->dependency->setValue(42);
        $second = $container->get(NeedsDefaultObject::class);

        self::assertSame(42, $first->dependency->value());
        self::assertSame(0, $second->dependency->value());
    }

    public function testUnboundInterfaceReceivesDistinctDefaultImplementations(): void
    {
        $container = new Container();

        $first = $container->get(NeedsDefaultInterfaceObject::class);
        $second = $container->get(NeedsDefaultInterfaceObject::class);

        self::assertInstanceOf(MutableDefaultObject::class, $first->dependency);
        self::assertNotSame($first->dependency, $second->dependency);
    }

    public function testExplicitBindingTakesPrecedenceWithoutEvaluatingDefaultObject(): void
    {
        CountingDefaultObject::$instances = 0;
        $container = new Container();
        $bound = new MutableDefaultObject();
        $container->singleton(DefaultObjectContract::class, $bound);

        $resolved = $container->get(NeedsBoundInterfaceWithDefaultObject::class);

        self::assertSame($bound, $resolved->dependency);
        self::assertSame(0, CountingDefaultObject::$instances);
    }

    public function testSingletonConsumerRetainsItsDefaultObjectIdentity(): void
    {
        $container = new Container();
        $container->singleton(NeedsDefaultObject::class, NeedsDefaultObject::class);

        $first = $container->get(NeedsDefaultObject::class);
        $second = $container->get(NeedsDefaultObject::class);

        self::assertSame($first, $second);
        self::assertSame($first->dependency, $second->dependency);
    }

    public function testNullableSingletonFactoryIsEvaluatedOnlyOnce(): void
    {
        $calls = 0;
        $container = new Container();
        $container->singleton('nullable.singleton', static function () use (&$calls): null {
            $calls++;

            return null;
        });

        self::assertNull($container->get('nullable.singleton'));
        self::assertNull($container->get('nullable.singleton'));
        self::assertSame(1, $calls);
    }

    public function testNullableScopedFactoryIsEvaluatedOncePerScope(): void
    {
        $calls = 0;
        $container = new Container();
        $container->scoped('nullable.scoped', static function () use (&$calls): null {
            $calls++;

            return null;
        });
        $firstScope = $container->beginScope(ScopeKind::Request);
        $secondScope = $container->beginScope(ScopeKind::Request);

        self::assertNull($firstScope->get('nullable.scoped'));
        self::assertNull($firstScope->get('nullable.scoped'));
        self::assertNull($secondScope->get('nullable.scoped'));
        self::assertSame(2, $calls);

        $firstScope->close();
        $secondScope->close();
    }

    public function testNullableTransientFactoryIsEvaluatedForEveryResolution(): void
    {
        $calls = 0;
        $container = new Container();
        $container->set('nullable.transient', static function () use (&$calls): null {
            $calls++;

            return null;
        });

        self::assertNull($container->get('nullable.transient'));
        self::assertNull($container->get('nullable.transient'));
        self::assertSame(2, $calls);
    }

    public function testFailedSingletonInitializationIsRetried(): void
    {
        $calls = 0;
        $container = new Container();
        $container->singleton('retry.singleton', static function () use (&$calls): null {
            $calls++;
            if ($calls === 1) {
                throw new \RuntimeException('initialization failed');
            }

            return null;
        });

        try {
            $container->get('retry.singleton');
            self::fail('Expected the first initialization to fail.');
        } catch (\RuntimeException $exception) {
            self::assertSame('initialization failed', $exception->getMessage());
        }

        self::assertNull($container->get('retry.singleton'));
        self::assertSame(2, $calls);
    }

    public function testDefaultConstructorValueIsUsedForUnboundNonInstantiableClass(): void
    {
        $container = new Container();

        $resolved = $container->get(NeedsOptionalNonInstantiableDependency::class);

        self::assertNull($resolved->callback);
    }

    public function testAutowiringPlanIsReusedAcrossRepeatedBuilds(): void
    {
        $container = new Container();

        $container->get(NeedsConcreteDependency::class);
        $firstPlanCount = count($this->buildPlans($container));
        $firstPlan = $this->autowiringPlan($container, NeedsConcreteDependency::class);
        $firstReflection = $firstPlan['reflection'];

        $container->get(NeedsConcreteDependency::class);
        $secondPlanCount = count($this->buildPlans($container));
        $secondPlan = $this->autowiringPlan($container, NeedsConcreteDependency::class);
        $secondReflection = $secondPlan['reflection'];

        self::assertSame($firstPlanCount, $secondPlanCount);
        self::assertSame($firstReflection, $secondReflection);
        self::assertArrayHasKey(NeedsConcreteDependency::class, $this->buildPlans($container));
        self::assertArrayHasKey(DependencyClass::class, $this->buildPlans($container));
    }

    public function testSingletonDependencyIsReusedAcrossTransientConsumers(): void
    {
        $container = new Container();
        $container->singleton(SingletonDependency::class, SingletonDependency::class);

        $first = $container->get(NeedsSingletonDependency::class);
        $second = $container->get(NeedsSingletonDependency::class);

        self::assertNotSame($first, $second);
        self::assertSame($first->dependency, $second->dependency);
    }

    public function testCircularDependencyThrowsWithFullDependencyChain(): void
    {
        $container = new Container();

        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage(
            'Circular dependency detected: Lemonade\Framework\Tests\Unit\Container\CircularDependencyA -> Lemonade\Framework\Tests\Unit\Container\CircularDependencyB -> Lemonade\Framework\Tests\Unit\Container\CircularDependencyA',
        );

        $container->get(CircularDependencyA::class);
    }

    public function testMissingClassLookupCachesNegativeExistenceResult(): void
    {
        $container = new Container();

        try {
            $container->get('Missing\\ClassName');
            self::fail('Expected missing service exception.');
        } catch (ServiceNotFoundException $exception) {
            self::assertSame('Service "Missing\\ClassName" was not found.', $exception->getMessage());
        }

        $cache = $this->classExistenceCache($container);

        self::assertArrayHasKey('Missing\\ClassName', $cache);
        self::assertFalse($cache['Missing\\ClassName']);

        try {
            $container->get('Missing\\ClassName');
            self::fail('Expected missing service exception.');
        } catch (ServiceNotFoundException $exception) {
            self::assertSame('Service "Missing\\ClassName" was not found.', $exception->getMessage());
        }

        self::assertSame($cache, $this->classExistenceCache($container));
    }

    public function testMissingInterfaceLookupCachesNegativeExistenceResult(): void
    {
        $container = new Container();
        $method = new \ReflectionMethod($container, 'interfaceExists');

        self::assertFalse($method->invoke($container, 'Missing\\InterfaceName'));

        $cache = $this->interfaceExistenceCache($container);

        self::assertArrayHasKey('Missing\\InterfaceName', $cache);
        self::assertFalse($cache['Missing\\InterfaceName']);
        self::assertFalse($method->invoke($container, 'Missing\\InterfaceName'));
        self::assertSame($cache, $this->interfaceExistenceCache($container));
    }

    public function testExistingClassAndInterfaceExistenceCachesStayFunctional(): void
    {
        $container = new Container();
        $classMethod = new \ReflectionMethod($container, 'classExists');
        $interfaceMethod = new \ReflectionMethod($container, 'interfaceExists');

        self::assertTrue($classMethod->invoke($container, PlainConcreteClass::class));
        self::assertTrue($interfaceMethod->invoke($container, TestContractInterface::class));

        $classCache = $this->classExistenceCache($container);
        $interfaceCache = $this->interfaceExistenceCache($container);

        self::assertTrue($classCache[PlainConcreteClass::class]);
        self::assertTrue($interfaceCache[TestContractInterface::class]);
    }

    /**
     * @return array<class-string, mixed>
     */
    private function buildPlans(Container $container): array
    {
        $property = new \ReflectionProperty($container, 'buildPlans');

        /** @var array<class-string, mixed> $plans */
        $plans = $property->getValue($container);

        return $plans;
    }

    /**
     * @param class-string $className
     * @return array{reflection: \ReflectionClass<object>}
     */
    private function autowiringPlan(Container $container, string $className): array
    {
        $plan = $this->buildPlans($container)[$className] ?? null;

        self::assertIsArray($plan);
        self::assertArrayHasKey('reflection', $plan);
        self::assertInstanceOf(\ReflectionClass::class, $plan['reflection']);

        /** @var array{reflection: \ReflectionClass<object>} $plan */
        return $plan;
    }

    /**
     * @return array<string, bool>
     */
    private function classExistenceCache(Container $container): array
    {
        $property = new \ReflectionProperty($container, 'classExistenceCache');

        /** @var array<string, bool> $cache */
        $cache = $property->getValue($container);

        return $cache;
    }

    /**
     * @return array<string, bool>
     */
    private function interfaceExistenceCache(Container $container): array
    {
        $property = new \ReflectionProperty($container, 'interfaceExistenceCache');

        /** @var array<string, bool> $cache */
        $cache = $property->getValue($container);

        return $cache;
    }
}

final class CircularDependencyA
{
    public function __construct(
        public readonly CircularDependencyB $dependency,
    ) {}
}

final class CircularDependencyB
{
    public function __construct(
        public readonly CircularDependencyA $dependency,
    ) {}
}

namespace App\Services;

final class ContainerAutowireFallbackService {}

namespace Vendor\Package;

final class ContainerExternalService {}

final class ContainerExternalMiddleware {}

namespace Lemonade\Framework\Tests\Unit\Container\Fixtures;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class ContainerDiagnosticManager {}

final class ContainerDiagnosticRegistry {}

final class ContainerDiagnosticFactory {}

final class ContainerDiagnosticResolver {}

final class ContainerDiagnosticMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        return $handler->handle($request);
    }
}

namespace App\Models;

final class ContainerAutowireFallbackModel {}

namespace App\Auth;

final class ContainerAutowireFallbackAuthenticator {}

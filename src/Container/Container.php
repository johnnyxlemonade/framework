<?php

declare(strict_types=1);

/*
 * This file is part of the Lemonade Framework.
 *
 * (c) Jan Mudrak <honzamudrak@gmail.com>
 *
 * This source file is licensed under the Apache License, Version 2.0.
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Lemonade\Framework\Container;

use Lemonade\Framework\Container\Definition\ClassTarget;
use Lemonade\Framework\Container\Definition\DefinitionTarget;
use Lemonade\Framework\Container\Definition\FactoryTarget;
use Lemonade\Framework\Container\Definition\InstanceTarget;
use Lemonade\Framework\Container\Exception\AliasTargetNotFoundException;
use Lemonade\Framework\Container\Exception\ContainerException;
use Lemonade\Framework\Container\Exception\ContainerFrozenException;
use Lemonade\Framework\Container\Exception\InvalidContextualBindingException;
use Lemonade\Framework\Container\Exception\InvalidServiceDecoratorException;
use Lemonade\Framework\Container\Exception\ScopedServiceRequestedFromRootException;
use Lemonade\Framework\Container\Exception\ServiceNotFoundException;
use Lemonade\Framework\Container\Exception\SingletonDependsOnScopedServiceException;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionParameter;

/**
 * Resolves concrete object graphs through reflection while keeping explicit definitions and their
 * lifecycle caches in one root-owned runtime container.
 */
final class Container implements ContainerInterface, ContainerBuilderInterface, ScopeFactoryInterface, TaggedServicesInterface
{
    private ContainerBuilder $builder;
    private ?CompiledContainerPlan $compiledPlan = null;

    /**
     * @var array<string, mixed>
     */
    private array $instances = [];

    /**
     * @var array<string, bool>
     */
    private array $classExistenceCache = [];

    /**
     * @var array<string, bool>
     */
    private array $interfaceExistenceCache = [];

    /**
     * @var array<string, array{
     *     reflection: ReflectionClass<object>,
     *     hasConstructor: bool,
     *     parameters: list<array{
     *         name: string,
     *         kind: 'class'|'interface'|'unresolvable',
     *         dependency: class-string|null,
     *         defaultParameter: ReflectionParameter|null
     *     }>
     * }>
     */
    private array $buildPlans = [];

    /** @var array<string, array<string, mixed>> */
    private array $scalarDefaultValues = [];

    /**
     * @var list<string>
     */
    private array $classResolutionStack = [];

    /**
     * Canonical service IDs currently being resolved through get().
     *
     * @var list<string>
     */
    private array $serviceResolutionStack = [];

    /** @var list<ServiceLifetime> */
    private array $serviceLifetimeStack = [];

    /**
     * Initializes the root definition builder and exposes this container through the runtime contract.
     */
    public function __construct(?ContainerBuilder $builder = null)
    {
        $this->builder = $builder ?? new ContainerBuilder();
        $this->builder->instance(ContainerInterface::class, $this);
    }

    /**
     * Registers a transient definition that is rebuilt for each resolution.
     *
     * @param class-string|non-empty-string $id
     * @param callable(ContainerInterface):mixed|object|non-empty-string $concrete
     */
    public function set(string $id, callable|object|string $concrete): void
    {
        $this->assertMutable();
        $this->builder->set($id, $concrete);
        $this->definitionChanged($id);
    }

    /**
     * Registers a root-owned definition whose resolved value retains identity for this container.
     *
     * @param class-string|non-empty-string $id
     * @param callable(ContainerInterface):mixed|object|non-empty-string $concrete
     */
    public function singleton(string $id, callable|object|string $concrete): void
    {
        $this->assertMutable();
        $this->builder->singleton($id, $concrete);
        $this->definitionChanged($id);
    }

    /**
     * Registers a definition whose resolved value is retained only by an active scope.
     *
     * @param class-string|non-empty-string $id
     * @param callable(ContainerInterface):mixed|object|non-empty-string $concrete
     */
    public function scoped(string $id, callable|object|string $concrete): void
    {
        $this->assertMutable();
        $this->builder->scoped($id, $concrete);
        $this->definitionChanged($id);
    }

    /**
     * Opens an isolated runtime scope for request, command, or job-local instances.
     */
    public function beginScope(ScopeKind $kind): ScopedContainerInterface
    {
        return new ScopedContainer($this, $kind);
    }

    /**
     * Registers a transient definition using the same behavior as {@see set()}.
     */
    public function transient(string $id, callable|object|string $concrete): void
    {
        $this->set($id, $concrete);
    }

    /**
     * Registers an existing object as the canonical root-owned service value.
     */
    public function instance(string $id, object $instance): void
    {
        $this->assertMutable();
        $this->builder->instance($id, $instance);
        $this->definitionChanged($id);
    }

    /**
     * Maps an alternate service ID to the target definition without creating another lifecycle cache.
     *
     * @param non-empty-string $alias
     * @param non-empty-string $target
     */
    public function alias(string $alias, string $target): void
    {
        $this->assertMutable();
        $this->builder->alias($alias, $target);
        $this->compiledPlan = null;
    }

    /**
     * Adds a wrapper that is applied whenever the explicitly defined target service resolves.
     *
     * @param class-string|non-empty-string $serviceId
     * @param class-string<ServiceDecoratorInterface>|callable(ContainerInterface, mixed):mixed $decorator
     */
    public function decorate(string $serviceId, string|callable $decorator, int $priority = 0): void
    {
        $this->assertMutable();
        $canonicalId = $this->compiledPlan()->canonicalId($serviceId);
        $this->builder->decorate($serviceId, $decorator, $priority);
        $this->definitionChanged($canonicalId);
    }

    /**
     * Updates the definition plan for future resolutions while preserving existing singleton identities.
     *
     * @param class-string|string $consumer
     */
    public function when(string $consumer): ContextualBindingBuilder
    {
        $this->assertMutable();
        return $this->builder->contextualBindingBuilder($consumer, function (): void {
            $this->compiledPlan = null;
        });
    }

    /**
     * Returns the current immutable definition snapshot without closing registration.
     */
    public function compile(): CompiledContainerPlan
    {
        return $this->compiledPlan();
    }

    /**
     * Finalizes definitions and returns the plan used by subsequent runtime resolution.
     */
    public function freeze(): CompiledContainerPlan
    {
        if ($this->builder->isFrozen()) {
            return $this->compiledPlan();
        }

        $this->compiledPlan = $this->builder->freeze();

        return $this->compiledPlan;
    }

    /**
     * Reports whether definition mutations are permanently prohibited.
     */
    public function isFrozen(): bool
    {
        return $this->builder->isFrozen();
    }

    /**
     * Registers one root-owned service and declares its membership in each supplied tagged collection.
     */
    public function singletonTagged(string $id, callable|object|string $concrete, string ...$tags): void
    {
        $this->assertMutable();
        $this->singleton($id, $concrete);

        foreach ($tags as $tag) {
            $this->tag($id, $tag);
        }
    }

    /**
     * Adds an explicit definition to a named collection capability.
     */
    public function tag(string $serviceId, string $tag): void
    {
        $this->assertMutable();
        $this->builder->tag($serviceId, $tag);
        $this->compiledPlan = null;
    }

    /**
     * Resolves the root-visible members of a named collection in declaration order.
     *
     * @return iterable<string, object>
     */
    public function tagged(string $tag): iterable
    {
        return $this->taggedFor($this, $tag);
    }

    /**
     * Resolves a named collection against the supplied scope so scoped members retain scope-local identity.
     *
     * @return iterable<string, object>
     */
    public function taggedInScope(ScopedContainer $scope, string $tag): iterable
    {
        return $this->taggedFor($scope, $tag);
    }

    /** @return iterable<string, object> */
    private function taggedFor(ContainerInterface $runtimeContainer, string $tag): iterable
    {
        $normalizedTag = trim($tag);
        if ($normalizedTag === '') {
            throw new ContainerException('Service tag must not be empty.');
        }

        $serviceIds = $this->compiledPlan()->taggedServiceIds($normalizedTag);

        return $this->resolveTagged($runtimeContainer, $normalizedTag, $serviceIds);
    }

    /**
     * Reports only whether an explicit definition exists after alias canonicalization.
     *
     * @param class-string|string $id
     */
    public function has(string $id): bool
    {
        $plan = $this->compiledPlan();
        $canonicalId = $plan->canonicalId($id);

        return $plan->hasDefinition($canonicalId);
    }

    /**
     * Reports whether an ID has an explicit definition, alias, or already resolved root singleton.
     *
     * @param class-string|string $id
     */
    public function isBound(string $id): bool
    {
        $plan = $this->compiledPlan();
        $canonicalId = $plan->canonicalId($id);

        return isset($this->instances[$canonicalId]) || $plan->hasDefinition($canonicalId) || $plan->hasAlias($id);
    }

    /**
     * Resolves an explicit definition or autowires an instantiable concrete class as a transient value.
     *
     * @template T of object
     *
     * @param class-string<T>|string $id
     * @return ($id is class-string<T> ? T : mixed)
     */
    public function get(string $id): mixed
    {
        return $this->resolveService($this, $id);
    }

    /**
     * Resolves a service using the supplied active scope for scoped dependencies and instances.
     */
    public function getInScope(ScopedContainer $scope, string $id): mixed
    {
        return $this->resolveService($scope, $id);
    }

    /**
     * Rejects a singleton resolution chain that attempts to capture a scope-local value.
     */
    public function assertScopeLocalServiceCanResolve(string $id): void
    {
        if (!in_array(ServiceLifetime::Singleton, $this->serviceLifetimeStack, true)) {
            return;
        }

        $chain = [...$this->serviceResolutionStack, $id];

        throw new SingletonDependsOnScopedServiceException(sprintf(
            'Singleton service resolution cannot depend on scope-local service "%s": %s',
            $id,
            implode(' -> ', $chain),
        ));
    }

    private function resolveService(ContainerInterface $runtimeContainer, string $id): mixed
    {
        $plan = $this->compiledPlan();
        $canonicalId = $plan->canonicalId($id);

        $definition = $plan->definition($canonicalId);

        if ($definition?->lifetime === ServiceLifetime::Singleton && array_key_exists($canonicalId, $this->instances)) {
            return $this->instances[$canonicalId];
        }

        $scope = $runtimeContainer instanceof ScopedContainer ? $runtimeContainer : null;
        if ($definition?->lifetime === ServiceLifetime::Scoped) {
            $scope = $this->scopedContainerFor($canonicalId, $scope);

            if ($scope->hasInstance($canonicalId)) {
                return $scope->instance($canonicalId);
            }
        }

        $this->beginServiceResolution(
            $canonicalId,
            $definition === null ? ServiceLifetime::Transient : $definition->lifetime,
        );

        try {
            if ($definition === null) {
                if (!$this->classExists($canonicalId)) {
                    if ($plan->hasAlias($id)) {
                        throw new AliasTargetNotFoundException(sprintf(
                            'Service alias "%s" resolves to "%s", but the target service was not found.',
                            $id,
                            $canonicalId,
                        ));
                    }

                    throw new ServiceNotFoundException(sprintf(
                        'Service "%s" was not found.',
                        $canonicalId,
                    ));
                }

                return $this->build($canonicalId, $runtimeContainer);
            }

            $resolutionContainer = $definition->lifetime === ServiceLifetime::Singleton
                ? $this
                : $runtimeContainer;
            $resolved = $this->resolve($definition->target, $resolutionContainer);
            $resolved = $this->applyDecorators($resolutionContainer, $plan->decorators($canonicalId), $resolved);

            if ($definition->lifetime === ServiceLifetime::Singleton) {
                $this->instances[$canonicalId] = $resolved;
            } elseif ($definition->lifetime === ServiceLifetime::Scoped) {
                assert($scope instanceof ScopedContainer);
                $scope->storeInstance($canonicalId, $resolved);
            }

            return $resolved;
        } finally {
            array_pop($this->serviceResolutionStack);
            array_pop($this->serviceLifetimeStack);
        }
    }

    private function beginServiceResolution(string $canonicalId, ServiceLifetime $lifetime): void
    {
        if (in_array($canonicalId, $this->serviceResolutionStack, true)) {
            $chain = [...$this->serviceResolutionStack, $canonicalId];

            throw new ContainerException(sprintf(
                'Circular dependency detected: %s',
                implode(' -> ', $chain),
            ));
        }

        $this->serviceResolutionStack[] = $canonicalId;
        $this->serviceLifetimeStack[] = $lifetime;
    }

    private function scopedContainerFor(string $canonicalId, ?ScopedContainer $scope): ScopedContainer
    {
        if (in_array(ServiceLifetime::Singleton, $this->serviceLifetimeStack, true)) {
            $chain = [...$this->serviceResolutionStack, $canonicalId];

            throw new SingletonDependsOnScopedServiceException(sprintf(
                'Singleton service resolution cannot depend on scoped service "%s": %s',
                $canonicalId,
                implode(' -> ', $chain),
            ));
        }

        if ($scope === null) {
            throw new ScopedServiceRequestedFromRootException(sprintf(
                'Scoped service "%s" can only be resolved from an active scope.',
                $canonicalId,
            ));
        }

        return $scope;
    }

    private function resolve(DefinitionTarget $target, ContainerInterface $runtimeContainer): mixed
    {
        if ($target instanceof FactoryTarget) {
            return ($target->factory)($runtimeContainer);
        }

        if ($target instanceof InstanceTarget) {
            return $target->instance;
        }

        if (!$target instanceof ClassTarget || !$this->classExists($target->className)) {
            throw new ServiceNotFoundException(sprintf(
                'Service "%s" was not found.',
                $target instanceof ClassTarget ? $target->className : get_debug_type($target),
            ));
        }

        return $this->build($target->className, $runtimeContainer);
    }

    /**
     * @param list<ServiceDecorator> $decorators
     */
    private function applyDecorators(ContainerInterface $runtimeContainer, array $decorators, mixed $inner): mixed
    {
        foreach ($decorators as $decorator) {
            if ($decorator->decorator instanceof \Closure) {
                $inner = ($decorator->decorator)($runtimeContainer, $inner);

                continue;
            }

            $instance = $this->build($decorator->decorator, $runtimeContainer);
            if (!$instance instanceof ServiceDecoratorInterface) {
                throw new InvalidServiceDecoratorException(sprintf(
                    'Service decorator class "%s" must implement %s.',
                    $decorator->decorator,
                    ServiceDecoratorInterface::class,
                ));
            }

            $inner = $instance->decorate($inner);
        }

        return $inner;
    }

    private function build(string $className, ContainerInterface $runtimeContainer): object
    {
        if (in_array($className, $this->classResolutionStack, true)) {
            $chain = [...$this->classResolutionStack, $className];

            throw new ContainerException(sprintf(
                'Circular dependency detected: %s',
                implode(' -> ', $chain),
            ));
        }

        $this->classResolutionStack[] = $className;

        try {
            $plan = $this->buildPlan($className);

            if (!$plan['hasConstructor']) {
                return $plan['reflection']->newInstance();
            }

            $arguments = [];

            foreach ($plan['parameters'] as $parameter) {
                $arguments[] = $this->resolveConstructorParameter(
                    runtimeContainer: $runtimeContainer,
                    className: $className,
                    parameterName: $parameter['name'],
                    kind: $parameter['kind'],
                    dependency: $parameter['dependency'],
                    defaultParameter: $parameter['defaultParameter'],
                );
            }

            return $plan['reflection']->newInstanceArgs($arguments);
        } finally {
            array_pop($this->classResolutionStack);
        }
    }

    /**
     * @return array{
     *     reflection: ReflectionClass<object>,
     *     hasConstructor: bool,
     *     parameters: list<array{
     *         name: string,
     *         kind: 'class'|'interface'|'unresolvable',
     *         dependency: class-string|null,
     *         defaultParameter: ReflectionParameter|null
     *     }>
     * }
     */
    private function buildPlan(string $className): array
    {
        if (isset($this->buildPlans[$className])) {
            return $this->buildPlans[$className];
        }

        if (!class_exists($className)) {
            throw new ServiceNotFoundException(sprintf(
                'Service "%s" was not found.',
                $className,
            ));
        }

        $reflection = new ReflectionClass($className);

        if (!$reflection->isInstantiable()) {
            throw new ContainerException(sprintf(
                'Class "%s" is not instantiable.',
                $className,
            ));
        }

        $constructor = $reflection->getConstructor();

        if ($constructor === null || $constructor->getNumberOfParameters() === 0) {
            $plan = [
                'reflection' => $reflection,
                'hasConstructor' => false,
                'parameters' => [],
            ];

            $this->buildPlans[$className] = $plan;

            return $plan;
        }

        $parameters = [];

        foreach ($constructor->getParameters() as $parameter) {
            $type = $parameter->getType();
            $kind = 'unresolvable';
            $dependency = null;

            if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                $dependencyName = $type->getName();

                if ($this->interfaceExists($dependencyName)) {
                    /** @var class-string $dependencyName */
                    $kind = 'interface';
                    $dependency = $dependencyName;
                } elseif ($this->classExists($dependencyName)) {
                    /** @var class-string $dependencyName */
                    $kind = 'class';
                    $dependency = $dependencyName;
                }
            }

            $parameters[] = [
                'name' => $parameter->getName(),
                'kind' => $kind,
                'dependency' => $dependency,
                'defaultParameter' => $parameter->isDefaultValueAvailable() ? $parameter : null,
            ];
        }

        $plan = [
            'reflection' => $reflection,
            'hasConstructor' => true,
            'parameters' => $parameters,
        ];

        $this->buildPlans[$className] = $plan;

        return $plan;
    }

    /**
     * Vyresi hodnotu constructor parametru podle zkompilovaneho autowiring planu
     *
     * @param class-string|null $dependency
     */
    private function resolveConstructorParameter(
        ContainerInterface $runtimeContainer,
        string $className,
        string $parameterName,
        string $kind,
        ?string $dependency,
        ?ReflectionParameter $defaultParameter,
    ): mixed {
        $contextualBinding = $this->compiledPlan()->contextualParameter($className, $parameterName);
        if (!$contextualBinding instanceof ContextualBinding && $dependency !== null) {
            $contextualBinding = $this->compiledPlan()->contextualDependency($className, $dependency);
        }

        if ($contextualBinding instanceof ContextualBinding) {
            return $this->resolveContextualBinding($runtimeContainer, $contextualBinding);
        }

        if ($kind === 'unresolvable' || $dependency === null) {
            if ($defaultParameter instanceof ReflectionParameter) {
                return $this->defaultParameterValue($className, $parameterName, $defaultParameter);
            }

            throw new ContainerException(sprintf(
                'Cannot autowire "%s::$%s". Parameter has no resolvable class type.',
                $className,
                $parameterName,
            ));
        }

        $scopeHasBinding = $dependency !== ''
            && $runtimeContainer instanceof ScopedContainerInterface
            && $runtimeContainer->hasScopedBinding($dependency);

        if (
            $kind === 'class'
            && $defaultParameter instanceof ReflectionParameter
            && !$scopeHasBinding
            && !$this->isBound($dependency)
            && !(new ReflectionClass($dependency))->isInstantiable()
        ) {
            return $this->defaultParameterValue($className, $parameterName, $defaultParameter);
        }

        if ($kind === 'interface' && !$scopeHasBinding && !$this->isBound($dependency)) {
            if ($defaultParameter instanceof ReflectionParameter) {
                return $this->defaultParameterValue($className, $parameterName, $defaultParameter);
            }

            throw new ServiceNotFoundException(sprintf(
                'Cannot autowire "%s::$%s". Interface "%s" has no container binding.',
                $className,
                $parameterName,
                $dependency,
            ));
        }

        return $runtimeContainer->get($dependency);
    }

    private function defaultParameterValue(
        string $className,
        string $parameterName,
        ReflectionParameter $parameter,
    ): mixed {
        if (array_key_exists($parameterName, $this->scalarDefaultValues[$className] ?? [])) {
            return $this->scalarDefaultValues[$className][$parameterName];
        }

        $value = $parameter->getDefaultValue();
        if (is_scalar($value) || $value === null) {
            $this->scalarDefaultValues[$className][$parameterName] = $value;
        }

        return $value;
    }

    private function resolveContextualBinding(ContainerInterface $runtimeContainer, ContextualBinding $binding): mixed
    {
        if ($binding->value->kind === 'service') {
            if (!is_string($binding->value->value)) {
                throw new InvalidContextualBindingException('Contextual service binding must contain a service ID.');
            }

            return $runtimeContainer->get($binding->value->value);
        }

        if ($binding->value->kind === 'factory') {
            if (!$binding->value->value instanceof \Closure) {
                throw new InvalidContextualBindingException('Contextual factory binding must contain a callable factory.');
            }

            return ($binding->value->value)($runtimeContainer);
        }

        return $binding->value->value;
    }

    /**
     * Overi existenci tridy a znovu pouzije drive zjisteny vysledek
     */
    private function classExists(string $className): bool
    {
        if (array_key_exists($className, $this->classExistenceCache)) {
            return $this->classExistenceCache[$className];
        }

        $this->classExistenceCache[$className] = class_exists($className);

        return $this->classExistenceCache[$className];
    }

    /**
     * Overi existenci rozhrani a znovu pouzije drive zjisteny vysledek
     */
    private function interfaceExists(string $interfaceName): bool
    {
        if (array_key_exists($interfaceName, $this->interfaceExistenceCache)) {
            return $this->interfaceExistenceCache[$interfaceName];
        }

        $this->interfaceExistenceCache[$interfaceName] = interface_exists($interfaceName);

        return $this->interfaceExistenceCache[$interfaceName];
    }

    private function definitionChanged(string $id): void
    {
        unset($this->instances[$id]);
        $this->compiledPlan = null;
    }

    private function assertMutable(): void
    {
        if ($this->isFrozen()) {
            throw new ContainerFrozenException('Container definitions are frozen after bootstrap and cannot be changed.');
        }
    }

    private function compiledPlan(): CompiledContainerPlan
    {
        return $this->compiledPlan ??= $this->builder->compile();
    }

    /**
     * @param list<string> $serviceIds
     * @return \Generator<string, object>
     */
    private function resolveTagged(ContainerInterface $runtimeContainer, string $tag, array $serviceIds): \Generator
    {
        foreach ($serviceIds as $serviceId) {
            $service = $runtimeContainer->get($serviceId);
            if (!is_object($service)) {
                throw new ContainerException(sprintf(
                    'Tagged service "%s" for tag "%s" must resolve to an object.',
                    $serviceId,
                    $tag,
                ));
            }

            yield $serviceId => $service;
        }
    }

}

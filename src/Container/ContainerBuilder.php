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

use Closure;
use Lemonade\Framework\Container\Definition\ClassTarget;
use Lemonade\Framework\Container\Definition\DefinitionTarget;
use Lemonade\Framework\Container\Definition\FactoryTarget;
use Lemonade\Framework\Container\Definition\InstanceTarget;
use Lemonade\Framework\Container\Exception\ContainerException;
use Lemonade\Framework\Container\Exception\ContainerFrozenException;
use Lemonade\Framework\Container\Exception\DecorationTargetNotFoundException;
use Lemonade\Framework\Container\Exception\DuplicateServiceAliasException;
use Lemonade\Framework\Container\Exception\InvalidContextualBindingException;
use Lemonade\Framework\Container\Exception\InvalidServiceAliasException;
use Lemonade\Framework\Container\Exception\InvalidServiceDecoratorException;
use ReflectionClass;

final class ContainerBuilder implements ContainerBuilderInterface
{
    /** @var array<string, ServiceDefinition> */
    private array $definitions = [];

    /** @var array<string, string> */
    private array $aliases = [];

    private int $decoratorOrder = 0;

    private bool $frozen = false;

    /** @var array<string, array{'dependency': array<string, ContextualBinding>, 'parameter': array<string, ContextualBinding>}> */
    private array $contextualBindings = [];

    /**
     * Passing an existing non-callable object is deprecated because it keeps singleton identity;
     * use a class string or factory for transient behavior
     *
     * @param class-string|string $id
     * @param callable(ContainerInterface):mixed|object|string $concrete
     */
    public function set(string $id, callable|object|string $concrete): void
    {
        $this->define($id, $concrete, ServiceLifetime::Transient);
    }

    /**
     * Passing an existing non-callable object is deprecated because it keeps singleton identity;
     * use a class string or factory for transient behavior
     *
     * @param class-string|string $id
     * @param callable(ContainerInterface):mixed|object|string $concrete
     */
    public function transient(string $id, callable|object|string $concrete): void
    {
        $this->set($id, $concrete);
    }

    /**
     * @param class-string|string $id
     * @param callable(ContainerInterface):mixed|object|string $concrete
     */
    public function singleton(string $id, callable|object|string $concrete): void
    {
        $this->define($id, $concrete, ServiceLifetime::Singleton);
    }

    /**
     * Passing an existing non-callable object is deprecated because it keeps singleton identity;
     * use a class string or factory for scoped behavior
     *
     * @param class-string|string $id
     * @param callable(ContainerInterface):mixed|object|string $concrete
     */
    public function scoped(string $id, callable|object|string $concrete): void
    {
        $this->define($id, $concrete, ServiceLifetime::Scoped);
    }

    /** @param class-string|string $id */
    public function instance(string $id, object $instance): void
    {
        $this->assertMutable();
        if (isset($this->aliases[$id])) {
            throw new DuplicateServiceAliasException(sprintf(
                'Service definition "%s" conflicts with an existing service alias.',
                $id,
            ));
        }

        $this->definitions[$id] = new ServiceDefinition(
            id: $id,
            lifetime: ServiceLifetime::Singleton,
            target: new InstanceTarget($instance),
            tags: $this->definitions[$id]->tags ?? [],
            decorators: $this->definitions[$id]->decorators ?? [],
        );
    }

    public function hasDefinition(string $id): bool
    {
        return isset($this->definitions[$id]);
    }

    public function has(string $id): bool
    {
        return $this->hasDefinition($this->canonicalDefinitionId($id));
    }

    public function get(string $id): mixed
    {
        throw new \LogicException(sprintf(
            'ContainerBuilder cannot resolve "%s" without its runtime container.',
            $id,
        ));
    }

    public function isBound(string $id): bool
    {
        return $this->hasDefinition($id) || isset($this->aliases[$id]);
    }

    public function tag(string $serviceId, string $tag): void
    {
        $this->assertMutable();
        $definition = $this->definitions[$serviceId] ?? null;
        if ($definition === null) {
            throw new ContainerException(sprintf(
                'Tagged service "%s" must be explicitly bound before it can be tagged.',
                $serviceId,
            ));
        }

        $tag = $this->normalizeTag($tag);
        if (in_array($tag, $definition->tags, true)) {
            throw new ContainerException(sprintf(
                'Service "%s" is already tagged with "%s".',
                $serviceId,
                $tag,
            ));
        }

        $this->definitions[$serviceId] = $definition->withTag($tag);
    }

    public function alias(string $alias, string $target): void
    {
        $this->assertMutable();
        $alias = $this->normalizeAliasPart($alias, 'Alias');
        $target = $this->normalizeAliasPart($target, 'Alias target');

        if ($alias === $target) {
            throw new InvalidServiceAliasException(sprintf(
                'Service alias "%s" must not target itself.',
                $alias,
            ));
        }

        if (isset($this->definitions[$alias])) {
            throw new DuplicateServiceAliasException(sprintf(
                'Service alias "%s" conflicts with an existing service definition.',
                $alias,
            ));
        }

        if (isset($this->aliases[$alias])) {
            throw new DuplicateServiceAliasException(sprintf(
                'Service alias "%s" is already registered.',
                $alias,
            ));
        }

        $this->aliases[$alias] = $target;
    }

    public function decorate(string $serviceId, string|callable $decorator, int $priority = 0): void
    {
        $this->assertMutable();
        $canonicalId = $this->canonicalDefinitionId($serviceId);
        $definition = $this->definitions[$canonicalId] ?? null;
        if ($definition === null) {
            throw new DecorationTargetNotFoundException(sprintf(
                'Service "%s" resolves to "%s", but the decoration target is not defined.',
                $serviceId,
                $canonicalId,
            ));
        }

        $this->definitions[$canonicalId] = $definition->withDecorator(new ServiceDecorator(
            decorator: $this->decoratorTarget($decorator),
            priority: $priority,
            order: $this->decoratorOrder++,
        ));
    }

    public function when(string $consumer): ContextualBindingBuilder
    {
        $this->assertMutable();
        return $this->contextualBindingBuilder($consumer);
    }

    /** @param \Closure():void|null $onChange */
    public function contextualBindingBuilder(string $consumer, ?Closure $onChange = null): ContextualBindingBuilder
    {
        $this->assertMutable();
        $consumer = $this->assertConsumerExists($consumer);

        return new ContextualBindingBuilder($this, $consumer, $onChange);
    }

    public function addContextualBinding(ContextualBinding $binding): void
    {
        $this->assertMutable();
        $this->contextualBindings[$binding->consumer] ??= [
            'dependency' => [],
            'parameter' => [],
        ];
        $this->contextualBindings[$binding->consumer][$binding->kind][$binding->key] = $binding;
    }

    public function compile(): CompiledContainerPlan
    {
        $tags = [];

        foreach ($this->definitions as $definition) {
            foreach ($definition->tags as $tag) {
                $tags[$tag][] = $definition->id;
            }
        }

        return new CompiledContainerPlan($this->definitions, $tags, $this->aliases, $this->contextualBindings);
    }

    public function freeze(): CompiledContainerPlan
    {
        $plan = $this->compile();
        $this->frozen = true;

        return $plan;
    }

    public function isFrozen(): bool
    {
        return $this->frozen;
    }

    public function singletonTagged(string $id, callable|object|string $concrete, string ...$tags): void
    {
        $this->singleton($id, $concrete);

        foreach ($tags as $tag) {
            $this->tag($id, $tag);
        }
    }

    /**
     * @param class-string|string $id
     * @param callable(ContainerInterface):mixed|object|string $concrete
     */
    private function define(string $id, callable|object|string $concrete, ServiceLifetime $lifetime): void
    {
        $this->assertMutable();

        if (isset($this->aliases[$id])) {
            throw new DuplicateServiceAliasException(sprintf(
                'Service definition "%s" conflicts with an existing service alias.',
                $id,
            ));
        }

        $target = $this->target($concrete);

        $this->definitions[$id] = new ServiceDefinition(
            id: $id,
            lifetime: $target instanceof InstanceTarget ? ServiceLifetime::Singleton : $lifetime,
            target: $target,
            tags: $this->definitions[$id]->tags ?? [],
            decorators: $this->definitions[$id]->decorators ?? [],
        );
    }

    private function assertMutable(): void
    {
        if ($this->frozen) {
            throw new ContainerFrozenException('Container definitions are frozen after bootstrap and cannot be changed.');
        }
    }

    /** @param callable(ContainerInterface):mixed|object|string $concrete */
    private function target(callable|object|string $concrete): DefinitionTarget
    {
        if (is_string($concrete)) {
            return new ClassTarget($concrete);
        }

        if (is_callable($concrete)) {
            return new FactoryTarget(Closure::fromCallable($concrete));
        }

        return new InstanceTarget($concrete);
    }

    private function normalizeTag(string $tag): string
    {
        $normalizedTag = trim($tag);
        if ($normalizedTag === '') {
            throw new ContainerException('Service tag must not be empty.');
        }

        return $normalizedTag;
    }

    private function normalizeAliasPart(string $value, string $label): string
    {
        $normalized = trim($value);
        if ($normalized === '') {
            throw new InvalidServiceAliasException(sprintf('%s must not be empty.', $label));
        }

        return $normalized;
    }

    public function assertConstructorParameterExists(string $consumer, string $name): void
    {
        $consumer = $this->assertConsumerExists($consumer);
        $constructor = (new ReflectionClass($consumer))->getConstructor();
        if ($constructor === null) {
            throw new InvalidContextualBindingException(sprintf(
                'Contextual parameter binding for "%s::$%s" is invalid because the consumer has no constructor.',
                $consumer,
                $name,
            ));
        }

        foreach ($constructor->getParameters() as $parameter) {
            if ($parameter->getName() === $name) {
                return;
            }
        }

        throw new InvalidContextualBindingException(sprintf(
            'Contextual parameter binding for "%s::$%s" does not match a constructor parameter.',
            $consumer,
            $name,
        ));
    }

    /** @return class-string */
    private function assertConsumerExists(string $consumer): string
    {
        if (!class_exists($consumer)) {
            throw new InvalidContextualBindingException(sprintf(
                'Contextual binding consumer "%s" does not exist.',
                $consumer,
            ));
        }

        /** @var class-string $consumer */
        return $consumer;
    }

    private function canonicalDefinitionId(string $serviceId): string
    {
        $id = $serviceId;
        /** @var array<string, true> $visited */
        $visited = [];

        while (isset($this->aliases[$id])) {
            if (isset($visited[$id])) {
                throw new InvalidServiceDecoratorException(sprintf(
                    'Cannot decorate "%s" because its service alias chain contains a cycle.',
                    $serviceId,
                ));
            }

            $visited[$id] = true;
            $id = $this->aliases[$id];
        }

        return $id;
    }

    /**
     * @param class-string<ServiceDecoratorInterface>|callable(ContainerInterface, mixed):mixed $decorator
     * @return \Closure(ContainerInterface, mixed):mixed|class-string<ServiceDecoratorInterface>
     */
    private function decoratorTarget(string|callable $decorator): Closure|string
    {
        if (!is_string($decorator)) {
            return Closure::fromCallable($decorator);
        }

        if (!class_exists($decorator)) {
            throw new InvalidServiceDecoratorException(sprintf(
                'Service decorator class "%s" does not exist.',
                $decorator,
            ));
        }

        $reflection = new ReflectionClass($decorator);
        if (!$reflection->isInstantiable()) {
            throw new InvalidServiceDecoratorException(sprintf(
                'Service decorator class "%s" is not instantiable.',
                $decorator,
            ));
        }

        if (!is_subclass_of($decorator, ServiceDecoratorInterface::class)) {
            throw new InvalidServiceDecoratorException(sprintf(
                'Service decorator class "%s" must implement %s.',
                $decorator,
                ServiceDecoratorInterface::class,
            ));
        }

        /** @var class-string<ServiceDecoratorInterface> $decorator */
        return $decorator;
    }
}

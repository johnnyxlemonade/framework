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

use Lemonade\Framework\Container\Exception\ScopedContainerClosedException;

final class ScopedContainer implements ScopedContainerInterface
{
    /** @var array<string, mixed> */
    private array $instances = [];

    /** @var array<string, object> */
    private array $localInstances = [];

    private bool $closed = false;

    public function __construct(
        private readonly Container $root,
        private readonly ScopeKind $kind,
    ) {
        $this->localInstances[ContainerInterface::class] = $this;
        $this->localInstances[ScopedContainerInterface::class] = $this;
    }

    public function kind(): ScopeKind
    {
        return $this->kind;
    }

    public function hasScopedBinding(string $id): bool
    {
        return isset($this->localInstances[$id]);
    }

    public function close(): void
    {
        $this->instances = [];
        $this->localInstances = [];
        $this->closed = true;
    }

    public function bindScopedInstance(string $id, object $instance): void
    {
        $this->assertOpen();
        $this->localInstances[$id] = $instance;
    }

    /** @return iterable<string, object> */
    public function tagged(string $tag): iterable
    {
        $this->assertOpen();

        return $this->root->taggedInScope($this, $tag);
    }

    public function has(string $id): bool
    {
        return isset($this->localInstances[$id]) || $this->root->has($id);
    }

    public function get(string $id): mixed
    {
        $this->assertOpen();

        if (isset($this->localInstances[$id])) {
            $this->root->assertScopeLocalServiceCanResolve($id);

            return $this->localInstances[$id];
        }

        return $this->root->getInScope($this, $id);
    }

    public function hasInstance(string $id): bool
    {
        return array_key_exists($id, $this->instances);
    }

    public function instance(string $id): mixed
    {
        return $this->instances[$id];
    }

    public function storeInstance(string $id, mixed $instance): void
    {
        $this->instances[$id] = $instance;
    }

    private function assertOpen(): void
    {
        if ($this->closed) {
            throw new ScopedContainerClosedException(sprintf(
                'The %s scope has already been closed.',
                $this->kind->value,
            ));
        }
    }

}

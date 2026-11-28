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

namespace Lemonade\Framework\Core;

/** @internal Immutable, globally validated provider bootstrap plan. */
final readonly class ProviderLifecyclePlan
{
    /** @var list<object> */
    private array $providers;

    /** @param list<object> $providers */
    public function __construct(array $providers)
    {
        $this->providers = (new ProviderDependencyResolver())->sort($providers);
    }

    /** @return list<object> */
    public function providers(): array
    {
        return $this->providers;
    }
}

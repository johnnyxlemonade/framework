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

final readonly class ServiceDecorator
{
    /** @param Closure(ContainerInterface, mixed):mixed|class-string<ServiceDecoratorInterface> $decorator */
    public function __construct(
        public Closure|string $decorator,
        public int $priority,
        public int $order,
    ) {
    }
}

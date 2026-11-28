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

namespace Lemonade\Framework\Event;

final readonly class ScopedEventDispatcher implements EventDispatcherInterface
{
    public function __construct(private EventListenerRegistry $registry, private EventListenerInvoker $invoker)
    {
    }
    public function dispatch(object $event): object
    {
        foreach ($this->registry->for($event) as $definition) {
            $this->invoker->invoke($definition, $event);
        } return $event;
    }
}

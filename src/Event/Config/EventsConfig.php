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

namespace Lemonade\Framework\Event\Config;

use Lemonade\Framework\Event\EventListenerDefinition;

final readonly class EventsConfig
{
    /**
     * @param array<string, list<array{listener:string,method:string,priority:int}>> $listeners
     */
    public function __construct(
        public array $listeners,
        /** @var list<EventListenerDefinition> */
        public array $definitions = [],
    ) {
    }
}

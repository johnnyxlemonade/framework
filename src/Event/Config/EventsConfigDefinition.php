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

use Lemonade\Framework\Core\Config\Definition\AbstractConfigDefinition;

final class EventsConfigDefinition extends AbstractConfigDefinition
{
    public static function create(): self
    {
        return new self();
    }

    public static function moduleKey(): string
    {
        return 'events';
    }

    /**
     * @param class-string $listener
     */
    public function listener(string $eventClass, string $listener, string $method = '__invoke', int $priority = 0): self
    {
        return $this->append("listeners.{$eventClass}", ['listener' => $listener, 'method' => $method, 'priority' => $priority]);
    }
}

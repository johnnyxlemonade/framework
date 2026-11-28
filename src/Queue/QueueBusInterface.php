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

namespace Lemonade\Framework\Queue;

interface QueueBusInterface
{
    public function dispatch(object $message, ?string $transport = null, string $queue = 'default', int $delaySeconds = 0): void;

    /**
     * @param callable(object):void|string $handler
     */
    public function addHandler(string $messageClass, callable|string $handler): void;

    public function processNext(string $queue = 'default', ?string $transport = null): bool;
}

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

interface QueueTransportInterface
{
    public function enqueue(QueuedMessage $message, int $delaySeconds = 0): void;

    public function dequeue(string $queue): ?QueuedMessage;

    public function ack(QueuedMessage $message): void;

    public function fail(QueuedMessage $message, string $error): void;
}

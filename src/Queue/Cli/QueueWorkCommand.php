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

namespace Lemonade\Framework\Queue\Cli;

use Lemonade\Framework\Cli\CommandInterface;
use Lemonade\Framework\Queue\Config\QueueConfig;
use Lemonade\Framework\Queue\QueueBusInterface;

final class QueueWorkCommand implements CommandInterface
{
    public function __construct(
        private readonly QueueBusInterface $queue,
        private readonly QueueConfig $config,
    ) {
    }

    public function name(): string
    {
        return 'queue:work';
    }

    public function description(): string
    {
        return 'Process queued jobs from an async transport.';
    }

    /**
     * @param list<string> $args
     */
    public function run(array $args): int
    {
        $queueName = $args[0] ?? 'default';
        $transport = $args[1] ?? $this->config->defaultTransport;
        $max = isset($args[2]) && is_numeric($args[2]) ? max(0, (int) $args[2]) : 0;
        $sleepMs = isset($args[3]) && is_numeric($args[3]) ? max(50, (int) $args[3]) : 500;

        if ($transport === 'sync') {
            fwrite(STDERR, "queue:work requires async transport (e.g. 'database').\n");

            return 1;
        }

        fwrite(STDOUT, sprintf(
            "[queue] waiting queue=%s transport=%s max=%d sleep=%dms\n",
            $queueName,
            $transport,
            $max,
            $sleepMs,
        ));

        $processed = 0;

        while (true) {
            $handled = $this->queue->processNext($queueName, $transport);

            if ($handled) {
                $processed++;
                fwrite(STDOUT, sprintf("[queue] processed=%d queue=%s\n", $processed, $queueName));

                if ($max > 0 && $processed >= $max) {
                    break;
                }

                continue;
            }

            if ($max > 0 && $processed >= $max) {
                break;
            }

            usleep($sleepMs * 1000);
        }

        return 0;
    }
}

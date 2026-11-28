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

namespace Lemonade\Framework\Cli;

/**
 * Describes the command currently executing inside an isolated command scope.
 */
final readonly class CommandContext
{
    /**
     * Creates command-scoped metadata for one CLI invocation.
     *
     * @param list<string> $argv Complete argument vector received by the CLI kernel.
     * @param list<string> $args Arguments after the executable and command name.
     */
    public function __construct(
        public string $commandName,
        public array $argv,
        public array $args,
    ) {
    }
}

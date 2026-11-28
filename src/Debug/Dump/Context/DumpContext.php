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

namespace Lemonade\Framework\Debug\Dump\Context;

final readonly class DumpContext
{
    public function __construct(
        private DumpSourceLocation $sourceLocation,
        private bool $cli,
        private string $sapi,
    ) {
    }

    public function sourceLocation(): DumpSourceLocation
    {
        return $this->sourceLocation;
    }

    public function isCli(): bool
    {
        return $this->cli;
    }

    public function sapi(): string
    {
        return $this->sapi;
    }
}

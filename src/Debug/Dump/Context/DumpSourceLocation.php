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

final readonly class DumpSourceLocation
{
    public function __construct(
        private string $file,
        private ?int $line,
    ) {
    }

    public function file(): string
    {
        return $this->file;
    }

    public function line(): ?int
    {
        return $this->line;
    }

    public function toString(): string
    {
        if ($this->line === null) {
            return $this->file;
        }

        return $this->file . ':' . $this->line;
    }
}

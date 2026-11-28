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

namespace Lemonade\Framework\Debug\Dump\Model;

final readonly class DumpItem
{
    public function __construct(
        private int $index,
        private DumpNode $value,
    ) {
    }

    public function index(): int
    {
        return $this->index;
    }

    public function value(): DumpNode
    {
        return $this->value;
    }
}

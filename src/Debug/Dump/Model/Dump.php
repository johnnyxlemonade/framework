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

use Lemonade\Framework\Debug\Dump\Context\DumpContext;

final readonly class Dump
{
    /**
     * @param list<DumpItem> $items
     */
    public function __construct(
        private DumpContext $context,
        private array $items,
    ) {
    }

    public function context(): DumpContext
    {
        return $this->context;
    }

    /**
     * @return list<DumpItem>
     */
    public function items(): array
    {
        return $this->items;
    }

    public function count(): int
    {
        return count($this->items);
    }
}

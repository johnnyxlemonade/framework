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

namespace Lemonade\Framework\Debug\Dump;

final readonly class DumpOptions
{
    public function __construct(
        private int $maxDepth = 6,
        private int $maxItems = 100,
        private int $maxStringLength = 2000,
        private bool $showPrivateProperties = true,
        private bool $showProtectedProperties = true,
        private bool $showObjectIds = true,
        private bool $includeHtmlStyles = true,
    ) {
    }

    public static function defaults(): self
    {
        return new self();
    }

    public function maxDepth(): int
    {
        return $this->maxDepth;
    }

    public function maxItems(): int
    {
        return $this->maxItems;
    }

    public function maxStringLength(): int
    {
        return $this->maxStringLength;
    }

    public function showPrivateProperties(): bool
    {
        return $this->showPrivateProperties;
    }

    public function showProtectedProperties(): bool
    {
        return $this->showProtectedProperties;
    }

    public function showObjectIds(): bool
    {
        return $this->showObjectIds;
    }

    public function includeHtmlStyles(): bool
    {
        return $this->includeHtmlStyles;
    }
}

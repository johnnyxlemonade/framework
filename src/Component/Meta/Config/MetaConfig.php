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

namespace Lemonade\Framework\Component\Meta\Config;

/**
 * Holds the resolved defaults applied when page metadata leaves a standard value unset.
 */
final readonly class MetaConfig
{
    /**
     * Initializes the immutable defaults used by the metadata component.
     */
    public function __construct(
        public string $websiteName,
        public string $charset,
        public string $viewport,
        public string $rating,
        public string $titleSeparator,
    ) {
    }
}

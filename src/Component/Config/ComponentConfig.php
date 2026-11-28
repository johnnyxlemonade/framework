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

namespace Lemonade\Framework\Component\Config;

/**
 * Holds the resolved mapping from component names to their implementation classes.
 *
 * The mapping is assembled from registered definitions and is immutable after resolution.
 */
final readonly class ComponentConfig
{
    /**
     * Initializes the immutable component mapping produced by configuration resolution.
     *
     * @param array<string, class-string> $components
     */
    public function __construct(
        public array $components,
    ) {
    }
}

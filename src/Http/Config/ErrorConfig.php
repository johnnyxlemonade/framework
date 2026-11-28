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

namespace Lemonade\Framework\Http\Config;

/**
 * Carries the resolved templates used to render framework HTTP error pages.
 */
final readonly class ErrorConfig
{
    /**
     * Initializes an immutable error-template snapshot.
     */
    public function __construct(
        public string $notFoundView,
        public string $internalServerErrorView,
    ) {
    }
}

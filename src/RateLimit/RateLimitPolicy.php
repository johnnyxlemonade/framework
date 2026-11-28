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

namespace Lemonade\Framework\RateLimit;

/**
 * Defines a strictly positive maximum number of attempts within one fixed window.
 */
final readonly class RateLimitPolicy
{
    /**
     * Validates the fixed-window limits used by a limiter operation.
     */
    public function __construct(
        private int $attempts,
        private int $windowSeconds,
    ) {
        if ($this->attempts < 1) {
            throw new \InvalidArgumentException('Rate limit attempts must be greater than zero.');
        }

        if ($this->windowSeconds < 1) {
            throw new \InvalidArgumentException('Rate limit window seconds must be greater than zero.');
        }
    }

    /**
     * Returns the maximum number of attempts represented by this policy.
     */
    public function attempts(): int
    {
        return $this->attempts;
    }

    /**
     * Returns the fixed window duration in seconds.
     */
    public function windowSeconds(): int
    {
        return $this->windowSeconds;
    }
}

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
 * Carries an immutable bucket decision after a status check or recorded attempt.
 */
final readonly class RateLimitResult
{
    /**
     * Initializes the decision returned to a limiter consumer.
     */
    public function __construct(
        private bool $allowed,
        private int $remaining,
        private int $retryAfterSeconds,
    ) {
    }

    /**
     * Indicates whether the bucket currently permits the protected operation.
     */
    public function allowed(): bool
    {
        return $this->allowed;
    }

    /**
     * Returns the remaining attempts in the active fixed window.
     */
    public function remaining(): int
    {
        return $this->remaining;
    }

    /**
     * Returns the number of seconds until a blocked bucket becomes available.
     */
    public function retryAfterSeconds(): int
    {
        return $this->retryAfterSeconds;
    }
}

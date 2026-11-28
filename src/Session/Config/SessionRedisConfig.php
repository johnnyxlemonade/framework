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

namespace Lemonade\Framework\Session\Config;

use InvalidArgumentException;

/**
 * Carries the connection and key namespace settings for Redis-backed sessions
 */
final readonly class SessionRedisConfig
{
    /**
     * Defines the Redis endpoint, optional credentials and session key namespace
     */
    public function __construct(
        private string $host,
        private int $port,
        private int $database,
        private ?string $password,
        private string $prefix,
        private float $timeout,
    ) {
        if ($port < 1 || $port > 65535) {
            throw new InvalidArgumentException('Redis session port must be between 1 and 65535.');
        }

        if ($database < 0) {
            throw new InvalidArgumentException('Redis session database must not be negative.');
        }

        if (!is_finite($timeout) || $timeout <= 0.0) {
            throw new InvalidArgumentException('Redis session timeout must be a finite positive number.');
        }
    }

    /**
     * Returns the Redis server host.
     */
    public function host(): string
    {
        return $this->host;
    }

    /**
     * Returns the Redis server TCP port.
     */
    public function port(): int
    {
        return $this->port;
    }

    /**
     * Returns the Redis logical database number.
     */
    public function database(): int
    {
        return $this->database;
    }

    /**
     * Returns the optional Redis authentication secret.
     */
    public function password(): ?string
    {
        return $this->password;
    }

    /**
     * Returns the namespace prefix for Redis session keys.
     */
    public function prefix(): string
    {
        return $this->prefix;
    }

    /**
     * Returns the Redis connection timeout in seconds.
     */
    public function timeout(): float
    {
        return $this->timeout;
    }
}

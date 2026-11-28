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

namespace Lemonade\Framework\Session\Exception;

use InvalidArgumentException;

/**
 * Signals that resolved session configuration selected an unavailable storage driver
 */
final class UnsupportedSessionDriverException extends InvalidArgumentException
{
    /**
     * Creates an exception that lists the recognized storage driver identifiers
     *
     * @param list<string> $supportedDrivers
     */
    public static function forDriver(string $driver, array $supportedDrivers): self
    {
        return new self(sprintf(
            'Unsupported session driver "%s". Supported drivers are: %s.',
            $driver,
            implode(', ', $supportedDrivers),
        ));
    }
}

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

/**
 * Carries the writable path selection for native PHP session storage
 */
final readonly class SessionNativeConfig
{
    /**
     * Defines the path relative to the application's writable storage directory
     */
    public function __construct(
        private string $path,
    ) {
    }

    /**
     * Returns the path relative to the application's writable storage directory.
     */
    public function path(): string
    {
        return $this->path;
    }
}

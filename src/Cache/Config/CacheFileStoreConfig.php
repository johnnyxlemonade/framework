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

namespace Lemonade\Framework\Cache\Config;

/**
 * Carries the resolved file store location, key namespace prefix, and default lifetime.
 */
final readonly class CacheFileStoreConfig
{
    /**
     * Captures immutable settings for the file-backed cache store.
     */
    public function __construct(
        public string $path,
        public string $prefix,
        public int $ttl,
    ) {
    }
}

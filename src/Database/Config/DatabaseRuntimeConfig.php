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

namespace Lemonade\Framework\Database\Config;

use Lemonade\Framework\Database\Connection\DatabaseConfig;

/**
 * Holds the selected default connection and all resolved named connection configurations.
 */
final readonly class DatabaseRuntimeConfig
{
    /**
     * Captures the resolved default connection and the complete named connection map.
     *
     * @param array<string, DatabaseConfig> $connections
     */
    public function __construct(
        public ?string $defaultConnection,
        public array $connections,
    ) {
    }
}

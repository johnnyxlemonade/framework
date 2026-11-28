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
 * Carries transport-neutral timeout and TLS settings for configured HTTP clients.
 */
final readonly class HttpClientConfig
{
    /**
     * Initializes one immutable client policy shared by the selected transport adapter.
     */
    public function __construct(
        public float $timeout,
        public float $connectTimeout,
        public bool $verifySsl,
    ) {
    }
}

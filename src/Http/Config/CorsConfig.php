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
 * Carries the resolved cross-origin response policy used by CORS middleware.
 */
final readonly class CorsConfig
{
    /**
     * Initializes one immutable CORS policy snapshot.
     *
     * @param list<non-empty-string> $allowedOrigins
     * @param list<non-empty-string> $allowedMethods
     * @param list<non-empty-string> $allowedHeaders
     * @param list<non-empty-string> $exposedHeaders
     */
    public function __construct(
        public bool $enabled,
        public array $allowedOrigins,
        public array $allowedMethods,
        public array $allowedHeaders,
        public array $exposedHeaders,
        public bool $allowCredentials,
        public ?int $maxAge,
    ) {
    }
}

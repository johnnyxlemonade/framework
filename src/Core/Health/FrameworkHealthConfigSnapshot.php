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

namespace Lemonade\Framework\Core\Health;

use Lemonade\Framework\Api\Config\ApiConfig;
use Lemonade\Framework\Core\Config\AppConfig;
use Lemonade\Framework\Http\Config\CorsConfig;

/**
 * Carries the immutable configuration subset required by the pre-bootstrap health fast path.
 */
final readonly class FrameworkHealthConfigSnapshot
{
    /**
     * Captures resolved API, application and CORS policies as one atomic snapshot.
     */
    public function __construct(
        private ApiConfig $api,
        private AppConfig $app,
        private ?CorsConfig $cors,
    ) {
    }

    /**
     * Returns the resolved API policy used to match and authorize the health endpoint.
     */
    public function api(): ApiConfig
    {
        return $this->api;
    }

    /**
     * Returns application settings needed for health response metadata.
     */
    public function app(): AppConfig
    {
        return $this->app;
    }

    /**
     * Returns the optional CORS policy applied to the fast-path response.
     */
    public function cors(): ?CorsConfig
    {
        return $this->cors;
    }

}

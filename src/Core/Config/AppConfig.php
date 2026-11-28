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

namespace Lemonade\Framework\Core\Config;

use InvalidArgumentException;

/**
 * Carries application-wide runtime values resolved from host configuration and bootstrap context.
 */
final readonly class AppConfig
{
    /**
     * Captures immutable host configuration consumed by framework capabilities.
     *
     * @throws InvalidArgumentException When base_url is not an unambiguous absolute HTTP URL.
     */
    public function __construct(
        private ?string $timezone,
        private ?string $baseUrl,
        private string $basePath,
        private string $publicPath,
        private string $env,
        private bool $debug,
        private string $appPath,
        private string $configPath,
        private string $storagePath,
        private ?string $secret = null,
    ) {
        if ($baseUrl !== null) {
            $this->assertValidBaseUrl($baseUrl);
        }
    }

    /**
     * Returns the configured timezone identifier or null to use the runtime default.
     */
    public function timezone(): ?string
    {
        return $this->timezone;
    }

    /**
     * Returns the explicit application base URL or null when it must be derived from the request.
     */
    public function baseUrl(): ?string
    {
        return $this->baseUrl;
    }

    /**
     * Returns the absolute application root path established during bootstrap.
     */
    public function basePath(): string
    {
        return $this->basePath;
    }

    /**
     * Returns the absolute path exposed by the web server.
     */
    public function publicPath(): string
    {
        return $this->publicPath;
    }

    /**
     * Returns the resolved application environment name.
     */
    public function env(): string
    {
        return $this->env;
    }

    /**
     * Reports whether framework debug behavior is enabled.
     */
    public function debug(): bool
    {
        return $this->debug;
    }

    /**
     * Returns the absolute path containing application source code.
     */
    public function appPath(): string
    {
        return $this->appPath;
    }

    /**
     * Returns the absolute path containing application configuration.
     */
    public function configPath(): string
    {
        return $this->configPath;
    }

    /**
     * Returns the absolute path allocated to writable application data.
     */
    public function storagePath(): string
    {
        return $this->storagePath;
    }

    /**
     * Returns the application secret or null when no secret was configured.
     */
    public function secret(): ?string
    {
        return $this->secret;
    }

    private function assertValidBaseUrl(string $baseUrl): void
    {
        $parts = parse_url($baseUrl);
        $scheme = is_array($parts) ? ($parts['scheme'] ?? null) : null;
        $host = is_array($parts) ? ($parts['host'] ?? null) : null;

        if (
            $baseUrl === ''
            || trim($baseUrl) !== $baseUrl
            || ($scheme !== 'http' && $scheme !== 'https')
            || !is_string($host)
            || !$this->isValidBaseUrlHost($host)
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])
        ) {
            throw new InvalidArgumentException(
                'App base_url must be an absolute http:// or https:// URL without credentials, query, or fragment.',
            );
        }
    }

    private function isValidBaseUrlHost(string $host): bool
    {
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return true;
        }

        if ($host === '' || strlen($host) > 253) {
            return false;
        }

        foreach (explode('.', strtolower($host)) as $label) {
            if (
                $label === ''
                || strlen($label) > 63
                || preg_match('/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/', $label) !== 1
            ) {
                return false;
            }
        }

        return true;
    }
}

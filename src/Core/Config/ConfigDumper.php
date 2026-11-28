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

use Lemonade\Framework\Core\Config;

/**
 * Produces configuration output with sensitive values redacted.
 */
final class ConfigDumper
{
    /**
     * @var array<int, string>
     */
    private array $sensitiveKeys = [
        'password',
        'pass',
        'secret',
        'token',
        'key',
        'api_key',
        'client_secret',
        'encryption_key',
    ];

    /**
     * Receives the configuration source rendered by this dumper.
     */
    public function __construct(
        private readonly Config $config,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function all(bool $redactSensitive = true): array
    {
        $data = $this->config->all();

        if (!$redactSensitive) {
            return $data;
        }

        return $this->redact($data);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function redact(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $nested = [];
                foreach ($value as $nestedKey => $nestedValue) {
                    if (is_string($nestedKey)) {
                        $nested[$nestedKey] = $nestedValue;
                    }
                }

                $data[$key] = $this->redact($nested);
                continue;
            }

            if ($this->isSensitiveKey($key)) {
                $data[$key] = '***';
            }
        }

        return $data;
    }

    /**
     * Determines whether a configuration key requires value redaction.
     */
    private function isSensitiveKey(string $key): bool
    {
        $normalized = strtolower($key);

        foreach ($this->sensitiveKeys as $sensitiveKey) {
            if (str_contains($normalized, $sensitiveKey)) {
                return true;
            }
        }

        return false;
    }
}

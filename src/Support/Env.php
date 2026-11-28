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

namespace Lemonade\Framework\Support;

use Lemonade\Framework\Core\Config\Internal\ConfigValueNormalizer;

/**
 * Reads typed environment values from framework-supported process sources in precedence order.
 */
final class Env
{
    /**
     * Returns a non-empty scalar environment value as text or the supplied fallback.
     */
    public static function string(string $key, ?string $default = null): ?string
    {
        $value = self::get($key);

        if ($value === null || $value === '') {
            return $default;
        }

        if (!is_scalar($value)) {
            return $default;
        }

        return (string) $value;
    }

    /**
     * Returns an integer-compatible environment value or the supplied fallback.
     */
    public static function int(string $key, int $default): int
    {
        $value = self::get($key);

        return ConfigValueNormalizer::intOr($value, $default);
    }

    /**
     * Returns a floating-point-compatible environment value or the supplied fallback.
     */
    public static function float(string $key, float $default): float
    {
        $value = self::get($key);

        return ConfigValueNormalizer::floatOr($value, $default);
    }

    /**
     * Returns a supported boolean environment value or the supplied fallback.
     */
    public static function bool(string $key, bool $default = false): bool
    {
        $value = self::get($key);

        if ($value === null || $value === '') {
            return $default;
        }

        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value)) {
            return $value === 1;
        }

        $result = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        return $result ?? $default;
    }

    /**
     * Splits a comma-separated environment value into unique non-empty items.
     *
     * @param list<string> $default
     * @return list<string>
     */
    public static function list(string $key, array $default = []): array
    {
        $value = self::get($key);

        if (!is_string($value) || trim($value) === '') {
            return $default;
        }

        $items = array_map('trim', explode(',', $value));
        $items = array_filter($items, static fn(string $item): bool => $item !== '');
        $items = array_values(array_unique($items));

        return $items === [] ? $default : $items;
    }

    private static function get(string $key): mixed
    {
        if (array_key_exists($key, $_ENV)) {
            return $_ENV[$key];
        }

        if (array_key_exists($key, $_SERVER)) {
            return $_SERVER[$key];
        }

        $value = getenv($key);

        return $value === false ? null : $value;
    }
}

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

if (!function_exists('server_value')) {
    function server_value(string $key): string
    {
        $value = $_SERVER[$key] ?? null;

        return is_string($value) ? $value : '';
    }
}

if (!function_exists('supports_webp')) {
    function supports_webp(): bool
    {
        return str_contains(
            strtolower(server_value('HTTP_ACCEPT')),
            'image/webp',
        );
    }
}

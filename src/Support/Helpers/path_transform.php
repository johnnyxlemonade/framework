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

if (!function_exists('number_to_directory')) {
    function number_to_directory(string|int|null $numberId = null, bool $trimTrailingSlash = false): string
    {
        $hex = str_pad(
            dechex((int) ($numberId ?? 0)),
            8,
            '0',
            STR_PAD_LEFT,
        );

        $directory = chunk_split($hex, 2, '/');

        return $trimTrailingSlash ? rtrim($directory, '/') : $directory;
    }
}

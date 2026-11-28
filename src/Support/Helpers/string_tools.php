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

if (!function_exists('remove_emoji')) {
    function remove_emoji(?string $text): string
    {
        if ($text === null || $text === '') {
            return '';
        }

        $regex = '/[\x{1F100}-\x{1F1FF}'
            . '\x{1F300}-\x{1F5FF}'
            . '\x{1F600}-\x{1F64F}'
            . '\x{1F680}-\x{1F6FF}'
            . '\x{1F900}-\x{1F9FF}'
            . '\x{2600}-\x{26FF}'
            . '\x{2700}-\x{27BF}]/u';

        return trim((string) preg_replace($regex, '', $text));
    }
}

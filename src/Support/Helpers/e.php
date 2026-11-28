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

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        if (is_scalar($value)) {
            return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        }

        if ($value instanceof Stringable) {
            return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        }

        return '';
    }
}

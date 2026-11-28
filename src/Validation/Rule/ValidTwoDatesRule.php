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

namespace Lemonade\Framework\Validation\Rule;

final class ValidTwoDatesRule implements ValidationRuleInterface
{
    public function validate(mixed $value, ?string $param, array $data): bool
    {
        unset($data);

        $dateInput = is_string($value) ? $value : null;
        if ($dateInput === '' || $dateInput === null) {
            return false;
        }

        $timestamp = strtotime($dateInput);
        if ($timestamp === false) {
            return false;
        }

        $rule = $param ?? '';
        $parts = explode('#', $rule);
        if (count($parts) < 2) {
            return false;
        }

        $from = strtotime($parts[0]);
        $to = strtotime($parts[1]);
        if ($from === false || $to === false) {
            return false;
        }

        return !($timestamp < $from || $timestamp > $to);
    }
}

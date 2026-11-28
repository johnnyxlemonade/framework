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

final class RequiredIfRule implements ValidationRuleInterface
{
    public function validate(mixed $value, ?string $param, array $data): bool
    {
        if ($param === null || trim($param) === '') {
            return false;
        }

        [$otherField, $expected] = array_pad(explode(',', $param, 2), 2, '');
        $otherField = trim($otherField);
        $expected = trim($expected);

        if ($otherField === '') {
            return false;
        }

        $otherValue = $data[$otherField] ?? null;
        $other = is_scalar($otherValue) ? (string) $otherValue : '';
        if ($other !== $expected) {
            return true;
        }

        return !($value === null || (is_string($value) && trim($value) === ''));
    }
}

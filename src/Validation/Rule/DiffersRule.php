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

final class DiffersRule implements ValidationRuleInterface
{
    public function validate(mixed $value, ?string $param, array $data): bool
    {
        $left = is_scalar($value) ? (string) $value : '';
        $rightValue = $data[$param ?? ''] ?? null;
        $right = is_scalar($rightValue) ? (string) $rightValue : '';

        return $left !== $right;
    }
}

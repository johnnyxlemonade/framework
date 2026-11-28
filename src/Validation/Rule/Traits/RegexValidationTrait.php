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

namespace Lemonade\Framework\Validation\Rule\Traits;

trait RegexValidationTrait
{
    protected function matchesString(mixed $value, string $pattern): bool
    {
        return is_string($value) && preg_match($pattern, $value) === 1;
    }

    protected function matchesScalar(mixed $value, string $pattern): bool
    {
        return is_scalar($value) && preg_match($pattern, (string) $value) === 1;
    }
}

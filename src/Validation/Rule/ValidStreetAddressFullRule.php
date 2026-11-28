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

final class ValidStreetAddressFullRule implements ValidationRuleInterface
{
    private const STREET_ADDRESS_REGEX = "/^[\p{L}0-9\s.\-]{1,64}\s+\d+[a-zA-Z]?(?:\/\d+)?$/u";
    public function validate(mixed $value, ?string $param, array $data): bool
    {
        unset($param, $data);
        return is_string($value) && preg_match(self::STREET_ADDRESS_REGEX, $value) === 1;
    }
}

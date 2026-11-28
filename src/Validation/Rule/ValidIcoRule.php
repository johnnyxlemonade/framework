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

use Lemonade\Framework\Validation\Rule\Traits\RegexValidationTrait;

final class ValidIcoRule implements ValidationRuleInterface
{
    use RegexValidationTrait;

    public function validate(mixed $value, ?string $param, array $data): bool
    {
        unset($param, $data);
        if (!is_scalar($value)) {
            return false;
        }

        $ico = preg_replace('#\s+#', '', (string) $value) ?? '';
        if (!$this->matchesString($ico, '/^\d{8}$/')) {
            return false;
        }

        $sum = 0;
        for ($i = 0; $i < 7; $i++) {
            $sum += (int) $ico[$i] * (8 - $i);
        }
        $mod = $sum % 11;
        $check = 11 - $mod;
        if ($check === 10) {
            $check = 0;
        } elseif ($check === 11) {
            $check = 1;
        }

        return $check === (int) $ico[7];
    }
}

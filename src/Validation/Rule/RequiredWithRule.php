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

final class RequiredWithRule implements ValidationRuleInterface
{
    public function validate(mixed $value, ?string $param, array $data): bool
    {
        $fields = array_filter(
            array_map('trim', explode(',', (string) $param)),
            static fn(string $field): bool => $field !== '',
        );
        if ($fields === []) {
            return false;
        }

        $shouldRequire = false;
        foreach ($fields as $field) {
            $other = $data[$field] ?? null;
            if (!($other === null || (is_string($other) && trim($other) === ''))) {
                $shouldRequire = true;
                break;
            }
        }

        if (!$shouldRequire) {
            return true;
        }

        return !($value === null || (is_string($value) && trim($value) === ''));
    }
}

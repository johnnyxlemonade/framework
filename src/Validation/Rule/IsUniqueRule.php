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

use Lemonade\Framework\Database\Database;
use Lemonade\Framework\Validation\Rule\Traits\DatabaseRuleTrait;

final class IsUniqueRule implements ValidationRuleInterface
{
    use DatabaseRuleTrait;

    public function __construct(
        private readonly Database $database,
    ) {
    }

    public function validate(mixed $value, ?string $param, array $data): bool
    {
        unset($data);

        if (!is_string($value) || $param === null || trim($param) === '') {
            return false;
        }

        if (sscanf($param, '%[^.].%[^.]', $table, $field) !== 2) {
            return false;
        }
        if (!is_string($table) || !is_string($field)) {
            return false;
        }

        if (!$this->isSafeIdentifier($table) || !$this->isSafeIdentifier($field)) {
            return false;
        }

        $sql = sprintf(
            'SELECT COUNT(*) AS c FROM `%s` WHERE `%s` = :value LIMIT 1',
            $table,
            $field,
        );

        $rows = $this->database->select($sql, ['value' => $value]);
        $countRaw = $rows[0]['c'] ?? 0;
        $count = is_int($countRaw) ? $countRaw : (is_numeric($countRaw) ? (int) $countRaw : 0);

        return $count === 0;
    }
}

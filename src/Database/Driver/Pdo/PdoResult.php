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

namespace Lemonade\Framework\Database\Driver\Pdo;

use Lemonade\Framework\Database\Result\ArrayDatabaseResult;

/**
 * Provides the pdo result contract for the database subsystem.
 */
final class PdoResult extends ArrayDatabaseResult
{
    /**
     * @param list<array<string, mixed>> $rows
     */
    private function __construct(array $rows)
    {
        parent::__construct($rows);
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    public static function fromRows(array $rows): self
    {
        return new self($rows);
    }

    /**
     * Provides this part of the database contract while preserving the object's current state and driver semantics.
     */
    public function num_fields(): int
    {
        if (!isset($this->rows[0])) {
            return 0;
        }

        return count($this->rows[0]);
    }

    /**
     * @return list<string>
     */
    public function list_fields(): array
    {
        if (!isset($this->rows[0])) {
            return [];
        }

        return array_keys($this->rows[0]);
    }

    /**
     * @return list<object>
     */
    public function field_data(): array
    {
        $fields = [];

        foreach ($this->list_fields() as $fieldName) {
            $fields[] = (object) [
                'name' => $fieldName,
                'type' => 'mixed',
                'max_length' => 0,
                'primary_key' => false,
                'default' => null,
            ];
        }

        return $fields;
    }

}

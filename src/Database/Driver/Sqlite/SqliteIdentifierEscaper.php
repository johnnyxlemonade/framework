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

namespace Lemonade\Framework\Database\Driver\Sqlite;

use Lemonade\Framework\Database\Sql\IdentifierEscaperInterface;
use Lemonade\Framework\Database\Sql\QuotedIdentifierEscaper;

/**
 * Escapes SQLite identifier parts with SQLite-compatible quoting rules.
 */
final readonly class SqliteIdentifierEscaper implements IdentifierEscaperInterface
{
    private QuotedIdentifierEscaper $escaper;

    /**
     * Initializes this SqliteIdentifierEscaper with the collaborators and state required by its database contract.
     */
    public function __construct(string $prefix)
    {
        $this->escaper = new QuotedIdentifierEscaper($prefix, '"');
    }

    /**
     * Provides this part of the database contract while preserving the object's current state and driver semantics.
     */
    public function identifier(string $identifier): string
    {
        return $this->escaper->identifier($identifier);
    }

    /**
     * Provides this part of the database contract while preserving the object's current state and driver semantics.
     */
    public function table(string $table): string
    {
        return $this->escaper->table($table);
    }
}

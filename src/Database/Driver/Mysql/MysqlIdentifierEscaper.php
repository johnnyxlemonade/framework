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

namespace Lemonade\Framework\Database\Driver\Mysql;

use Lemonade\Framework\Database\Sql\IdentifierEscaperInterface;
use Lemonade\Framework\Database\Sql\QuotedIdentifierEscaper;

/**
 * Applies MySQL backtick quoting and the configured prefix to SQL identifiers.
 */
final readonly class MysqlIdentifierEscaper implements IdentifierEscaperInterface
{
    private QuotedIdentifierEscaper $escaper;

    /**
     * Creates an escaper whose prefix is applied by the shared quoted-identifier implementation.
     */
    public function __construct(string $prefix)
    {
        $this->escaper = new QuotedIdentifierEscaper($prefix, '`');
    }

    /**
     * Escapes one MySQL identifier while preserving the identifier contract shared by database drivers.
     */
    public function identifier(string $identifier): string
    {
        return $this->escaper->identifier($identifier);
    }

    /**
     * Escapes a table reference and applies the configured prefix once.
     */
    public function table(string $table): string
    {
        return $this->escaper->table($table);
    }
}

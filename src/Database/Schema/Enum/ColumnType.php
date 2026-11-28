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

namespace Lemonade\Framework\Database\Schema\Enum;

/**
 * Provides the column type contract for the database subsystem.
 */
enum ColumnType: string
{
    case BigInteger = 'BIGINT';
    case Binary = 'BINARY';
    case Boolean = 'BOOLEAN';
    case Char = 'CHAR';
    case Date = 'DATE';
    case DateTime = 'DATETIME';
    case Decimal = 'DECIMAL';
    case Double = 'DOUBLE';
    case Float = 'FLOAT';
    case Integer = 'INT';
    case Json = 'JSON';
    case LongText = 'LONGTEXT';
    case MediumInteger = 'MEDIUMINT';
    case MediumText = 'MEDIUMTEXT';
    case SmallInteger = 'SMALLINT';
    case String = 'VARCHAR';
    case Text = 'TEXT';
    case Time = 'TIME';
    case Timestamp = 'TIMESTAMP';
    case TinyInteger = 'TINYINT';
    case TinyText = 'TINYTEXT';
    case Uuid = 'UUID';
}

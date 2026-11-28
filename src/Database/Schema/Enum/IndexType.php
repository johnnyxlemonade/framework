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
 * Provides the index type contract for the database subsystem.
 */
enum IndexType: string
{
    case Primary = 'PRIMARY';
    case Index = 'INDEX';
    case Unique = 'UNIQUE';
    case Fulltext = 'FULLTEXT';
    case Spatial = 'SPATIAL';
}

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

namespace Lemonade\Framework\Debug\Dump\Model;

final class DumpType
{
    public const NULL = 'null';
    public const BOOL = 'bool';
    public const INT = 'int';
    public const FLOAT = 'float';
    public const STRING = 'string';
    public const ARRAY = 'array';
    public const OBJECT = 'object';
    public const ENTRY = 'entry';
    public const PROPERTY = 'property';
    public const RESOURCE = 'resource';
    public const DEPTH_LIMIT = 'depth_limit';
    public const UNKNOWN = 'unknown';

    private function __construct()
    {
    }
}

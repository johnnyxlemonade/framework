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

use Lemonade\Framework\Debug\Dump\Contract\DumperInterface;
use Lemonade\Framework\Debug\Dump\DefaultDumperFactory;

if (!function_exists('dumper')) {
    function dumper(): DumperInterface
    {
        return DefaultDumperFactory::create();
    }
}

if (!function_exists('dump')) {
    function dump(mixed ...$values): void
    {
        dumper()->dump(...$values);
    }
}

if (!function_exists('dd')) {
    function dd(mixed ...$values): never
    {
        dumper()->dd(...$values);
    }
}

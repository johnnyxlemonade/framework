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

namespace Lemonade\Framework\Debug\Dump;

use Lemonade\Framework\Debug\Dump\Context\DumpContextFactory;
use Lemonade\Framework\Debug\Dump\Contract\DumperInterface;
use Lemonade\Framework\Debug\Dump\Inspector\NativeValueInspector;
use Lemonade\Framework\Debug\Dump\Output\EchoOutput;
use Lemonade\Framework\Debug\Dump\Renderer\CliDumpRenderer;
use Lemonade\Framework\Debug\Dump\Renderer\DumpRendererResolver;
use Lemonade\Framework\Debug\Dump\Renderer\HtmlDumpRenderer;

final class DefaultDumperFactory
{
    public static function create(?DumpOptions $options = null): DumperInterface
    {
        $options ??= DumpOptions::defaults();

        return new Dumper(
            contextFactory: new DumpContextFactory(),
            inspector: new NativeValueInspector(),
            rendererResolver: new DumpRendererResolver([
                new CliDumpRenderer(),
                new HtmlDumpRenderer($options),
            ]),
            output: new EchoOutput(),
            options: $options,
        );
    }
}

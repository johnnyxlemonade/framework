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

namespace Lemonade\Framework\Debug\Dump\Renderer;

use Lemonade\Framework\Debug\Dump\Context\DumpContext;
use Lemonade\Framework\Debug\Dump\Contract\DumpRendererInterface;
use RuntimeException;

final class DumpRendererResolver
{
    /**
     * @param list<DumpRendererInterface> $renderers
     */
    public function __construct(
        private readonly array $renderers,
    ) {
    }

    public function resolve(DumpContext $context): DumpRendererInterface
    {
        foreach ($this->renderers as $renderer) {
            if ($renderer->supports($context)) {
                return $renderer;
            }
        }

        throw new RuntimeException('No dump renderer is available for current context.');
    }
}

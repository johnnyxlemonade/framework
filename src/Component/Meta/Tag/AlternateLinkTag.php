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

namespace Lemonade\Framework\Component\Meta\Tag;

/**
 * Renders an alternate-language link tag from a language code and URL.
 */
final readonly class AlternateLinkTag extends AbstractTag
{
    protected function template(): string
    {
        return '<link rel="alternate" hreflang="%s" href="%s">';
    }
}

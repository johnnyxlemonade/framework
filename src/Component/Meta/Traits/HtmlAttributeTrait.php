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

namespace Lemonade\Framework\Component\Meta\Traits;

use function htmlspecialchars;
use function sprintf;

trait HtmlAttributeTrait
{
    private function renderTagWithAttribute(string $template, string $name, ?string $content): string
    {
        if ($content === null || $content === '') {
            return '';
        }

        return sprintf(
            $template,
            htmlspecialchars($name, ENT_QUOTES),
            htmlspecialchars($content, ENT_QUOTES),
        );
    }
}

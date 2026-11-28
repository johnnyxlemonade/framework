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

namespace Lemonade\Framework\Component\Meta\Sections;

/**
 * Defines a metadata section that contributes HTML tags to a page head.
 */
interface MetaEntityInterface
{
    /**
     * Renders this section's non-empty tags as HTML.
     */
    public function render(): string;
}

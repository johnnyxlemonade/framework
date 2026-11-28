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
 * Defines an HTML metadata tag that can suppress itself when its value is empty.
 */
interface TagInterface
{
    /**
     * Renders the tag or returns an empty string when it has no renderable value.
     */
    public function render(): string;
}

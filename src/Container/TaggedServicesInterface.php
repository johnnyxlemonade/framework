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

namespace Lemonade\Framework\Container;

/**
 * Resolves an explicitly declared service collection from the frozen container plan.
 */
interface TaggedServicesInterface
{
    /**
     * @param non-empty-string $tag
     * @return iterable<string, object>
     */
    public function tagged(string $tag): iterable;
}

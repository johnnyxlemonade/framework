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

namespace Lemonade\Framework\Discovery\Robots;

final class RobotsRule
{
    /**
     * @param list<string> $allow
     * @param list<string> $disallow
     */
    public function __construct(
        private readonly string $userAgent,
        private readonly array $allow = [],
        private readonly array $disallow = [],
    ) {
    }

    public function userAgent(): string
    {
        return $this->userAgent;
    }

    /**
     * @return list<string>
     */
    public function allow(): array
    {
        return $this->allow;
    }

    /**
     * @return list<string>
     */
    public function disallow(): array
    {
        return $this->disallow;
    }
}

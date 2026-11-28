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

namespace Lemonade\Framework\Discovery\Config;

final class RobotsConfig
{
    /**
     * @param list<RobotsRuleConfig> $rules
     * @param list<non-empty-string> $sitemaps
     */
    public function __construct(
        public bool $enabled,
        public string $route,
        public RobotsHeaderConfig $header,
        public array $rules,
        public array $sitemaps,
    ) {
    }
}

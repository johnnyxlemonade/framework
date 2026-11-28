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

namespace Lemonade\Framework\Localization\Config;

final readonly class LocalizationConfig
{
    /**
     * @param non-empty-list<string> $supportedLocales
     */
    public function __construct(
        public string $defaultLocale,
        public string $fallbackLocale,
        public array $supportedLocales,
        public LocalizationUrlConfig $url,
    ) {
    }
}

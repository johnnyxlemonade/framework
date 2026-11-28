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

namespace Lemonade\Framework\Localization;

/**
 * Provides explicit mutable values over read-only source translations
 */
interface TranslationOverrideProviderInterface
{
    /**
     * Returns groups with explicit overrides for the selected locale
     *
     * @return list<string>
     */
    public function groups(string $locale): array;

    /**
     * Returns explicit override values for one exact locale and group
     *
     * @return array<string, string>
     */
    public function group(string $locale, string $group): array;
}

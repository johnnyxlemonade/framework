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
 * Keeps source-only resolution until an application supplies a mutable override source
 */
final readonly class NullTranslationOverrideProvider implements TranslationOverrideProviderInterface
{
    /**
     * Returns no groups with explicit override values
     *
     * @return list<string>
     */
    public function groups(string $locale): array
    {
        unset($locale);

        return [];
    }

    /**
     * Returns no explicit override values
     *
     * @return array<string, string>
     */
    public function group(string $locale, string $group): array
    {
        unset($locale, $group);

        return [];
    }
}

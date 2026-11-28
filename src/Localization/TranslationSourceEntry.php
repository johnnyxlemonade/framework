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
 * Describes the effective source value for a locale, group and key identity
 */
final readonly class TranslationSourceEntry
{
    /**
     * @param list<TranslationSourceContribution> $contributions
     */
    public function __construct(
        public string $locale,
        public string $group,
        public string $key,
        public string $value,
        public array $contributions,
    ) {
    }
}

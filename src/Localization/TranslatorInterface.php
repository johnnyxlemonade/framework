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

interface TranslatorInterface
{
    public function setLocale(?string $locale): self;

    public function locale(): ?string;

    /**
     * @param array<string, scalar|null> $replacements
     */
    public function get(string $key, array $replacements = [], ?string $locale = null): string;

    /**
     * @return array<string, string>
     */
    public function group(string $group, ?string $locale = null): array;

    /**
     * @return array<string, array<string, string>>
     */
    public function all(?string $locale = null): array;
}

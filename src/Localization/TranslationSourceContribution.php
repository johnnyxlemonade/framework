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
 * Carries one source value before a higher-precedence layer replaces it
 */
final readonly class TranslationSourceContribution
{
    /**
     * Configures one resource-layer value and its provenance
     */
    public function __construct(
        public string $value,
        public TranslationSourceProvenance $provenance,
    ) {
    }
}

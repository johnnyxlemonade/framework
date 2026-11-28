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
 * Describes a registered translation resource root and its optional owner
 */
final readonly class TranslationResourceDefinition
{
    /**
     * Configures the canonical resource root path and optional source owner
     */
    public function __construct(
        public string $directory,
        public ?string $owner,
    ) {
    }
}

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
 * Describes the layer and resource root that provide a source value
 */
final readonly class TranslationSourceProvenance
{
    /**
     * Configures the source kind, root and optional declared owner
     */
    public function __construct(
        public string $kind,
        public string $directory,
        public ?string $owner = null,
    ) {
    }
}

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

namespace Lemonade\Framework\Upload\Config;

final readonly class UploadConfig
{
    /**
     * @param array<string, FileUploadProfileConfig> $files
     * @param array<string, ImageUploadProfileConfig> $images
     */
    public function __construct(
        public array $files,
        public array $images,
    ) {
    }
}

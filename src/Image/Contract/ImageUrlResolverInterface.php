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

namespace Lemonade\Framework\Image\Contract;

use Lemonade\Framework\Image\Value\ImageReference;

/**
 * Resolves a validated public image reference into a URL for presentation.
 * It does not inspect files or generate image variants.
 */
interface ImageUrlResolverInterface
{
    public function url(ImageReference $reference): string;
}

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

namespace Lemonade\Framework\Image\Value;

use Lemonade\Framework\Image\Exception\ImageValidationException;

/** Defines a positive crop area; containment within a source image is validated by the processor. */
final readonly class CropRectangle
{
    public function __construct(public int $x, public int $y, public ImageDimensions $dimensions)
    {
        if ($x < 0 || $y < 0) {
            throw new ImageValidationException('Crop origin must not be negative.');
        }
    }
}

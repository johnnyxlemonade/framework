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

use Lemonade\Framework\Image\Value\DecodedImage;
use Lemonade\Framework\Image\Value\EncodedImage;
use Lemonade\Framework\Image\Value\ImageFormat;
use Lemonade\Framework\Image\Value\ImageQuality;

/**
 * Encodes decoded images into a supported output format without choosing where
 * the resulting bytes are stored.
 */
interface ImageEncoderInterface
{
    public function encode(DecodedImage $image, ImageFormat $format, ImageQuality $quality): EncodedImage;
}

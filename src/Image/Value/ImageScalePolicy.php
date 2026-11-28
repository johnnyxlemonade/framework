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

/**
 * Determines whether rendering may enlarge an original image beyond its native pixels.
 *
 * DownscaleOnly keeps smaller originals at their native size. AllowUpscale permits
 * both geometry modes to enlarge an original to fit their target geometry.
 */
enum ImageScalePolicy: string
{
    case AllowUpscale = 'allow-upscale';
    case DownscaleOnly = 'downscale-only';
}

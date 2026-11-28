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

namespace Lemonade\Framework\Image;

use Lemonade\Framework\Image\Contract\ImageVariantRendererInterface;
use Lemonade\Framework\Image\Value\ImageAsset;
use Lemonade\Framework\Image\Value\ImageReference;
use Lemonade\Framework\Image\Value\ImageSource;
use Lemonade\Framework\Image\Value\ImageVariantDefinition;

/**
 * Coordinates one cache-aware decode, render, encode, and atomic publication flow for a derived variant
 */
final readonly class ImageVariantGenerator
{
    public function __construct(
        private ImageVariantCache $cache,
        private ImageVariantPathResolver $paths,
        private ImageVariantRendererInterface $renderer,
    ) {
    }

    /**
     * Generates or retrieves the metadata for one deterministic cached variant
     */
    public function generate(
        ImageAsset $asset,
        ImageVariantDefinition $definition,
    ): ImageReference {
        $source = ImageSource::fromFile(
            $this->paths->originalPath($asset),
        );

        return $this->cache->remember(
            $asset,
            $definition,
            fn() => $this->renderer->render(
                $source,
                $asset->original(),
                $definition,
            ),
        );
    }
}

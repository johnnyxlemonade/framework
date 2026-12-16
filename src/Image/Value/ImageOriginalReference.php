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
use Lemonade\Framework\Upload\UploadPathPolicy;

/**
 * Points to a versioned persistent source without exposing an absolute path or requiring public delivery.
 */
final readonly class ImageOriginalReference
{
    /**
     * Creates a safe versioned source reference without exposing an absolute path
     */
    public function __construct(
        private string $relativePath,
        private string $sourceVersion,
        private ImageFormat $format,
        private ImageDimensions $dimensions,
    ) {
        try {
            $normalizedPath = UploadPathPolicy::normalizeStoragePath($relativePath);
        } catch (\InvalidArgumentException $exception) {
            throw new ImageValidationException(
                'Original reference must use safe relative storage and version values.',
                previous: $exception,
            );
        }

        if ($normalizedPath !== $relativePath || preg_match('/^[A-Za-z0-9_-]+$/', $sourceVersion) !== 1) {
            throw new ImageValidationException('Original reference must use safe relative storage and version values.');
        }
    }

    /**
     * Returns the validated path relative to the private upload root
     */
    public function relativePath(): string
    {
        return $this->relativePath;
    }

    /**
     * Returns the immutable source version used to isolate derived variants
     */
    public function sourceVersion(): string
    {
        return $this->sourceVersion;
    }

    /**
     * Returns the decoded bitmap format expected for the persistent source
     */
    public function format(): ImageFormat
    {
        return $this->format;
    }

    /**
     * Returns the validated dimensions recorded for the persistent source
     */
    public function dimensions(): ImageDimensions
    {
        return $this->dimensions;
    }
}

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

namespace Lemonade\Framework\Upload\Chunk;

use Lemonade\Framework\Upload\UploadPathPolicy;
use Lemonade\Framework\Upload\ValueObject\UploadedFile;
use Lemonade\Framework\Upload\ValueObject\UploadedImage;

/**
 * Persists the stable result of chunk publication until application binding is confirmed.
 */
final readonly class ChunkUploadCompletion
{
    public function __construct(
        private string $storagePath,
        private string $mimeType,
        private int $sizeBytes,
        private ?int $width = null,
        private ?int $height = null,
        private ?int $confirmedAt = null,
    ) {
        if (
            UploadPathPolicy::normalizeStoragePath($this->storagePath) !== $this->storagePath
            || str_ends_with($this->storagePath, '.part')
            || $this->mimeType === ''
            || $this->sizeBytes <= 0
            || (($this->width === null) !== ($this->height === null))
            || ($this->width !== null && ($this->width <= 0 || $this->height <= 0))
            || ($this->confirmedAt !== null && $this->confirmedAt <= 0)
        ) {
            throw new \InvalidArgumentException('Chunk upload completion metadata is invalid.');
        }
    }

    public static function fromUpload(UploadedFile $upload, UploadPathPolicy $paths): self
    {
        $storagePath = $paths->storagePathFromStoredRelative($upload->storedRelativePath());

        return new self(
            storagePath: $storagePath,
            mimeType: $upload->mimeType(),
            sizeBytes: $upload->sizeBytes(),
            width: $upload instanceof UploadedImage ? $upload->width() : null,
            height: $upload instanceof UploadedImage ? $upload->height() : null,
        );
    }

    public function result(UploadPathPolicy $paths): UploadedFile|UploadedImage
    {
        $storedPath = $paths->resolveStoragePath($this->storagePath);
        $storedFilename = basename($this->storagePath);
        $storedRelativePath = 'uploads/' . $this->storagePath;

        if ($this->width !== null && $this->height !== null) {
            return new UploadedImage(
                $storedFilename,
                $storedPath,
                $storedRelativePath,
                $this->mimeType,
                $this->sizeBytes,
                $this->width,
                $this->height,
            );
        }

        return new UploadedFile(
            $storedFilename,
            $storedPath,
            $storedRelativePath,
            $this->mimeType,
            $this->sizeBytes,
        );
    }

    public function storagePath(): string
    {
        return $this->storagePath;
    }

    public function mimeType(): string
    {
        return $this->mimeType;
    }

    public function sizeBytes(): int
    {
        return $this->sizeBytes;
    }

    public function width(): ?int
    {
        return $this->width;
    }

    public function height(): ?int
    {
        return $this->height;
    }

    public function confirmedAt(): ?int
    {
        return $this->confirmedAt;
    }

    public function confirmed(int $timestamp): self
    {
        return new self(
            $this->storagePath,
            $this->mimeType,
            $this->sizeBytes,
            $this->width,
            $this->height,
            $this->confirmedAt ?? $timestamp,
        );
    }
}

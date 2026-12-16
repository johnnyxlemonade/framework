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

namespace Lemonade\Framework\Upload;

use Lemonade\Framework\Filesystem\DirectoryPathGenerator;
use Lemonade\Framework\Image\Contract\ImageEncoderInterface;
use Lemonade\Framework\Image\Exception\ImageException;
use Lemonade\Framework\Image\Value\ImageFormat;
use Lemonade\Framework\Image\Value\ImageQuality;
use Lemonade\Framework\Upload\Exception\UploadImageProcessingException;
use Lemonade\Framework\Upload\Staging\StagedUpload;
use Lemonade\Framework\Upload\Staging\UploadStaging;
use Lemonade\Framework\Upload\Storage\UploadStorage;
use Lemonade\Framework\Upload\ValueObject\UploadedFile;
use Lemonade\Framework\Upload\ValueObject\UploadedImage;
use Psr\Http\Message\UploadedFileInterface;

/**
 * Coordinates validation, storage, and optional image processing for uploaded files.
 *
 * @internal Applications should select configured uploaders through UploadFactory.
 */
final readonly class UploadService
{
    /**
     * Creates the upload workflow from validation, storage, and image-processing boundaries.
     */
    public function __construct(
        private FileUploadValidator $fileValidator,
        private ImageUploadValidator $imageValidator,
        private UploadStorage $storage,
        private ImageEncoderInterface $imageEncoder,
        private UploadStaging $staging,
        private DirectoryPathGenerator $directories = new DirectoryPathGenerator(),
    ) {
    }

    /**
     * Validates and stores a generic uploaded file, optionally using an idempotent server-owned publication token.
     */
    public function uploadFile(
        ?UploadedFileInterface $file,
        FileUploadOptions $options,
        ?string $publicationToken = null,
        bool $allowExistingIdentical = false,
    ): UploadedFile {
        [$targetDir, $relativeDir, $token, $partPath] = $this->target(
            $options->targetDirectory(),
            $options->targetRelativeDirectory(),
            $publicationToken,
        );
        $staged = null;

        try {
            $staged = $this->staging->stage($file, $options->maxBytes(), $partPath);

            return $this->publishFile(
                $staged,
                $options,
                $targetDir,
                $relativeDir,
                $token,
                $allowExistingIdentical,
            );
        } finally {
            $this->staging->discard($staged);
        }
    }

    /**
     * Validates and publishes an already assembled target-local chunk payload without copying it.
     *
     * @internal ChunkUploadService only.
     */
    public function completeFilePart(
        string $partPath,
        string $originalFilename,
        FileUploadOptions $options,
        string $publicationToken,
    ): UploadedFile {
        [$targetDir, $relativeDir, $token, $expectedPartPath] = $this->target(
            $options->targetDirectory(),
            $options->targetRelativeDirectory(),
            $publicationToken,
        );
        if ($partPath !== $expectedPartPath) {
            throw new \InvalidArgumentException('Chunk upload payload does not match its publication target.');
        }

        $staged = null;
        try {
            $staged = $this->staging->snapshot($partPath, $originalFilename, $options->maxBytes());

            return $this->publishFile($staged, $options, $targetDir, $relativeDir, $token, true, true);
        } finally {
            $staged?->releaseLease();
        }
    }

    /**
     * Validates and stores an image, optionally re-encoding it and reusing identical token-owned output on retry.
     */
    public function uploadImage(
        ?UploadedFileInterface $file,
        ImageUploadOptions $options,
        ?string $publicationToken = null,
        bool $allowExistingIdentical = false,
    ): UploadedImage {
        [$targetDir, $relativeDir, $token, $partPath] = $this->target(
            $options->targetDirectory(),
            $options->targetRelativeDirectory(),
            $publicationToken,
        );
        $source = null;

        try {
            $source = $this->staging->stage($file, $options->maxBytes(), $partPath);

            return $this->publishImage(
                $source,
                $options,
                $targetDir,
                $relativeDir,
                $token,
                $allowExistingIdentical,
            );
        } finally {
            $this->staging->discard($source);
        }
    }

    /**
     * Validates and publishes an already assembled target-local image chunk payload without copying it.
     *
     * @internal ChunkUploadService only.
     */
    public function completeImagePart(
        string $partPath,
        string $originalFilename,
        ImageUploadOptions $options,
        string $publicationToken,
    ): UploadedImage {
        [$targetDir, $relativeDir, $token, $expectedPartPath] = $this->target(
            $options->targetDirectory(),
            $options->targetRelativeDirectory(),
            $publicationToken,
        );
        if ($partPath !== $expectedPartPath) {
            throw new \InvalidArgumentException('Chunk upload payload does not match its publication target.');
        }

        $source = null;
        try {
            $source = $this->staging->snapshot($partPath, $originalFilename, $options->maxBytes());

            return $this->publishImage($source, $options, $targetDir, $relativeDir, $token, true, true);
        } finally {
            $source?->releaseLease();
        }
    }

    /**
     * Resolves and creates one target leaf before upload bytes are written.
     *
     * @internal ChunkUploadService only.
     * @return array{string,string,string,string}
     */
    public function target(
        string $targetDirectory,
        string $targetRelativeDirectory,
        ?string $publicationToken = null,
    ): array {
        $token = $this->storage->generateFilename(null, $publicationToken);
        $shard = $this->directories->shard($token);
        $targetDir = $this->storage->ensureTargetDirectory(rtrim($targetDirectory . '/' . $shard, '/'));
        $relativeDir = rtrim($targetRelativeDirectory . '/' . $shard, '/');

        return [
            $targetDir,
            $relativeDir,
            $token,
            $this->storage->buildPath($targetDir, $token . '.part'),
        ];
    }

    private function publishFile(
        StagedUpload $staged,
        FileUploadOptions $options,
        string $targetDir,
        string $relativeDir,
        string $token,
        bool $allowExistingIdentical,
        bool $keepWorkPath = false,
    ): UploadedFile {
        $mime = $this->fileValidator->validate($staged, $options);
        $storedFilename = $token . '.' . $this->clientExtension($staged);
        $size = $this->storage->publishSnapshot(
            $staged,
            $targetDir,
            $storedFilename,
            $allowExistingIdentical,
            $keepWorkPath,
        );

        return new UploadedFile(
            storedFilename: $storedFilename,
            storedPath: $this->storage->buildPath($targetDir, $storedFilename),
            storedRelativePath: $this->storage->buildRelativePath($relativeDir, $storedFilename),
            mimeType: $mime->value(),
            sizeBytes: $size,
        );
    }

    private function publishImage(
        StagedUpload $source,
        ImageUploadOptions $options,
        string $targetDir,
        string $relativeDir,
        string $token,
        bool $allowExistingIdentical,
        bool $keepWorkPath = false,
    ): UploadedImage {
        $publication = $source;

        try {
            $validated = $this->imageValidator->validate($source, $options);
            $mime = $validated->mimeType();
            $decoded = $validated->decodedImage();

            try {
                $format = ImageFormat::fromMimeType($mime->value());
            } catch (\InvalidArgumentException) {
                throw new UploadImageProcessingException('Image format is not supported.');
            }

            $finalDecoded = $decoded;
            if ($options->reencode()) {
                try {
                    $encoded = $this->imageEncoder->encode($decoded, $format, ImageQuality::fromInt(85));
                } catch (ImageException $exception) {
                    throw new UploadImageProcessingException('Uploaded image cannot be processed.', previous: $exception);
                }

                $publication = $this->staging->stageBytes(
                    $encoded->contents(),
                    'image.' . $format->extension(),
                    $options->maxBytes(),
                    $this->storage->buildPath($targetDir, $token . '.encoded.part'),
                );
                $finalDecoded = $this->imageValidator->validateGenerated($publication, $format, $decoded);
            }

            $storedFilename = $token . '.' . $format->extension();
            $size = $this->storage->publishSnapshot(
                $publication,
                $targetDir,
                $storedFilename,
                $allowExistingIdentical,
                $keepWorkPath,
            );
            $dimensions = $finalDecoded->dimensions();

            return new UploadedImage(
                storedFilename: $storedFilename,
                storedPath: $this->storage->buildPath($targetDir, $storedFilename),
                storedRelativePath: $this->storage->buildRelativePath($relativeDir, $storedFilename),
                mimeType: $mime->value(),
                sizeBytes: $size,
                width: $dimensions->width,
                height: $dimensions->height,
            );
        } finally {
            if ($publication !== $source) {
                $this->staging->discard($publication);
            }
        }
    }

    private function clientExtension(StagedUpload $file): string
    {
        return strtolower(pathinfo($file->clientFilename(), PATHINFO_EXTENSION));
    }
}

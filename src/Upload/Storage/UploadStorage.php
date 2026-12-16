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

namespace Lemonade\Framework\Upload\Storage;

use Closure;
use Lemonade\Framework\Filesystem\Filesystem;
use Lemonade\Framework\Localization\TranslatorInterface;
use Lemonade\Framework\Upload\Exception\UploadStorageException;
use Lemonade\Framework\Upload\Staging\StagedUpload;
use Lemonade\Framework\Upload\UploadPathPolicy;
use Lemonade\Framework\Upload\ValueObject\UploadedFile;

/**
 * Publishes caller-asserted snapshots inside private upload storage.
 *
 * This trusted-code boundary enforces paths, permissions, identity, and atomic no-clobber publication, but does not
 * perform MIME, risk, or image validation. Applications must use UploadFactory for untrusted input.
 *
 * @internal Applications should use UploadFactory so validation and storage policy cannot be separated.
 */
final readonly class UploadStorage
{
    /**
     * @var Closure(string, string): bool
     */
    private Closure $hardLink;

    /**
     * Retains filesystem and path-policy collaborators used for constrained publication.
     */
    public function __construct(
        private TranslatorInterface $translator,
        private Filesystem $filesystem,
        private UploadPathPolicy $pathPolicy,
        ?Closure $hardLink = null,
    ) {
        $this->hardLink = $hardLink ?? static fn(string $source, string $target): bool => @link($source, $target);
    }

    /**
     * Validates the upload target and creates missing directories without changing existing permissions.
     */
    public function ensureTargetDirectory(
        string $targetDirectory,
    ): string {
        $targetDir = rtrim($targetDirectory, '/\\');

        if ($targetDir === '') {
            throw new UploadStorageException($this->translator->get('upload.target_directory_missing'));
        }

        try {
            $this->pathPolicy->assertTargetDirectory($targetDir);
            $this->filesystem->create($targetDir, 0700);
        } catch (\Throwable $exception) {
            throw new UploadStorageException($this->translator->get(
                'upload.create_target_directory_failed',
                ['directory' => $targetDir],
            ), previous: $exception);
        }

        return $targetDir;
    }

    /**
     * Combines a storage-relative directory and generated filename without interpreting either as a public URL.
     *
     * @throws UploadStorageException When either path component is unsafe
     */
    public function buildRelativePath(string $targetRelativeDirectory, string $storedFilename): string
    {
        try {
            $targetRelativeDirectory = UploadPathPolicy::normalizeRelativeDirectory($targetRelativeDirectory);

            if (
                $storedFilename === ''
                || basename($storedFilename) !== $storedFilename
                || str_contains($storedFilename, "\0")
                || str_contains($storedFilename, '\\')
                || preg_match('/[\x00-\x1F\x7F]/', $storedFilename) === 1
            ) {
                throw new \InvalidArgumentException('Stored upload filename must be a safe basename.');
            }
        } catch (\InvalidArgumentException) {
            throw new UploadStorageException($this->translator->get('upload.target_directory_missing'));
        }

        return $targetRelativeDirectory . '/' . $storedFilename;
    }

    /**
     * Produces an unpredictable basename, or validates a server-owned retry token, while preserving the extension.
     */
    public function generateFilename(?string $extension = null, ?string $publicationToken = null): string
    {
        $extension = $extension !== null ? strtolower(ltrim($extension, '.')) : '';

        if ($publicationToken !== null) {
            if (preg_match('/^(?:[a-f0-9]{32}|[a-f0-9]{64})$/', $publicationToken) !== 1) {
                throw new UploadStorageException($this->translator->get('upload.filename_generation_failed'));
            }

            $filename = $publicationToken;
        } else {
            try {
                $filename = bin2hex(random_bytes(16));
            } catch (\Throwable) {
                throw new UploadStorageException($this->translator->get('upload.filename_generation_failed'));
            }
        }

        return $filename . ($extension !== '' ? '.' . $extension : '');
    }

    /**
     * Combines a validated target directory and generated filename into its publication path.
     *
     * @throws UploadStorageException When the filename is not a safe basename
     */
    public function buildPath(string $targetDirectory, string $storedFilename): string
    {
        if (
            $storedFilename === ''
            || basename($storedFilename) !== $storedFilename
            || str_contains($storedFilename, "\0")
            || str_contains($storedFilename, '\\')
            || preg_match('/[\x00-\x1F\x7F]/', $storedFilename) === 1
        ) {
            throw new UploadStorageException($this->translator->get('upload.filename_generation_failed'));
        }

        return rtrim($targetDirectory, '/\\') . DIRECTORY_SEPARATOR . $storedFilename;
    }

    /**
     * Atomically publishes a verified snapshot without exposing partial bytes or replacing an existing target.
     *
     * The sealed work file must already reside in the target directory. Publication creates one no-overwrite hardlink
     * and then removes the work name, so normal completion does not copy payload bytes.
     *
     * @throws UploadStorageException When the snapshot changes, publication collides, or rollback-safe IO fails
     */
    public function publishSnapshot(
        StagedUpload $upload,
        string $targetDirectory,
        string $storedFilename,
        bool $allowExistingIdentical = false,
        bool $keepWorkPath = false,
    ): int {
        $this->assertReadyTarget($targetDirectory);

        $storedPath = $this->buildPath($targetDirectory, $storedFilename);
        $workPath = $upload->path();

        try {
            if (dirname($workPath) !== rtrim($targetDirectory, '/\\')) {
                throw new UploadStorageException($this->translator->get('upload.tmp_not_valid'));
            }

            if (file_exists($storedPath) || is_link($storedPath)) {
                if ($allowExistingIdentical && $this->existingFileMatchesSnapshot($storedPath, $upload)) {
                    if (!$keepWorkPath) {
                        $this->removeWorkPath($workPath);
                    }

                    return $upload->sizeBytes();
                }

                throw new UploadStorageException($this->translator->get('upload.move_failed'));
            }

            if (!$upload->matchesSealedPath()) {
                throw new UploadStorageException($this->translator->get('upload.tmp_not_valid'));
            }

            if (!(($this->hardLink)($workPath, $storedPath))) {
                throw new UploadStorageException($this->translator->get('upload.move_failed'));
            }

            if (!$keepWorkPath) {
                $this->removeWorkPath($workPath);
            }

            return $upload->sizeBytes();
        } catch (\Throwable $exception) {
            if ($exception instanceof UploadStorageException) {
                throw $exception;
            }

            throw new UploadStorageException(
                $this->translator->get('upload.move_failed'),
                previous: $exception,
            );
        }
    }

    /**
     * Removes one just-published result when its owning higher-level transaction cannot be confirmed.
     *
     * The path is revalidated against the private upload root and symbolic links are never followed.
     *
     * @throws UploadStorageException When the result no longer identifies a safely removable regular file
     */
    public function rollbackPublished(UploadedFile $upload): void
    {
        $directory = dirname($upload->storedPath());
        $expectedPath = $this->buildPath($directory, $upload->storedFilename());

        if ($expectedPath !== $upload->storedPath()) {
            throw new UploadStorageException($this->translator->get('upload.move_failed'));
        }

        $this->assertReadyTarget($directory);

        if (!is_file($expectedPath) || is_link($expectedPath)) {
            throw new UploadStorageException($this->translator->get('upload.move_failed'));
        }

        $this->removePublishedPath($expectedPath);
    }

    private function assertReadyTarget(string $targetDirectory): void
    {
        try {
            $this->pathPolicy->assertTargetDirectory($targetDirectory);
        } catch (\Throwable $exception) {
            throw new UploadStorageException(
                $this->translator->get('upload.target_directory_missing'),
                previous: $exception,
            );
        }
    }

    private function existingFileMatchesSnapshot(string $storedPath, StagedUpload $upload): bool
    {
        if (!is_file($storedPath) || is_link($storedPath)) {
            return false;
        }

        try {
            $size = $this->filesystem->size($storedPath);
            $hash = $this->filesystem->hash($storedPath, 'sha256');
        } catch (\Throwable) {
            return false;
        }

        return $size === $upload->sizeBytes()
            && hash_equals($upload->sha256(), $hash);
    }

    private function removeWorkPath(string $path): void
    {
        if (!is_file($path) && !is_link($path)) {
            return;
        }

        if (!@unlink($path) || is_file($path) || is_link($path)) {
            throw new UploadStorageException($this->translator->get('upload.move_failed'));
        }
    }

    private function removePublishedPath(string $path): void
    {
        try {
            $removed = @unlink($path);
        } catch (\Throwable $exception) {
            throw new UploadStorageException(
                $this->translator->get('upload.move_failed'),
                previous: $exception,
            );
        }

        if (!$removed || is_file($path) || is_link($path)) {
            throw new UploadStorageException($this->translator->get('upload.move_failed'));
        }
    }
}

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

use Lemonade\Framework\Upload\Exception\ChunkUploadQuotaExceededException;
use Lemonade\Framework\Upload\Exception\UploadImageProcessingException;
use Lemonade\Framework\Upload\Exception\UploadStorageException;
use Lemonade\Framework\Upload\Exception\UploadValidationException;
use Lemonade\Framework\Upload\Storage\UploadStorage;
use Lemonade\Framework\Upload\UploadFactory;
use Lemonade\Framework\Upload\UploadPathPolicy;
use Lemonade\Framework\Upload\UploadService;
use Lemonade\Framework\Upload\ValueObject\UploadedFile as UploadResult;
use Lemonade\Framework\Upload\ValueObject\UploadedImage;
use Psr\Http\Message\StreamInterface;

use function json_encode;
use function random_bytes;
use function strlen;

use const JSON_THROW_ON_ERROR;

/**
 * Coordinates sequential chunk transport before delegating completed files to the existing upload pipeline.
 *
 * The service is request-scoped because it resolves the configured file or image uploader through UploadFactory.
 */
final readonly class ChunkUploadService
{
    private const int MAX_FILENAME_BYTES = 255;
    private const int MAX_PROFILE_BYTES = 128;

    /**
     * Combines transport limits, temporary persistence, and the established profile-based upload boundary.
     */
    public function __construct(
        private ChunkUploadConfig $config,
        private FilesystemChunkUploadSessionStore $store,
        private UploadFactory $uploads,
        private UploadStorage $storage,
        private UploadService $uploadService,
        private UploadPathPolicy $pathPolicy,
    ) {
    }

    /**
     * Returns the server-authoritative maximum payload size for one append request.
     */
    public function chunkBytes(): int
    {
        return $this->config->chunkBytes();
    }

    /**
     * Creates a temporary session for an explicit file or image profile after resolving its maximum final size.
     *
     * The declared size is reserved as an upper bound before any chunk data is written.
     *
     * @param array<string,mixed> $context
     */
    public function start(
        string $kind,
        string $profile,
        string $originalFilename,
        int $declaredSize,
        array $context = [],
    ): ChunkUploadSession {
        $this->validateStart($kind, $profile, $originalFilename, $declaredSize);

        $maxBytes = $this->profileMaxBytes($kind, $profile);

        if ($declaredSize > $maxBytes) {
            throw new UploadValidationException('Declared upload size exceeds the configured maximum.');
        }

        $this->validateContext($context);
        try {
            $uploadId = bin2hex(random_bytes(32));
            $publicationToken = bin2hex(random_bytes(32));
        } catch (\Throwable $exception) {
            throw new UploadStorageException('Chunk upload ID cannot be generated.', previous: $exception);
        }

        $createdAt = time();
        $options = $kind === 'file'
            ? $this->uploads->fileOptions($profile)
            : $this->uploads->imageOptions($profile);
        [, $relativeDirectory, $token] = $this->uploadService->target(
            $options->targetDirectory(),
            $options->targetRelativeDirectory(),
            $publicationToken,
        );
        $payloadStoragePath = $this->pathPolicy->workStoragePathFromStoredRelative(
            $this->storage->buildRelativePath($relativeDirectory, $token . '.part'),
        );
        $session = new ChunkUploadSession(
            uploadId: $uploadId,
            kind: $kind,
            profile: $profile,
            originalFilename: $originalFilename,
            declaredSize: $declaredSize,
            maxBytes: $maxBytes,
            currentOffset: 0,
            createdAt: $createdAt,
            expiresAt: $createdAt + $this->config->ttlSeconds(),
            payloadStoragePath: $payloadStoragePath,
            context: $context,
            chunkCount: 0,
            maxChunks: $this->config->maxChunksPerSession(),
        );

        $this->store->create($session);

        return $session;
    }

    /**
     * Returns server-authoritative metadata for an active session without exposing its payload.
     */
    public function session(string $uploadId): ChunkUploadSessionDescriptor
    {
        $result = $this->store->withLock($uploadId, function () use ($uploadId): ChunkUploadSessionDescriptor {
            $session = $this->activeSession($uploadId);

            return new ChunkUploadSessionDescriptor(
                uploadId: $session->uploadId(),
                kind: $session->kind(),
                profile: $session->profile(),
                originalFilename: $session->originalFilename(),
                declaredSize: $session->declaredSize(),
                currentOffset: $session->currentOffset(),
                context: $session->context(),
                lastChunkOffset: $session->lastChunkOffset(),
                lastChunkSize: $session->lastChunkSize(),
                lastChunkSha256: $session->lastChunkSha256(),
            );
        });

        if (!$result instanceof ChunkUploadSessionDescriptor) {
            throw new UploadValidationException('Chunk upload session does not exist.');
        }

        return $result;
    }

    /**
     * Appends one non-empty permitted chunk at the exact next byte offset of an active session.
     *
     * The body is read under the session lock and cannot advance metadata unless the complete chunk is persisted.
     */
    public function append(
        string $uploadId,
        int $offset,
        StreamInterface $body,
    ): ChunkUploadSession {
        $result = $this->store->withLock($uploadId, function () use ($uploadId, $offset, $body): ChunkUploadSession {
            $session = $this->activeSession($uploadId);
            $payloadSize = $this->store->payloadSize($uploadId);

            if ($payloadSize > $session->currentOffset()) {
                $this->store->restoreConfirmedPayload($session);
                $payloadSize = $session->currentOffset();
            }

            if ($payloadSize < $session->currentOffset()) {
                throw new UploadStorageException('Chunk upload payload does not match its metadata.');
            }

            if ($offset !== $session->currentOffset()) {
                throw new UploadValidationException('Chunk upload offset does not match the expected offset.');
            }

            if ($session->chunkCount() >= $session->maxChunks()) {
                throw new ChunkUploadQuotaExceededException(
                    'Chunk upload chunk-count limit has been reached.',
                );
            }

            return $this->store->append($session, $body, $this->config->chunkBytes());
        });

        if (!$result instanceof ChunkUploadSession) {
            throw new UploadValidationException('Chunk upload session does not exist.');
        }

        return $result;
    }

    /**
     * Verifies that the assembled payload is complete and submits it to the standard configured upload pipeline.
     *
     * Validation failures discard the temporary session, while unexpected storage or infrastructure failures leave it intact.
     */
    public function complete(string $uploadId): UploadResult|UploadedImage
    {
        $result = $this->store->withLock($uploadId, function () use ($uploadId): UploadResult|UploadedImage {
            $session = $this->activeSession($uploadId);
            if ($session->completion() instanceof ChunkUploadCompletion) {
                return $session->completion()->result($this->pathPolicy);
            }

            $payloadSize = $this->store->payloadSize($uploadId);

            if ($session->currentOffset() !== $session->declaredSize()) {
                throw new UploadValidationException('Chunk upload is not complete.');
            }

            if (
                $payloadSize !== $session->currentOffset()
                || $payloadSize !== $session->declaredSize()
                || $payloadSize > $session->maxBytes()
            ) {
                $this->store->remove($uploadId);

                throw new UploadValidationException('Chunk upload payload is inconsistent.');
            }

            $uploaded = null;
            $terminalFailure = null;

            try {
                $uploaded = $session->kind() === 'file'
                    ? $this->uploadService->completeFilePart(
                        $this->store->payloadPath($uploadId),
                        $session->originalFilename(),
                        $this->uploads->fileOptions($session->profile()),
                        $session->publicationToken(),
                    )
                    : $this->uploadService->completeImagePart(
                        $this->store->payloadPath($uploadId),
                        $session->originalFilename(),
                        $this->uploads->imageOptions($session->profile()),
                        $session->publicationToken(),
                    );
            } catch (UploadValidationException|UploadImageProcessingException $exception) {
                $terminalFailure = $exception;
            }

            if ($terminalFailure instanceof UploadValidationException) {
                $this->store->remove($uploadId);

                throw $terminalFailure;
            }

            if ($terminalFailure instanceof UploadImageProcessingException) {
                $this->store->remove($uploadId);

                throw $terminalFailure;
            }

            if (!$uploaded instanceof UploadResult) {
                throw new UploadStorageException('Chunk upload pipeline returned no persisted result.');
            }

            $completed = $session->withCompletion(ChunkUploadCompletion::fromUpload($uploaded, $this->pathPolicy));
            $this->store->save($completed);
            $this->store->discardPayload($completed);

            return $uploaded;
        });

        if (!$result instanceof UploadResult) {
            throw new UploadValidationException('Chunk upload session does not exist.');
        }

        return $result;
    }

    /**
     * Marks a durable completion receipt after its application database binding succeeds.
     */
    public function confirm(string $uploadId): void
    {
        $result = $this->store->withLock($uploadId, function () use ($uploadId): bool {
            $session = $this->activeSession($uploadId);
            $completion = $session->completion();
            if (!$completion instanceof ChunkUploadCompletion) {
                throw new UploadValidationException('Chunk upload has not been completed.');
            }

            $this->store->save($session->withCompletion($completion->confirmed(time())));

            return true;
        });

        if ($result !== true) {
            throw new UploadValidationException('Chunk upload session does not exist.');
        }
    }

    /**
     * Idempotently removes a temporary session and all of its assembled data under its session lock.
     */
    public function abort(string $uploadId): void
    {
        $this->store->withLock($uploadId, function () use ($uploadId): void {
            $this->store->remove($uploadId);
        });
    }

    /**
     * Removes expired sessions, old unreadable metadata, and bounded inactive retirement leftovers.
     *
     * @return array{removed_sessions: int, released_bytes: int}
     */
    public function cleanupExpired(): array
    {
        $removedSessions = 0;
        $releasedBytes = 0;
        $now = time();

        foreach ($this->store->uploadIds() as $uploadId) {
            $result = $this->store->tryWithLock($uploadId, function () use ($uploadId, $now): ?int {
                try {
                    $session = $this->store->load($uploadId);
                    $expired = $session === null || $session->isExpired($now);
                } catch (UploadStorageException) {
                    $expired = $this->store->sessionModifiedAt($uploadId) + $this->config->ttlSeconds() <= $now;
                }

                if (!$expired) {
                    return null;
                }

                $size = $this->store->payloadSize($uploadId);
                $this->store->remove($uploadId);

                return $size;
            });

            if (is_int($result)) {
                ++$removedSessions;
                $releasedBytes += $result;
            }
        }

        $this->store->cleanupRetired();

        return [
            'removed_sessions' => $removedSessions,
            'released_bytes' => $releasedBytes,
        ];
    }

    private function profileMaxBytes(string $kind, string $profile): int
    {
        return $kind === 'file'
            ? $this->uploads->fileOptions($profile)->maxBytes()
            : $this->uploads->imageOptions($profile)->maxBytes();
    }

    private function validateStart(string $kind, string $profile, string $originalFilename, int $declaredSize): void
    {
        if (!in_array($kind, ['file', 'image'], true)) {
            throw new UploadValidationException('Chunk upload kind must be file or image.');
        }

        if ($profile === '' || strlen($profile) > self::MAX_PROFILE_BYTES) {
            throw new UploadValidationException('Chunk upload profile is invalid.');
        }

        if (
            $originalFilename === ''
            || str_contains($originalFilename, "\0")
            || strlen($originalFilename) > self::MAX_FILENAME_BYTES
        ) {
            throw new UploadValidationException('Chunk upload filename is invalid.');
        }

        if ($declaredSize <= 0) {
            throw new UploadValidationException('Chunk upload declared size must be greater than zero.');
        }
    }

    /**
     * @param array<string, mixed> $context
     */
    private function validateContext(array $context): void
    {
        try {
            $encoded = json_encode($context, JSON_THROW_ON_ERROR);
        } catch (\Throwable $exception) {
            throw new UploadValidationException(
                'Chunk upload context must be JSON-serializable.',
                previous: $exception,
            );
        }

        if (strlen($encoded) > $this->config->maxContextBytes()) {
            throw new UploadValidationException('Chunk upload context exceeds the configured size limit.');
        }
    }

    private function activeSession(string $uploadId): ChunkUploadSession
    {
        $session = $this->store->load($uploadId);

        if (!$session instanceof ChunkUploadSession) {
            throw new UploadValidationException('Chunk upload session does not exist.');
        }

        if ($session->isExpired(time())) {
            $this->store->remove($uploadId);

            throw new UploadValidationException('Chunk upload session has expired.');
        }

        return $session;
    }
}

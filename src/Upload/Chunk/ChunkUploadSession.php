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

use InvalidArgumentException;
use Lemonade\Framework\Upload\UploadPathPolicy;

/**
 * Carries immutable metadata for one active sequential upload assembled in its target-local work file.
 *
 * Its offsets and expiry describe the trusted server-side state rather than client-supplied progress.
 */
final readonly class ChunkUploadSession
{
    /**
     * Creates a validated snapshot whose declared size and current offset cannot exceed the profile limit.
     *
     * @param array<string, mixed> $context
     */
    public function __construct(
        private string $uploadId,
        private string $kind,
        private string $profile,
        private string $originalFilename,
        private int $declaredSize,
        private int $maxBytes,
        private int $currentOffset,
        private int $createdAt,
        private int $expiresAt,
        private string $payloadStoragePath,
        private array $context = [],
        private int $chunkCount = 0,
        private int $maxChunks = ChunkUploadConfig::DEFAULT_MAX_CHUNKS_PER_SESSION,
        private int $lastChunkSize = 0,
        private ?string $lastChunkSha256 = null,
        private ?ChunkUploadCompletion $completion = null,
    ) {
        if (!in_array($this->kind, ['file', 'image'], true)) {
            throw new InvalidArgumentException('Chunk upload kind must be file or image.');
        }

        if ($this->uploadId === '' || $this->profile === '' || $this->originalFilename === '') {
            throw new InvalidArgumentException('Chunk upload session requires ID, profile, and original filename.');
        }

        try {
            $payloadStoragePath = UploadPathPolicy::normalizeWorkStoragePath($this->payloadStoragePath);
        } catch (InvalidArgumentException $exception) {
            throw new InvalidArgumentException('Chunk upload payload storage path is invalid.', previous: $exception);
        }
        if (
            $payloadStoragePath !== $this->payloadStoragePath
            || preg_match('/^[a-f0-9]{64}\.part$/D', basename($payloadStoragePath)) !== 1
        ) {
            throw new InvalidArgumentException('Chunk upload payload storage path is invalid.');
        }

        if (
            $this->declaredSize <= 0
            || $this->maxBytes <= 0
            || $this->currentOffset < 0
            || $this->chunkCount < 0
            || $this->maxChunks <= 0
        ) {
            throw new InvalidArgumentException('Chunk upload session sizes are invalid.');
        }

        if (
            $this->currentOffset > $this->declaredSize
            || $this->declaredSize > $this->maxBytes
            || $this->chunkCount > $this->maxChunks
        ) {
            throw new InvalidArgumentException('Chunk upload session offsets are invalid.');
        }

        if (
            ($this->chunkCount === 0 && ($this->lastChunkSize !== 0 || $this->lastChunkSha256 !== null))
            || ($this->chunkCount > 0 && (
                $this->lastChunkSize <= 0
                || $this->lastChunkSize > $this->currentOffset
                || preg_match('/^[a-f0-9]{64}$/', (string) $this->lastChunkSha256) !== 1
            ))
        ) {
            throw new InvalidArgumentException('Chunk upload replay metadata is invalid.');
        }

        if ($this->expiresAt <= $this->createdAt) {
            throw new InvalidArgumentException('Chunk upload session expiry must be after creation.');
        }
    }

    /**
     * Returns the unguessable identifier used to locate and lock this temporary session.
     */
    public function uploadId(): string
    {
        return $this->uploadId;
    }

    /**
     * Returns whether the session will complete through the generic file or image upload pipeline.
     */
    public function kind(): string
    {
        return $this->kind;
    }

    /**
     * Returns the configured upload profile whose policy governs completion.
     */
    public function profile(): string
    {
        return $this->profile;
    }

    /**
     * Returns the client filename retained for the existing extension validation boundary.
     */
    public function originalFilename(): string
    {
        return $this->originalFilename;
    }

    /**
     * Returns the total byte count the client declared before any payload was accepted.
     */
    public function declaredSize(): int
    {
        return $this->declaredSize;
    }

    /**
     * Returns the profile maximum captured when this session was started.
     */
    public function maxBytes(): int
    {
        return $this->maxBytes;
    }

    /**
     * Returns the next byte offset required from a sequential append request.
     *
     * @return int<0, max>
     */
    public function currentOffset(): int
    {
        return $this->currentOffset;
    }

    /**
     * Returns the server-counted number of chunks durably appended to this session.
     */
    public function chunkCount(): int
    {
        return $this->chunkCount;
    }

    /**
     * Returns the chunk-count ceiling captured when the session reserved its quota.
     */
    public function maxChunks(): int
    {
        return $this->maxChunks;
    }

    public function lastChunkOffset(): ?int
    {
        return $this->chunkCount === 0 ? null : $this->currentOffset - $this->lastChunkSize;
    }

    public function lastChunkSize(): int
    {
        return $this->lastChunkSize;
    }

    public function lastChunkSha256(): ?string
    {
        return $this->lastChunkSha256;
    }

    public function completion(): ?ChunkUploadCompletion
    {
        return $this->completion;
    }

    /**
     * Returns the private random token that makes completion retries target one stable filename.
     */
    public function publicationToken(): string
    {
        return substr(basename($this->payloadStoragePath), 0, -5);
    }

    /**
     * Returns the trusted payload key relative to the private upload root.
     */
    public function payloadStoragePath(): string
    {
        return $this->payloadStoragePath;
    }

    /**
     * Returns the UNIX timestamp at which the session was created.
     */
    public function createdAt(): int
    {
        return $this->createdAt;
    }

    /**
     * Returns the fixed UNIX timestamp after which the session must not accept more data.
     */
    public function expiresAt(): int
    {
        return $this->expiresAt;
    }

    /**
     * Returns application-owned opaque metadata persisted with this session.
     *
     * @return array<string,mixed>
     */
    public function context(): array
    {
        return $this->context;
    }

    /**
     * Reports whether the supplied UNIX timestamp is at or beyond this session's fixed expiry.
     */
    public function isExpired(int $now): bool
    {
        return $this->expiresAt <= $now;
    }

    /**
     * Returns a new metadata snapshot after a fully persisted append advances the byte offset.
     */
    public function withAppendedChunk(int $currentOffset, string $sha256): self
    {
        return new self(
            uploadId: $this->uploadId,
            kind: $this->kind,
            profile: $this->profile,
            originalFilename: $this->originalFilename,
            declaredSize: $this->declaredSize,
            maxBytes: $this->maxBytes,
            currentOffset: $currentOffset,
            createdAt: $this->createdAt,
            expiresAt: $this->expiresAt,
            payloadStoragePath: $this->payloadStoragePath,
            context: $this->context,
            chunkCount: $this->chunkCount + 1,
            maxChunks: $this->maxChunks,
            lastChunkSize: $currentOffset - $this->currentOffset,
            lastChunkSha256: $sha256,
            completion: $this->completion,
        );
    }

    public function withCompletion(ChunkUploadCompletion $completion): self
    {
        return new self(
            uploadId: $this->uploadId,
            kind: $this->kind,
            profile: $this->profile,
            originalFilename: $this->originalFilename,
            declaredSize: $this->declaredSize,
            maxBytes: $this->maxBytes,
            currentOffset: $this->currentOffset,
            createdAt: $this->createdAt,
            expiresAt: $this->expiresAt,
            payloadStoragePath: $this->payloadStoragePath,
            context: $this->context,
            chunkCount: $this->chunkCount,
            maxChunks: $this->maxChunks,
            lastChunkSize: $this->lastChunkSize,
            lastChunkSha256: $this->lastChunkSha256,
            completion: $completion,
        );
    }
}

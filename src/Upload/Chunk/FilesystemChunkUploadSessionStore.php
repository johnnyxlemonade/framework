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

use Closure;
use Lemonade\Framework\Filesystem\Exception\FilesystemException;
use Lemonade\Framework\Filesystem\Filesystem;
use Lemonade\Framework\Upload\Exception\ChunkUploadQuotaExceededException;
use Lemonade\Framework\Upload\Exception\UploadException;
use Lemonade\Framework\Upload\Exception\UploadStorageException;
use Lemonade\Framework\Upload\Exception\UploadValidationException;
use Lemonade\Framework\Upload\UploadPathPolicy;
use Psr\Http\Message\StreamInterface;
use RuntimeException;

use function clearstatcache;
use function fclose;
use function fflush;
use function file_exists;
use function filesize;
use function fopen;
use function ftruncate;
use function fwrite;
use function is_dir;
use function is_file;
use function is_link;
use function json_decode;
use function json_encode;
use function random_bytes;
use function strlen;

use const JSON_THROW_ON_ERROR;
use const LOCK_EX;
use const LOCK_NB;
use const LOCK_UN;

/**
 * Persists and serializes temporary chunk sessions below the application's writable path.
 *
 * It owns session metadata, assembled payload files, and per-session locks without exposing
 * client filenames or profiles as filesystem path components.
 *
 * @internal ChunkUploadService owns this persistence boundary.
 */
final readonly class FilesystemChunkUploadSessionStore
{
    private const string QUOTA_LOCK = '.quota.lock';
    private const string RETIRED_DIRECTORY = '.retired';
    private const string INITIALIZING_DIRECTORY = '.initializing';

    private string $root;
    /**
     * @var Closure(string, string): void
     */
    private Closure $atomicMove;

    /**
     * @var Closure(ChunkUploadSession): void|null
     */
    private ?Closure $afterSessionPublished;

    /**
     * Resolves private storage and retains the quota, path, and atomic-move boundaries used by session mutations.
     */
    public function __construct(
        private Filesystem $filesystem,
        private UploadPathPolicy $pathPolicy,
        private ChunkUploadConfig $config,
        ?Closure $atomicMove = null,
        ?Closure $afterSessionPublished = null,
    ) {
        $this->root = $this->pathPolicy->chunkRoot();
        $this->atomicMove = $atomicMove ?? $this->filesystem->move(...);
        $this->afterSessionPublished = $afterSessionPublished;
    }

    /**
     * Returns the private root under which all chunk session directories are stored.
     */
    public function root(): string
    {
        return $this->root;
    }

    /**
     * Atomically reserves global capacity and creates metadata without creating a payload file.
     *
     * @throws ChunkUploadQuotaExceededException When the active-session or reserved-byte quota is exhausted
     */
    public function create(ChunkUploadSession $session): void
    {
        $payloadPath = $this->pathPolicy->resolveWorkStoragePath($session->payloadStoragePath());
        $payloadHandle = @fopen($payloadPath, 'x+b');
        if ($payloadHandle === false) {
            throw new UploadStorageException('Chunk upload payload cannot be created.');
        }
        if (!@chmod($payloadPath, 0600)) {
            @fclose($payloadHandle);
            @unlink($payloadPath);

            throw new UploadStorageException('Chunk upload payload permissions cannot be restricted.');
        }

        $initializingDirectory = null;
        $sessionLock = null;
        $published = false;

        try {
            [$initializingDirectory, $sessionLock] = $this->prepareSession($session);
            if (!@fflush($payloadHandle) || (function_exists('fsync') && !@fsync($payloadHandle))) {
                throw new UploadStorageException('Chunk upload payload cannot be synchronized.');
            }
            @fclose($payloadHandle);

            $this->withQuotaLock(function () use ($session, $initializingDirectory): void {
                $usage = $this->quotaUsage();

                if ($usage['sessions'] >= $this->config->maxActiveSessions()) {
                    throw new ChunkUploadQuotaExceededException(
                        'Chunk upload active-session quota has been reached.',
                    );
                }

                if (
                    $session->declaredSize() > $this->config->maxReservedBytes()
                    || $usage['reserved_bytes'] > $this->config->maxReservedBytes() - $session->declaredSize()
                ) {
                    throw new ChunkUploadQuotaExceededException(
                        'Chunk upload reserved-byte quota has been reached.',
                    );
                }

                $this->publishPreparedSession($session, $initializingDirectory);
            });
            $published = true;

            if ($this->afterSessionPublished instanceof Closure) {
                ($this->afterSessionPublished)($session);
            }
        } finally {
            if (is_resource($payloadHandle)) {
                @fclose($payloadHandle);
            }
            if (is_resource($sessionLock)) {
                @flock($sessionLock, LOCK_UN);
                @fclose($sessionLock);
            }

            if (!$published && is_file($payloadPath) && !is_link($payloadPath)) {
                @unlink($payloadPath);
            }

            if (is_string($initializingDirectory) && is_dir($initializingDirectory) && !is_link($initializingDirectory)) {
                try {
                    $this->filesystem->delete($initializingDirectory);
                } catch (\Throwable) {
                    // A bounded cleanup pass reclaims interrupted initialization directories.
                }
            }
        }
    }

    /**
     * Runs a session operation while holding that session's exclusive filesystem lock.
     *
     * Missing sessions do not create lock files and return null; upload exceptions raised by the callback
     * retain their original category after the filesystem lock boundary.
     *
     * @template T
     * @param callable(): T $callback
     * @return T|null
     */
    public function withLock(string $uploadId, callable $callback): mixed
    {
        return $this->lockSession($uploadId, $callback, true);
    }

    /**
     * Runs a cleanup operation only when the session lock is immediately available.
     *
     * A missing, initializing, or currently active session returns null without waiting.
     *
     * @template T
     * @param callable(): T $callback
     * @return T|null
     */
    public function tryWithLock(string $uploadId, callable $callback): mixed
    {
        return $this->lockSession($uploadId, $callback, false);
    }

    /**
     * @template T
     * @param callable(): T $callback
     * @return T|null
     */
    private function lockSession(string $uploadId, callable $callback, bool $blocking): mixed
    {
        if (!is_dir($this->root) || is_link($this->root)) {
            return null;
        }
        $directory = $this->sessionDirectory($uploadId);

        if (!is_dir($directory) || is_link($directory)) {
            return null;
        }

        $this->pathPolicy->assertChunkDirectory($directory);
        $lockPath = $directory . DIRECTORY_SEPARATOR . 'session.lock';

        if (is_link($lockPath)) {
            throw new UploadStorageException('Chunk upload lock path is unsafe.');
        }

        $handle = @fopen($lockPath, 'r+b');

        if ($handle === false) {
            return null;
        }

        $operation = $blocking ? LOCK_EX : LOCK_EX | LOCK_NB;

        if (!@flock($handle, $operation)) {
            @fclose($handle);

            if (!$blocking) {
                return null;
            }

            throw new UploadStorageException('Chunk upload session lock cannot be acquired.');
        }

        try {
            return $callback();
        } finally {
            @flock($handle, LOCK_UN);
            @fclose($handle);
        }
    }

    /**
     * Rehydrates persisted metadata, or returns null when the session directory has no metadata file.
     */
    public function load(string $uploadId): ?ChunkUploadSession
    {
        $path = $this->metadataPath($uploadId);

        if (!is_file($path)) {
            return null;
        }

        if (is_link($path)) {
            throw new UploadStorageException('Chunk upload metadata path is unsafe.');
        }

        $metadataBytes = $this->filesystem->size($path);

        if ($metadataBytes > $this->config->maxContextBytes() + 4096) {
            throw new UploadStorageException('Chunk upload metadata exceeds its safe size limit.');
        }

        try {
            $decoded = json_decode($this->filesystem->read($path), true, flags: JSON_THROW_ON_ERROR);
        } catch (\Throwable $exception) {
            throw new UploadStorageException('Chunk upload metadata cannot be read.', previous: $exception);
        }

        if (!is_array($decoded)) {
            throw new UploadStorageException('Chunk upload metadata is invalid.');
        }

        try {
            return new ChunkUploadSession(
                uploadId: $this->stringValue($decoded, 'upload_id'),
                kind: $this->stringValue($decoded, 'kind'),
                profile: $this->stringValue($decoded, 'profile'),
                originalFilename: $this->stringValue($decoded, 'original_filename'),
                declaredSize: $this->intValue($decoded, 'declared_size'),
                maxBytes: $this->intValue($decoded, 'max_bytes'),
                currentOffset: $this->intValue($decoded, 'current_offset'),
                createdAt: $this->intValue($decoded, 'created_at'),
                expiresAt: $this->intValue($decoded, 'expires_at'),
                payloadStoragePath: $this->stringValue($decoded, 'payload_storage_path'),
                context: $this->contextValue($decoded),
                chunkCount: $this->intValue($decoded, 'chunk_count'),
                maxChunks: $this->intValue($decoded, 'max_chunks'),
                lastChunkSize: $this->intValue($decoded, 'last_chunk_size'),
                lastChunkSha256: $this->nullableStringValue($decoded, 'last_chunk_sha256'),
                completion: $this->completionValue($decoded),
            );
        } catch (\Throwable $exception) {
            throw new UploadStorageException('Chunk upload metadata is invalid.', previous: $exception);
        }
    }

    /**
     * Returns the actual assembled payload size, treating a not-yet-created payload as empty.
     */
    public function payloadSize(string $uploadId): int
    {
        $path = $this->payloadPath($uploadId);

        clearstatcache(true, $path);

        if (!is_file($path)) {
            return 0;
        }

        if (is_link($path)) {
            throw new UploadStorageException('Chunk upload payload path is unsafe.');
        }

        $size = filesize($path);

        if ($size === false) {
            throw new UploadStorageException('Chunk upload payload size cannot be determined.');
        }

        return $size;
    }

    /**
     * Returns the internal assembled-payload path for a validated session identifier.
     */
    public function payloadPath(string $uploadId): string
    {
        $session = $this->load($uploadId);
        if (!$session instanceof ChunkUploadSession) {
            throw new UploadStorageException('Chunk upload session does not exist.');
        }

        try {
            return $this->pathPolicy->resolveWorkStoragePath($session->payloadStoragePath());
        } catch (\InvalidArgumentException $exception) {
            throw new UploadStorageException('Chunk upload payload path is unsafe.', previous: $exception);
        }
    }

    /**
     * Discards bytes that reached durable storage before a crashed request could publish its higher offset.
     *
     * @internal ChunkUploadService calls this while holding the session lock.
     */
    public function restoreConfirmedPayload(ChunkUploadSession $session): void
    {
        $path = $this->payloadPath($session->uploadId());
        if (!is_file($path) || is_link($path)) {
            throw new UploadStorageException('Chunk upload payload path is unsafe.');
        }

        $handle = @fopen($path, 'r+b');
        if ($handle === false) {
            throw new UploadStorageException('Chunk upload payload cannot be restored.');
        }

        try {
            $stat = fstat($handle);
            if ($stat === false || $stat['size'] < $session->currentOffset()) {
                throw new UploadStorageException('Chunk upload payload is shorter than its confirmed offset.');
            }
            if (!ftruncate($handle, $session->currentOffset())) {
                throw new UploadStorageException('Chunk upload payload cannot be restored.');
            }
            if (!fflush($handle) || (function_exists('fsync') && !fsync($handle))) {
                throw new UploadStorageException('Chunk upload payload recovery cannot be synchronized.');
            }
        } finally {
            @fclose($handle);
        }
    }

    /**
     * Appends one already validated chunk and publishes the advanced offset only after its full payload size is verified.
     *
     * A write or metadata failure truncates the payload back to its original size before the error escapes.
     */
    public function append(ChunkUploadSession $session, StreamInterface $body, int $chunkBytes = ChunkUploadConfig::DEFAULT_CHUNK_BYTES): ChunkUploadSession
    {
        $path = $this->payloadPath($session->uploadId());
        $originalSize = $this->payloadSize($session->uploadId());

        if (is_link($path)) {
            throw new UploadStorageException('Chunk upload payload path is unsafe.');
        }

        $isNewPayload = !is_file($path);
        $handle = fopen($path, 'c+b');

        if ($handle === false) {
            throw new UploadStorageException('Chunk upload payload cannot be opened.');
        }

        try {
            if ($isNewPayload && !@chmod($path, 0600)) {
                throw new RuntimeException('Chunk upload payload permissions cannot be restricted.');
            }

            if (fseek($handle, 0, SEEK_END) !== 0) {
                throw new RuntimeException('Chunk upload payload cannot be positioned.');
            }

            $written = 0;
            $hash = hash_init('sha256');
            $remainingUpload = min(
                $chunkBytes,
                $session->declaredSize() - $session->currentOffset(),
                $session->maxBytes() - $session->currentOffset(),
            );

            while (true) {
                $remaining = $remainingUpload - $written;
                $readBytes = min(8192, $remaining + 1);
                $part = $body->read($readBytes);
                if ($part === '') {
                    if ($body->eof()) {
                        break;
                    }

                    throw new UploadValidationException('Chunk upload stream is incomplete.');
                }
                if (strlen($part) > $remaining) {
                    throw new UploadValidationException('Chunk upload exceeds its permitted size.');
                }

                $offset = 0;
                $length = strlen($part);
                while ($offset < $length) {
                    $result = fwrite($handle, substr($part, $offset));
                    if ($result === false || $result === 0) {
                        throw new RuntimeException('Chunk upload payload cannot be written.');
                    }
                    $offset += $result;
                }

                hash_update($hash, $part);
                $written += $length;
            }

            if ($written === 0) {
                throw new UploadValidationException('Chunk upload payload cannot be empty.');
            }

            if (!fflush($handle)) {
                throw new RuntimeException('Chunk upload payload cannot be flushed.');
            }
            if (function_exists('fsync') && !fsync($handle)) {
                throw new RuntimeException('Chunk upload payload cannot be synchronized.');
            }

            if ($this->payloadSize($session->uploadId()) !== $originalSize + $written) {
                throw new RuntimeException('Chunk upload payload size is invalid after append.');
            }

            $updated = $session->withAppendedChunk($originalSize + $written, hash_final($hash));
            $this->writeSession($updated);

            return $updated;
        } catch (\Throwable $exception) {
            if (!ftruncate($handle, max(0, $originalSize))) {
                throw new UploadStorageException(
                    'Chunk upload payload cannot be restored after a failed append.',
                    previous: $exception,
                );
            }
            if (!fflush($handle) || (function_exists('fsync') && !fsync($handle))) {
                throw new UploadStorageException(
                    'Chunk upload payload rollback cannot be synchronized.',
                    previous: $exception,
                );
            }

            throw $exception instanceof UploadStorageException || $exception instanceof UploadValidationException
                ? $exception
                : new UploadStorageException('Chunk upload payload cannot be appended.', previous: $exception);
        } finally {
            fclose($handle);
        }
    }

    /**
     * Persists a new session snapshot while its caller holds the session lock.
     */
    public function save(ChunkUploadSession $session): void
    {
        $this->writeSession($session);
    }

    /**
     * Removes only the target-local work name after its final hardlink and receipt are durable.
     */
    public function discardPayload(ChunkUploadSession $session): void
    {
        $path = $this->pathPolicy->resolveWorkStoragePath($session->payloadStoragePath());
        if (!is_file($path) || is_link($path)) {
            return;
        }

        @unlink($path);
    }

    /**
     * Atomically removes a session from the active namespace and then best-effort deletes its retired data.
     *
     * Once the same-filesystem rename succeeds, retries cannot observe or complete the session again.
     */
    public function remove(string $uploadId): void
    {
        $retired = $this->withQuotaLock(function () use ($uploadId): ?array {
            $directory = $this->sessionDirectory($uploadId);

            if (!is_dir($directory) || is_link($directory)) {
                return null;
            }

            $session = $this->load($uploadId);
            $payloadPath = $session instanceof ChunkUploadSession
                ? $this->pathPolicy->resolveWorkStoragePath($session->payloadStoragePath())
                : null;

            $retiredRoot = $this->retiredRoot();
            $this->ensurePrivateDirectory($retiredRoot);

            try {
                $suffix = bin2hex(random_bytes(16));
            } catch (\Throwable $exception) {
                throw new UploadStorageException(
                    'Chunk upload retirement name cannot be generated.',
                    previous: $exception,
                );
            }

            $target = $retiredRoot . DIRECTORY_SEPARATOR . $uploadId . '-' . $suffix;
            ($this->atomicMove)($directory, $target);

            return [$target, $payloadPath];
        });

        if (!is_array($retired)) {
            return;
        }

        [$retiredDirectory, $payloadPath] = $retired;

        if (is_string($payloadPath) && is_file($payloadPath) && !is_link($payloadPath)) {
            @unlink($payloadPath);
        }

        try {
            $this->filesystem->delete($retiredDirectory);
        } catch (\Throwable) {
            // The atomic retirement is authoritative; scheduled cleanup reclaims remaining bytes later.
        }
    }

    /**
     * Lazily yields syntactically valid session identifiers currently present below the chunk root.
     *
     * @return iterable<string>
     */
    public function uploadIds(): iterable
    {
        if (!is_dir($this->root)) {
            return [];
        }

        foreach ($this->filesystem->tree($this->root, false) as $shard) {
            if (
                $shard->isDir() === false
                || $shard->isLink()
                || preg_match('/^[a-f0-9]{2}$/', $shard->getFilename()) !== 1
            ) {
                continue;
            }

            foreach ($this->filesystem->tree($shard->getPathname(), false) as $session) {
                if (
                    $session->isDir()
                    && !$session->isLink()
                    && preg_match('/^[a-f0-9]{64}$/', $session->getFilename()) === 1
                ) {
                    yield $session->getFilename();
                }
            }
        }
    }

    /**
     * Best-effort removes all retired or stale interrupted-initialization directories during explicit cleanup.
     */
    public function cleanupRetired(): int
    {
        if (!is_dir($this->root) || is_link($this->root)) {
            return 0;
        }
        $retired = $this->cleanupRetiredDirectories();
        $initializing = $this->cleanupInitializingDirectories();

        return $retired['removed'] + $initializing['removed'];
    }

    /**
     * @return array{removed: int, examined: int}
     */
    private function cleanupRetiredDirectories(): array
    {
        $root = $this->retiredRoot();

        if (!is_dir($root) || is_link($root)) {
            return ['removed' => 0, 'examined' => 0];
        }

        $removed = 0;
        $examined = 0;

        foreach ($this->filesystem->tree($root, false) as $entry) {
            ++$examined;

            if (!$entry->isDir() || $entry->isLink()) {
                continue;
            }

            try {
                $this->filesystem->delete($entry->getPathname());
                ++$removed;
            } catch (\Throwable) {
                // A later automatic or explicit cleanup pass may succeed.
            }
        }

        return ['removed' => $removed, 'examined' => $examined];
    }

    /**
     * @return array{removed: int, examined: int}
     */
    private function cleanupInitializingDirectories(): array
    {
        $root = $this->initializingRoot();

        if (!is_dir($root) || is_link($root)) {
            return ['removed' => 0, 'examined' => 0];
        }

        $removed = 0;
        $examined = 0;
        $cutoff = time() - $this->config->ttlSeconds();

        foreach ($this->filesystem->tree($root, false) as $entry) {
            ++$examined;

            $directory = $entry->getPathname();

            if (
                !$entry->isDir()
                || $entry->isLink()
                || preg_match('/^[a-f0-9]{64}-[a-f0-9]{32}$/', $entry->getFilename()) !== 1
                || !$this->isOldDirectory($directory, $cutoff)
            ) {
                continue;
            }

            $lockPath = $directory . DIRECTORY_SEPARATOR . 'session.lock';

            if (!is_file($lockPath) || is_link($lockPath)) {
                continue;
            }

            $handle = @fopen($lockPath, 'r+b');

            if ($handle === false) {
                continue;
            }

            try {
                if (!@flock($handle, LOCK_EX | LOCK_NB)) {
                    continue;
                }

                if (!$this->isOldDirectory($directory, $cutoff)) {
                    continue;
                }

                try {
                    $this->filesystem->delete($directory);
                    ++$removed;
                } catch (\Throwable) {
                    // A later bounded cleanup pass may succeed.
                }
            } finally {
                @flock($handle, LOCK_UN);
                @fclose($handle);
            }
        }

        return ['removed' => $removed, 'examined' => $examined];
    }

    /**
     * Returns the directory modification timestamp used as a cleanup fallback for unreadable metadata.
     */
    public function sessionModifiedAt(string $uploadId): int
    {
        return $this->filesystem->modified($this->sessionDirectory($uploadId));
    }

    private function writeSession(ChunkUploadSession $session, ?string $directory = null): void
    {
        $path = ($directory ?? $this->sessionDirectory($session->uploadId()))
            . DIRECTORY_SEPARATOR
            . 'meta.json';
        $temporary = $path . '.new';

        try {
            $json = json_encode([
                'upload_id' => $session->uploadId(),
                'kind' => $session->kind(),
                'profile' => $session->profile(),
                'original_filename' => $session->originalFilename(),
                'declared_size' => $session->declaredSize(),
                'max_bytes' => $session->maxBytes(),
                'current_offset' => $session->currentOffset(),
                'chunk_count' => $session->chunkCount(),
                'max_chunks' => $session->maxChunks(),
                'created_at' => $session->createdAt(),
                'expires_at' => $session->expiresAt(),
                'context' => $session->context(),
                'payload_storage_path' => $session->payloadStoragePath(),
                'last_chunk_size' => $session->lastChunkSize(),
                'last_chunk_sha256' => $session->lastChunkSha256(),
                'completion' => $session->completion() === null ? null : [
                    'storage_path' => $session->completion()->storagePath(),
                    'mime_type' => $session->completion()->mimeType(),
                    'size_bytes' => $session->completion()->sizeBytes(),
                    'width' => $session->completion()->width(),
                    'height' => $session->completion()->height(),
                    'confirmed_at' => $session->completion()->confirmedAt(),
                ],
            ], JSON_THROW_ON_ERROR);

            if (strlen($json) > $this->config->maxContextBytes() + 4096) {
                throw new RuntimeException('Chunk upload metadata exceeds its safe size limit.');
            }

            if (is_link($temporary)) {
                throw new RuntimeException('Chunk upload metadata temporary path is unsafe.');
            }
            if (is_file($temporary)) {
                @unlink($temporary);
            }

            $handle = @fopen($temporary, 'x+b');
            if ($handle === false || !@chmod($temporary, 0600)) {
                if (is_resource($handle)) {
                    @fclose($handle);
                }

                throw new RuntimeException('Chunk upload metadata temporary cannot be created.');
            }

            try {
                $offset = 0;
                $length = strlen($json);
                while ($offset < $length) {
                    $written = fwrite($handle, substr($json, $offset));
                    if ($written === false || $written === 0) {
                        throw new RuntimeException('Chunk upload metadata cannot be written.');
                    }
                    $offset += $written;
                }
                if (!fflush($handle) || (function_exists('fsync') && !fsync($handle))) {
                    throw new RuntimeException('Chunk upload metadata cannot be synchronized.');
                }
            } finally {
                @fclose($handle);
            }

            $this->filesystem->move($temporary, $path);
        } catch (\Throwable $exception) {
            $this->filesystem->delete($temporary);

            throw new UploadStorageException('Chunk upload metadata cannot be written.', previous: $exception);
        }
    }

    private function sessionDirectory(string $uploadId): string
    {
        $this->assertUploadId($uploadId);

        return $this->root
            . DIRECTORY_SEPARATOR
            . substr($uploadId, 0, 2)
            . DIRECTORY_SEPARATOR
            . $uploadId;
    }

    /**
     * Creates complete metadata below the hidden initialization namespace while holding its session lock.
     *
     * @return array{string, resource}
     */
    private function prepareSession(ChunkUploadSession $session): array
    {
        $initializingRoot = $this->initializingRoot();
        $this->ensurePrivateDirectory($initializingRoot);

        try {
            $suffix = bin2hex(random_bytes(16));
        } catch (\Throwable $exception) {
            throw new UploadStorageException(
                'Chunk upload initialization name cannot be generated.',
                previous: $exception,
            );
        }

        $directory = $initializingRoot
            . DIRECTORY_SEPARATOR
            . $session->uploadId()
            . '-'
            . $suffix;

        if (file_exists($directory) || is_link($directory)) {
            throw new UploadStorageException('Chunk upload session already exists.');
        }

        $handle = null;

        try {
            $this->ensurePrivateDirectory($directory);
            $lockPath = $directory . DIRECTORY_SEPARATOR . 'session.lock';
            $handle = @fopen($lockPath, 'x+b');

            if ($handle === false || !@chmod($lockPath, 0600)) {
                throw new UploadStorageException('Chunk upload session lock cannot be created.');
            }

            if (!@flock($handle, LOCK_EX)) {
                throw new UploadStorageException('Chunk upload session lock cannot be acquired.');
            }

            $this->writeSession($session, $directory);

            return [$directory, $handle];
        } catch (\Throwable $exception) {
            if (is_resource($handle)) {
                @flock($handle, LOCK_UN);
                @fclose($handle);
            }

            $this->filesystem->delete($directory);

            if ($exception instanceof UploadException) {
                throw $exception;
            }

            throw new UploadStorageException('Chunk upload session cannot be created.', previous: $exception);
        }
    }

    private function publishPreparedSession(ChunkUploadSession $session, string $initializingDirectory): void
    {
        $directory = $this->sessionDirectory($session->uploadId());

        if (file_exists($directory) || is_link($directory)) {
            throw new UploadStorageException('Chunk upload session already exists.');
        }

        $this->ensurePrivateDirectory(dirname($directory));
        $this->filesystem->move($initializingDirectory, $directory);
    }

    /**
     * @return array{sessions: int, reserved_bytes: int}
     */
    private function quotaUsage(): array
    {
        $sessions = 0;
        $reservedBytes = 0;

        foreach ($this->uploadIds() as $uploadId) {
            $session = $this->load($uploadId);

            if (!$session instanceof ChunkUploadSession) {
                throw new UploadStorageException('Chunk upload quota cannot classify an active session.');
            }

            if ($session->completion()?->confirmedAt() !== null) {
                continue;
            }

            ++$sessions;
            $declaredSize = $session->declaredSize();

            if ($reservedBytes > PHP_INT_MAX - $declaredSize) {
                throw new UploadStorageException('Chunk upload reserved-byte accounting overflowed.');
            }

            $reservedBytes += $declaredSize;
        }

        return [
            'sessions' => $sessions,
            'reserved_bytes' => $reservedBytes,
        ];
    }

    /**
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    private function withQuotaLock(callable $callback): mixed
    {
        $this->prepareRoot();
        $lockPath = $this->root . DIRECTORY_SEPARATOR . self::QUOTA_LOCK;

        if (is_link($lockPath)) {
            throw new UploadStorageException('Chunk upload quota lock path is unsafe.');
        }

        $isNewLock = !is_file($lockPath);

        try {
            return $this->filesystem->lock($lockPath, function () use ($callback, $lockPath, $isNewLock): mixed {
                if ($isNewLock && !@chmod($lockPath, 0600)) {
                    throw new UploadStorageException('Chunk upload quota lock permissions cannot be restricted.');
                }

                return $callback();
            });
        } catch (FilesystemException $exception) {
            $previous = $exception->getPrevious();

            if ($previous instanceof UploadException) {
                throw $previous;
            }

            throw new UploadStorageException('Chunk upload quota cannot be updated.', previous: $exception);
        }
    }

    private function prepareRoot(): void
    {
        try {
            $this->ensurePrivateDirectory($this->root);
        } catch (UploadStorageException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            throw new UploadStorageException('Chunk upload root is unsafe.', previous: $exception);
        }
    }

    private function ensurePrivateDirectory(string $directory): void
    {
        $this->pathPolicy->assertChunkDirectory($directory);
        $this->filesystem->create($directory, 0700);
    }

    private function retiredRoot(): string
    {
        return $this->root . DIRECTORY_SEPARATOR . self::RETIRED_DIRECTORY;
    }

    private function initializingRoot(): string
    {
        return $this->root . DIRECTORY_SEPARATOR . self::INITIALIZING_DIRECTORY;
    }

    /** @phpstan-impure */
    private function isOldDirectory(string $directory, int $cutoff): bool
    {
        clearstatcache(true, $directory);
        $modified = @filemtime($directory);

        return is_dir($directory)
            && !is_link($directory)
            && is_int($modified)
            && $modified <= $cutoff;
    }

    private function metadataPath(string $uploadId): string
    {
        return $this->sessionDirectory($uploadId) . DIRECTORY_SEPARATOR . 'meta.json';
    }

    /**
     * Reads a required textual metadata field without coercing persisted values.
     *
     * @param array<mixed, mixed> $data
     */
    private function stringValue(array $data, string $key): string
    {
        $value = $data[$key] ?? null;

        if (!is_string($value)) {
            throw new RuntimeException('Metadata value is not a string.');
        }

        return $value;
    }

    /**
     * Reads a required integer metadata field without accepting numeric strings.
     *
     * @param array<mixed, mixed> $data
     */
    private function intValue(array $data, string $key): int
    {
        $value = $data[$key] ?? null;

        if (!is_int($value)) {
            throw new RuntimeException('Metadata value is not an integer.');
        }

        return $value;
    }

    /**
     * @param array<mixed,mixed> $data
     */
    private function nullableIntValue(array $data, string $key): ?int
    {
        $value = $data[$key] ?? null;
        if ($value !== null && !is_int($value)) {
            throw new RuntimeException('Metadata value is not a nullable integer.');
        }

        return $value;
    }

    /**
     * @param array<mixed,mixed> $data
     */
    private function nullableStringValue(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;
        if ($value !== null && !is_string($value)) {
            throw new RuntimeException('Metadata value is not a nullable string.');
        }

        return $value;
    }

    /**
     * @param array<mixed,mixed> $data
     */
    private function completionValue(array $data): ?ChunkUploadCompletion
    {
        $completion = $data['completion'] ?? null;
        if ($completion === null) {
            return null;
        }
        if (!is_array($completion)) {
            throw new RuntimeException('Chunk upload completion metadata is invalid.');
        }

        return new ChunkUploadCompletion(
            storagePath: $this->stringValue($completion, 'storage_path'),
            mimeType: $this->stringValue($completion, 'mime_type'),
            sizeBytes: $this->intValue($completion, 'size_bytes'),
            width: $this->nullableIntValue($completion, 'width'),
            height: $this->nullableIntValue($completion, 'height'),
            confirmedAt: $this->nullableIntValue($completion, 'confirmed_at'),
        );
    }

    /**
     * Reads optional opaque context without assigning application semantics to it.
     *
     * @param array<mixed,mixed> $data
     * @return array<string,mixed>
     */
    private function contextValue(array $data): array
    {
        $context = $data['context'] ?? [];

        if (!is_array($context)) {
            return [];
        }

        $resolved = [];
        foreach ($context as $key => $value) {
            if (!is_string($key)) {
                continue;
            }

            $resolved[$key] = $value;
        }

        return $resolved;
    }

    private function assertUploadId(string $uploadId): void
    {
        if (preg_match('/^[a-f0-9]{64}$/', $uploadId) !== 1) {
            throw new UploadStorageException('Chunk upload ID is invalid.');
        }
    }
}

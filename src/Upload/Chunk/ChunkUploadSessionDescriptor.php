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

/**
 * Read-only public snapshot of one active chunk upload session.
 */
final readonly class ChunkUploadSessionDescriptor
{
    /**
     * @param array<string,mixed> $context Application-owned opaque metadata
     */
    public function __construct(
        public string $uploadId,
        public string $kind,
        public string $profile,
        public string $originalFilename,
        public int $declaredSize,
        public int $currentOffset,
        public array $context,
        public ?int $lastChunkOffset = null,
        public int $lastChunkSize = 0,
        public ?string $lastChunkSha256 = null,
    ) {
    }
}

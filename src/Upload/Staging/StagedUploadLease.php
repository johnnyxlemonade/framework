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

namespace Lemonade\Framework\Upload\Staging;

/**
 * Keeps a shared lock alive while validators and publication consume one staging snapshot.
 *
 * @internal UploadStaging owns lease creation and release.
 */
final class StagedUploadLease
{
    /**
     * @var resource|null
     */
    private $handle;

    /**
     * Retains the already locked staging handle for the snapshot lifecycle.
     *
     * @param resource $handle
     */
    public function __construct($handle)
    {
        $this->handle = $handle;
    }

    /**
     * Verifies that the sealed pathname still identifies the locked regular inode and measured size.
     */
    public function matches(string $path, int $sizeBytes): bool
    {
        if (!is_resource($this->handle)) {
            return false;
        }

        clearstatcache(true, $path);

        if (!is_file($path) || is_link($path)) {
            return false;
        }

        $handleStat = fstat($this->handle);
        $pathStat = @lstat($path);

        return is_array($handleStat)
            && is_array($pathStat)
            && $handleStat['dev'] === $pathStat['dev']
            && $handleStat['ino'] === $pathStat['ino']
            && $handleStat['size'] === $sizeBytes
            && $pathStat['size'] === $sizeBytes
            && (DIRECTORY_SEPARATOR === '\\' || ($pathStat['mode'] & 0777) === 0400);
    }

    /**
     * Releases the snapshot lock exactly once so its file can be removed or reclaimed.
     */
    public function release(): void
    {
        if (!is_resource($this->handle)) {
            return;
        }

        @flock($this->handle, LOCK_UN);
        @fclose($this->handle);
        $this->handle = null;
    }

    /**
     * Releases an abandoned in-process lease while leaving its snapshot for age-based orphan cleanup.
     */
    public function __destruct()
    {
        $this->release();
    }
}

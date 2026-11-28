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

namespace Lemonade\Framework\Filesystem\Contract;

use Lemonade\Framework\Filesystem\Exception\FilesystemException;

/**
 * Defines exclusive callback execution keyed by a lock-file path.
 */
interface LockManagerInterface
{
    /**
     * Executes the given callback while holding an exclusive file lock.
     *
     * The lock file directory is created automatically if it does not exist. The lock is
     * released after the callback finishes. A callback failure remains the primary failure
     * if releasing the lock also fails.
     *
     * @template T
     * @param callable(): T $callback
     * @return T
     * @throws FilesystemException If the lock file cannot be opened, the lock
     *                             cannot be acquired or released, or the callback fails.
     */
    public function lock(string $file, callable $callback): mixed;
}

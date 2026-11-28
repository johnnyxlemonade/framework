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

namespace Lemonade\Framework\Core\Config\Exception;

use RuntimeException;

/**
 * Reports an unsafe or unavailable filesystem boundary for compiled application configuration.
 *
 * Corrupted cache data remains a cache miss; this exception is reserved for conditions where the
 * framework cannot safely protect credentials, paths, permissions, keys, or atomic writes.
 */
final class ApplicationConfigCacheException extends RuntimeException
{
}

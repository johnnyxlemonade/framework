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

namespace Lemonade\Framework\Cache\Exception;

use Psr\Cache\CacheException;

/**
 * Reports an unsafe or unusable cache persistence boundary that cannot be treated as a cache miss.
 */
final class CacheStorageException extends \RuntimeException implements CacheException
{
}

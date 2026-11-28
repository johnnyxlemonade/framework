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

use InvalidArgumentException;
use Psr\Cache\InvalidArgumentException as PsrInvalidArgumentException;

/**
 * Represents rejection of an empty cache key or one containing PSR-6 reserved characters.
 *
 * Consumers may catch this failure through the standard PSR cache exception contract.
 */
final class InvalidCacheKeyException extends InvalidArgumentException implements PsrInvalidArgumentException
{
}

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

namespace Lemonade\Framework\Database\Migration\Exception;

use InvalidArgumentException;

/**
 * Signals that a migration class cannot be discovered or mapped to a valid migration identifier.
 */
final class MigrationDiscoveryException extends InvalidArgumentException
{
}

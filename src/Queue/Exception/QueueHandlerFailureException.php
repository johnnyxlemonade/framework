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

namespace Lemonade\Framework\Queue\Exception;

use RuntimeException;
use Throwable;

final class QueueHandlerFailureException extends RuntimeException
{
    public function __construct(
        Throwable $handlerException,
        public readonly Throwable $failException,
    ) {
        parent::__construct(
            'Queue handler failed and the transport fail operation also failed: ' . $failException->getMessage(),
            previous: $handlerException,
        );
    }
}

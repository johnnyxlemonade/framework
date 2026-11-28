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

namespace Lemonade\Framework\Queue;

/**
 * Binds one renewable transport delivery to the handler's isolated Job scope.
 *
 * @internal
 */
final readonly class QueueLease implements QueueLeaseInterface
{
    /**
     * Creates a lease capability for one transport-owned delivery.
     */
    public function __construct(
        private RenewableQueueTransportInterface $transport,
        private QueuedMessage $message,
    ) {
    }

    /**
     * Extends the reservation only while the original delivery still owns it.
     */
    public function renew(): int
    {
        return $this->transport->renew($this->message);
    }
}

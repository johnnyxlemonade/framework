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
 * Extends a queue transport with cooperative renewal of an already owned delivery lease.
 */
interface RenewableQueueTransportInterface extends QueueTransportInterface
{
    /**
     * Extends a still-valid reservation and returns its new database Unix expiry time.
     *
     * @throws Exception\QueueLeaseLostException When the delivery no longer owns a live reservation.
     */
    public function renew(QueuedMessage $message): int;
}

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

namespace Lemonade\Framework\Clock;

use DateTimeImmutable;

/**
 * Provides current time through an injectable boundary without exposing its time source.
 */
interface ClockInterface
{
    /**
     * Returns an immutable timestamp representing the clock's current instant.
     */
    public function now(): DateTimeImmutable;
}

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

namespace Lemonade\Framework\Http\Config;

/**
 * Selects the one forwarded-header family that trusted proxies may supply.
 */
enum ForwardedHeaderProfile: string
{
    case None = 'none';
    case Forwarded = 'forwarded';
    case XForwarded = 'x_forwarded';
}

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

namespace Lemonade\Framework\Session\Cookie;

/**
 * Controls whether session cookies follow the verified request scheme or always require Secure.
 */
enum SessionCookieSecure: string
{
    case Auto = 'auto';
    case Always = 'always';
}

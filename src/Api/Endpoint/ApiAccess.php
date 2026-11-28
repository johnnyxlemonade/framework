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

namespace Lemonade\Framework\Api\Endpoint;

/**
 * Selects the authentication boundary enforced before an API endpoint is dispatched.
 *
 * Internal access requires an explicitly trusted identity in addition to ordinary scope checks.
 */
enum ApiAccess: string
{
    case Public = 'public';
    case Protected = 'protected';
    case DebugOnly = 'debug_only';
    case InternalOnly = 'internal_only';
}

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

namespace Lemonade\Framework\Api\Http\Middleware;

/**
 * Defines the stable PSR-7 request attribute key for an authorized API identity.
 */
final readonly class ApiIdentityRequestAttribute
{
    /**
     * Attribute name populated only after authentication and authorization succeed.
     */
    public const NAME = 'api.identity';

    private function __construct()
    {
    }
}

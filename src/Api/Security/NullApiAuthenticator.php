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

namespace Lemonade\Framework\Api\Security;

use Psr\Http\Message\ServerRequestInterface;

/**
 * Provides fail-closed authentication when no API credential mechanism is configured.
 */
final readonly class NullApiAuthenticator implements ApiAuthenticatorInterface
{
    /**
     * Always returns null and never derives identity from request metadata.
     */
    public function authenticate(ServerRequestInterface $request): ?ApiIdentity
    {
        unset($request);

        return null;
    }
}

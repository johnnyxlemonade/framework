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
 * Verifies request credentials and returns only identity claims established by that verification.
 *
 * Implementations own credential transport and may assign internal trust only from authenticated evidence.
 */
interface ApiAuthenticatorInterface
{
    /**
     * Returns the verified identity for the request, or null when authentication cannot be established.
     */
    public function authenticate(ServerRequestInterface $request): ?ApiIdentity;
}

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
 * Contributes application-owned endpoints to the canonical API registry during provider boot.
 */
interface ApiEndpointProviderInterface
{
    /**
     * Registers the provider's complete endpoint set without dispatching requests.
     */
    public function register(ApiEndpointRegistry $registry): void;
}

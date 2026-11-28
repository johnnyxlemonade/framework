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

namespace Lemonade\Framework\Session\Config;

/**
 * Resolves layered session configuration definitions into one runtime configuration
 */
final readonly class SessionConfigResolver
{
    /**
     * Applies definitions in registration order to the canonical framework defaults.
     */
    public function resolve(SessionConfigDefinition ...$definitions): SessionConfig
    {
        $config = SessionConfigDefinition::resolvedDefaults();

        foreach ($definitions as $definition) {
            $config = $definition->applyTo($config);
        }

        return $config;
    }
}

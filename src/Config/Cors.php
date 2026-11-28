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

use Lemonade\Framework\Http\Config\CorsConfigDefinition;

return CorsConfigDefinition::create()
    ->disabled()
    ->allowedOrigins([])
    ->allowedMethods([])
    ->allowedHeaders([])
    ->exposedHeaders([])
    ->allowCredentials(false)
    ->maxAge(null);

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

use Lemonade\Framework\Api\Config\ApiConfigDefinition;

return ApiConfigDefinition::create()
    ->enabled()
    ->prefix('/api')
    ->staticBearerDisabled()
    ->staticBearerScopes(['api:admin'])
    ->frameworkEnabled()
    ->healthEnabled()
    ->healthRoute('/framework/health')
    ->healthAccess('public')
    ->openApiEnabled()
    ->openApiRoute('/framework/openapi.json')
    ->openApiAccess('protected')
    ->openApiScopes(['openapi:read'])
    ->docsDisabled()
    ->docsRoute('/framework/docs')
    ->docsAccess('protected')
    ->docsScopes(['openapi:read']);

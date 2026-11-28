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

use Lemonade\Framework\Localization\Config\LocalizationConfigDefinition;

return LocalizationConfigDefinition::create()
    ->defaultLocale('en')
    ->fallbackLocale('en')
    ->supportedLocales(['en'])
    ->urlEnabled(false)
    ->localizedRouteNamePrefix('localized.')
    ->routePrefix('/{locale}')
    ->localeParameter('locale')
    ->includeDefaultLocale(false);

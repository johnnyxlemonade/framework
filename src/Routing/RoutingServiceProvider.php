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

namespace Lemonade\Framework\Routing;

use Lemonade\Framework\Container\ContainerBuilderInterface;
use Lemonade\Framework\Container\ContainerInterface;
use Lemonade\Framework\Core\ServiceProviderInterface;
use Lemonade\Framework\Localization\Config\LocalizationConfig;
use Lemonade\Framework\Localization\LocaleResolverInterface;

final class RoutingServiceProvider implements ServiceProviderInterface
{
    public function register(ContainerBuilderInterface $container): void
    {
        $container->singleton(LocaleUrlStrategyInterface::class, static function (ContainerInterface $container): LocaleUrlStrategyInterface {
            return new ConfigLocaleUrlStrategy(
                $container->get(LocalizationConfig::class),
            );
        });

        $container->singleton(UrlGenerator::class, static function (ContainerInterface $container): UrlGenerator {
            $localeResolver = $container->has(LocaleResolverInterface::class)
                ? $container->get(LocaleResolverInterface::class)
                : null;

            return new UrlGenerator(
                $container->get(Router::class),
                $localeResolver instanceof LocaleResolverInterface ? $localeResolver : null,
                $container->get(LocaleUrlStrategyInterface::class),
            );
        });
        $container->singleton('url', UrlGenerator::class);
    }
}

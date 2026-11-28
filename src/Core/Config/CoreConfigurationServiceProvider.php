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

namespace Lemonade\Framework\Core\Config;

use Lemonade\Framework\Cli\Config\CommandsConfig;
use Lemonade\Framework\Cli\Config\CommandsConfigDefinition;
use Lemonade\Framework\Cli\Config\CommandsConfigResolver;
use Lemonade\Framework\Container\ContainerBuilderInterface;
use Lemonade\Framework\Container\ContainerInterface;
use Lemonade\Framework\Core\Config;
use Lemonade\Framework\Core\Config\Definition\ConfigDefinitionRegistry;
use Lemonade\Framework\Core\ServiceProviderInterface;
use Lemonade\Framework\Http\Config\HttpServerConfig;
use Lemonade\Framework\Http\Config\HttpServerConfigDefinition;
use Lemonade\Framework\Http\Config\HttpServerConfigResolver;
use Lemonade\Framework\Http\Request\RequestContextResolver;
use Lemonade\Framework\Http\Request\TrustedProxyMatcher;
use Lemonade\Framework\Observability\Http\Config\HttpDiagnosticsConfig;
use Lemonade\Framework\Observability\Http\Config\HttpDiagnosticsConfigDefinition;
use Lemonade\Framework\Observability\Http\Config\HttpDiagnosticsConfigResolver;

/**
 * Registers the root typed-configuration services used before application providers run.
 */
final class CoreConfigurationServiceProvider implements ServiceProviderInterface
{
    /**
     * Declares configuration state and resolvers without reading application configuration eagerly.
     */
    public function register(ContainerBuilderInterface $container): void
    {
        $container->singleton(Config::class, new Config());
        $container->singleton(ConfigDefinitionRegistry::class, new ConfigDefinitionRegistry());
        $container->transient(HttpDiagnosticsConfigResolver::class, HttpDiagnosticsConfigResolver::class);
        $container->transient(HttpDiagnosticsConfig::class, static function (ContainerInterface $container): HttpDiagnosticsConfig {
            return $container
                ->get(HttpDiagnosticsConfigResolver::class)
                ->resolve(...$container->get(ConfigDefinitionRegistry::class)->typedEntriesFor(
                    HttpDiagnosticsConfigDefinition::moduleKey(),
                    HttpDiagnosticsConfigDefinition::class,
                ));
        });
        $container->transient(HttpServerConfigResolver::class, HttpServerConfigResolver::class);
        $container->transient(HttpServerConfig::class, static function (ContainerInterface $container): HttpServerConfig {
            return $container
                ->get(HttpServerConfigResolver::class)
                ->resolve(...$container->get(ConfigDefinitionRegistry::class)->typedEntriesFor(
                    HttpServerConfigDefinition::moduleKey(),
                    HttpServerConfigDefinition::class,
                ));
        });
        $container->transient(
            TrustedProxyMatcher::class,
            static fn(ContainerInterface $container): TrustedProxyMatcher => new TrustedProxyMatcher(
                $container->get(HttpServerConfig::class)->trustedProxies(),
            ),
        );
        $container->transient(RequestContextResolver::class, RequestContextResolver::class);
        $container->singleton(AppConfigResolver::class, AppConfigResolver::class);
        $container->singleton(AppConfig::class, static function (ContainerInterface $container): AppConfig {
            return $container
                ->get(AppConfigResolver::class)
                ->resolve(...$container->get(ConfigDefinitionRegistry::class)->typedEntriesFor(
                    AppConfigDefinition::moduleKey(),
                    AppConfigDefinition::class,
                ));
        });
        $container->singleton(FrameworkConfigResolver::class, FrameworkConfigResolver::class);
        $container->singleton(FrameworkConfig::class, static function (ContainerInterface $container): FrameworkConfig {
            return $container
                ->get(FrameworkConfigResolver::class)
                ->resolve(...$container->get(ConfigDefinitionRegistry::class)->typedEntriesFor(
                    FrameworkConfigDefinition::moduleKey(),
                    FrameworkConfigDefinition::class,
                ));
        });
        $container->singleton(ProvidersConfigResolver::class, ProvidersConfigResolver::class);
        $container->singleton(ProvidersConfig::class, static function (ContainerInterface $container): ProvidersConfig {
            return $container
                ->get(ProvidersConfigResolver::class)
                ->resolve(...$container->get(ConfigDefinitionRegistry::class)->typedEntriesFor(
                    ProvidersConfigDefinition::moduleKey(),
                    ProvidersConfigDefinition::class,
                ));
        });
        $container->singleton(CommandsConfigResolver::class, CommandsConfigResolver::class);
        $container->singleton(CommandsConfig::class, static function (ContainerInterface $container): CommandsConfig {
            return $container
                ->get(CommandsConfigResolver::class)
                ->resolve(...$container->get(ConfigDefinitionRegistry::class)->typedEntriesFor(
                    CommandsConfigDefinition::moduleKey(),
                    CommandsConfigDefinition::class,
                ));
        });
    }
}

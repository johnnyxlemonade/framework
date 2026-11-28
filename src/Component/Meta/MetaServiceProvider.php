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

namespace Lemonade\Framework\Component\Meta;

use Lemonade\Framework\Component\Meta\Config\MetaConfig;
use Lemonade\Framework\Component\Meta\Config\MetaConfigDefinition;
use Lemonade\Framework\Component\Meta\Config\MetaConfigResolver;
use Lemonade\Framework\Container\ContainerBuilderInterface;
use Lemonade\Framework\Container\ContainerInterface;
use Lemonade\Framework\Core\Config\Definition\ConfigDefinitionRegistry;
use Lemonade\Framework\Core\ServiceProviderInterface;

/**
 * Registers metadata configuration resolution and the metadata rendering component.
 */
final class MetaServiceProvider implements ServiceProviderInterface
{
    /**
     * Adds shared metadata services and resolves registered metadata definitions lazily.
     */
    public function register(ContainerBuilderInterface $container): void
    {
        $container->singleton(MetaConfigResolver::class, MetaConfigResolver::class);
        $container->singleton(MetaConfig::class, static function (ContainerInterface $container): MetaConfig {
            return $container
                ->get(MetaConfigResolver::class)
                ->resolve(...$container->get(ConfigDefinitionRegistry::class)->typedEntriesFor(
                    MetaConfigDefinition::moduleKey(),
                    MetaConfigDefinition::class,
                ));
        });

        $container->singleton(MetaComponent::class, static function (ContainerInterface $container): MetaComponent {
            return new MetaComponent($container->get(MetaConfig::class));
        });
    }
}

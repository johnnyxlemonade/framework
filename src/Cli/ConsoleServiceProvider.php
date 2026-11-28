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

namespace Lemonade\Framework\Cli;

use Lemonade\Framework\Container\ContainerBuilderInterface;
use Lemonade\Framework\Container\ContainerInterface;
use Lemonade\Framework\Container\ScopeFactoryInterface;
use Lemonade\Framework\Core\ServiceProviderInterface;

/**
 * Registers the shared command registry and command-scope invoker services.
 */
final class ConsoleServiceProvider implements ServiceProviderInterface
{
    /**
     * Adds the singleton CLI runtime services to the application container.
     */
    public function register(ContainerBuilderInterface $container): void
    {
        $container->singleton(CommandRegistry::class, static fn(ContainerInterface $container): CommandRegistry => new CommandRegistry($container));
        $container->singleton(CommandInvoker::class, static function (ContainerInterface $container): CommandInvoker {
            if (!$container instanceof ScopeFactoryInterface) {
                throw new \LogicException(sprintf(
                    'CLI command invocation requires a container implementing %s.',
                    ScopeFactoryInterface::class,
                ));
            }

            return new CommandInvoker($container);
        });
    }
}

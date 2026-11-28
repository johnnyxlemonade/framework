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

namespace Lemonade\Framework\Component\Breadcrumb;

use Lemonade\Framework\Container\ContainerBuilderInterface;
use Lemonade\Framework\Core\ServiceProviderInterface;

/**
 * Registers the stateless breadcrumb renderer and component for application use.
 */
final class BreadcrumbServiceProvider implements ServiceProviderInterface
{
    /**
     * Adds breadcrumb runtime services without requiring application configuration.
     */
    public function register(ContainerBuilderInterface $container): void
    {
        $container->singleton(BreadcrumbRenderer::class, BreadcrumbRenderer::class);
        $container->singleton(BreadcrumbComponent::class, BreadcrumbComponent::class);
    }
}

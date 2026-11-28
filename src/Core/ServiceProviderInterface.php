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

namespace Lemonade\Framework\Core;

use Lemonade\Framework\Container\ContainerBuilderInterface;

/**
 * Defines the contract for framework service providers.
 *
 * Service providers register services, aliases and related dependencies
 * in the application container during framework bootstrap.
 */
interface ServiceProviderInterface
{
    /**
     * Registers the provider's services in the application container.
     *
     * @param ContainerBuilderInterface $container Container definition builder.
     */
    public function register(ContainerBuilderInterface $container): void;
}

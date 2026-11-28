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

namespace Lemonade\Framework\Discovery\Sitemap;

use Lemonade\Framework\Container\ContainerInterface;
use Lemonade\Framework\Discovery\Config\SitemapConfig;

final class SitemapProviderRegistry
{
    public function __construct(
        private readonly ContainerInterface $container,
        private readonly SitemapConfig $config,
        private readonly RouteSitemapProvider $routeProvider,
    ) {
    }

    /**
     * @return iterable<SitemapProviderInterface>
     */
    public function providers(): iterable
    {
        yield $this->routeProvider;

        foreach ($this->config->providers as $providerClass) {
            $resolved = $this->container->get($providerClass);
            if (!$resolved instanceof SitemapProviderInterface) {
                throw new SitemapException(sprintf(
                    'Sitemap provider "%s" must implement %s.',
                    $providerClass,
                    SitemapProviderInterface::class,
                ));
            }

            yield $resolved;
        }
    }
}

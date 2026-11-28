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

use Lemonade\Framework\Discovery\Config\SitemapConfig;
use Lemonade\Framework\Routing\Exception\MissingRouteParameterException;
use Lemonade\Framework\Routing\Exception\RouteNotFoundException;
use Lemonade\Framework\Routing\UrlGenerator;

final class RouteSitemapProvider implements SitemapProviderInterface
{
    public function __construct(
        private readonly SitemapConfig $config,
        private readonly UrlGenerator $urlGenerator,
    ) {
    }

    public function urls(): iterable
    {
        $mode = $this->config->onInvalidUrl;

        foreach ($this->config->routes as $item) {
            if (trim($item->name) === '') {
                if ($mode === 'skip') {
                    continue;
                }

                throw new SitemapException('Route sitemap item requires non-empty "name".');
            }

            try {
                yield SitemapUrl::create(
                    $this->urlGenerator->route($item->name, $item->params),
                    $item->lastmod,
                    $item->changefreq,
                    $item->priority,
                );
            } catch (RouteNotFoundException|MissingRouteParameterException|\InvalidArgumentException $exception) {
                if ($mode === 'skip') {
                    continue;
                }

                throw new SitemapException($exception->getMessage(), 0, $exception);
            }
        }
    }
}

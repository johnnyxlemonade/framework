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

use Psr\Http\Server\MiddlewareInterface;

class RouteGroup
{
    /**
     * @param array<int, Route> $routes
     */
    public function __construct(
        private readonly array $routes,
    ) {
    }

    /**
     * @param class-string<MiddlewareInterface> ...$middleware
     */
    public function middleware(string ...$middleware): self
    {
        foreach ($this->routes as $route) {
            $route->middleware(...$middleware);
        }

        return $this;
    }

    /**
     * @return array<int, Route>
     */
    public function routes(): array
    {
        return $this->routes;
    }
}

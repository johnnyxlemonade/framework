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

namespace Lemonade\Framework\Http\Middleware;

use Lemonade\Framework\Http\HttpStatus;
use Lemonade\Framework\Http\Request\HttpMethod;
use Lemonade\Framework\Routing\Router;
use Lemonade\Framework\Routing\RouteRequestAttributes;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Supplies automatic OPTIONS responses when no explicit OPTIONS route owns a path.
 */
final readonly class OptionsMiddleware implements MiddlewareInterface
{
    /**
     * Initializes automatic OPTIONS handling against the shared route collection.
     */
    public function __construct(
        private Router $router,
        private ResponseFactoryInterface $responseFactory,
    ) {
    }

    /**
     * Delegates non-OPTIONS and explicit routes, otherwise returns the allowed methods.
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (strtoupper($request->getMethod()) !== HttpMethod::OPTIONS->value) {
            return $handler->handle($request);
        }

        $dispatchPath = $request->getAttribute(RouteRequestAttributes::DISPATCH_PATH);
        $path = is_string($dispatchPath) ? $dispatchPath : $request->getUri()->getPath();

        if ($this->router->hasExplicitRouteForPath(HttpMethod::OPTIONS, $path, $request)) {
            return $handler->handle($request);
        }

        $allowedMethods = $this->router->allowedMethodsForPath($path, $request);
        if ($allowedMethods === []) {
            return $handler->handle($request);
        }

        return $this->responseFactory
            ->createResponse(HttpStatus::NO_CONTENT->value)
            ->withHeader('Allow', implode(', ', $allowedMethods));
    }
}

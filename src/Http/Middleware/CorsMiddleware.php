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

use Lemonade\Framework\Http\Config\CorsConfig;
use Lemonade\Framework\Http\HttpStatus;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Applies the resolved CORS policy and terminates valid preflight requests.
 */
final readonly class CorsMiddleware implements MiddlewareInterface
{
    /**
     * Connects the immutable CORS policy with blank-response creation.
     */
    public function __construct(
        private CorsConfig $config,
        private ResponseFactoryInterface $responseFactory,
    ) {
    }

    /**
     * Delegates ordinary requests and adds CORS headers only for configured allowed origins.
     *
     * @throws \InvalidArgumentException When credentials are combined with a wildcard origin
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!$this->config->enabled) {
            return $handler->handle($request);
        }

        $origin = trim($request->getHeaderLine('Origin'));
        if ($origin === '') {
            return $handler->handle($request);
        }

        $allowedOrigins = $this->config->allowedOrigins;
        $allowCredentials = $this->config->allowCredentials;

        if ($allowCredentials && in_array('*', $allowedOrigins, true)) {
            throw new \InvalidArgumentException(
                'Invalid CORS configuration: wildcard origin is not allowed when credentials are enabled.',
            );
        }

        $preflight = $this->isPreflightRequest($request);
        $originAllowed = in_array('*', $allowedOrigins, true) || in_array($origin, $allowedOrigins, true);

        if (!$originAllowed) {
            if ($preflight) {
                return $this->withVaryOrigin($this->responseFactory->createResponse(HttpStatus::FORBIDDEN->value));
            }

            return $handler->handle($request);
        }

        if ($preflight) {
            return $this->buildPreflightResponse($origin, $allowCredentials);
        }

        $response = $handler->handle($request);

        return $this->applyCorsResponseHeaders($response, $origin, $allowCredentials, false);
    }

    private function isPreflightRequest(ServerRequestInterface $request): bool
    {
        return strtoupper($request->getMethod()) === 'OPTIONS'
            && trim($request->getHeaderLine('Origin')) !== ''
            && trim($request->getHeaderLine('Access-Control-Request-Method')) !== '';
    }

    private function buildPreflightResponse(string $origin, bool $allowCredentials): ResponseInterface
    {
        $response = $this->responseFactory->createResponse(HttpStatus::NO_CONTENT->value);

        return $this->applyCorsResponseHeaders($response, $origin, $allowCredentials, true);
    }

    private function applyCorsResponseHeaders(
        ResponseInterface $response,
        string $origin,
        bool $allowCredentials,
        bool $preflight,
    ): ResponseInterface {
        $allowedOrigins = $this->config->allowedOrigins;
        $allowedMethods = $this->config->allowedMethods;
        $allowedHeaders = $this->config->allowedHeaders;
        $exposedHeaders = $this->config->exposedHeaders;
        $maxAge = $this->config->maxAge;

        $allowOriginHeader = in_array('*', $allowedOrigins, true) && !$allowCredentials ? '*' : $origin;
        $response = $response->withHeader('Access-Control-Allow-Origin', $allowOriginHeader);

        if ($allowCredentials) {
            $response = $response->withHeader('Access-Control-Allow-Credentials', 'true');
        }

        if ($preflight) {
            if ($allowedMethods !== []) {
                $response = $response->withHeader('Access-Control-Allow-Methods', implode(', ', $allowedMethods));
            }

            if ($allowedHeaders !== []) {
                $response = $response->withHeader('Access-Control-Allow-Headers', implode(', ', $allowedHeaders));
            }

            if ($maxAge !== null) {
                $response = $response->withHeader('Access-Control-Max-Age', (string) $maxAge);
            }
        } elseif ($exposedHeaders !== []) {
            $response = $response->withHeader('Access-Control-Expose-Headers', implode(', ', $exposedHeaders));
        }

        return $this->withVaryOrigin($response);
    }

    private function withVaryOrigin(ResponseInterface $response): ResponseInterface
    {
        $current = $response->getHeaderLine('Vary');

        if ($current === '') {
            return $response->withHeader('Vary', 'Origin');
        }

        $parts = array_values(array_filter(
            array_map('trim', explode(',', $current)),
            static fn(string $part): bool => $part !== '',
        ));

        $normalized = array_map(
            static fn(string $part): string => strtolower($part),
            $parts,
        );

        if (!in_array('origin', $normalized, true)) {
            $parts[] = 'Origin';
        }

        return $response->withHeader('Vary', implode(', ', $parts));
    }
}

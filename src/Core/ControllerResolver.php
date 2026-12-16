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

use Lemonade\Framework\Container\ContainerInterface;
use Lemonade\Framework\Container\ScopedContainerInterface;
use Lemonade\Framework\Container\ScopeKind;
use Lemonade\Framework\Core\Controller\ControllerActionInspector;
use Lemonade\Framework\Core\Controller\ControllerArgumentBinder;
use Lemonade\Framework\Core\Controller\ControllerResultNormalizer;
use Lemonade\Framework\Http\Response\Responses;
use Lemonade\Framework\Observability\Http\HttpCheckpoint;
use Lemonade\Framework\Observability\Http\Internal\HttpInstrumentation;
use Lemonade\Framework\Routing\RouteMatch;
use Psr\Http\Message\ResponseInterface as PsrResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use RuntimeException;

/**
 * Route-to-controller dispatcher for HTTP requests.
 *
 * The resolver obtains controller instances through the dependency injection
 * container, resolves the current scoped PSR-7 server request for the dispatch cycle,
 * resolves action parameters from the request and route parameters, performs
 * scalar conversion for builtin parameter types, invokes the controller
 * action, and normalizes the result to a PSR-7 response.
 */
final class ControllerResolver
{
    private readonly ControllerActionInspector $actionInspector;

    private readonly ControllerArgumentBinder $argumentBinder;

    private ?ControllerResultNormalizer $resultNormalizer = null;

    /**
     * Accepts the scoped container used for controller resolution and optional diagnostics.
     */
    public function __construct(
        private readonly ContainerInterface $container,
        private readonly ?HttpInstrumentation $diagnostics = null,
    ) {
        $this->actionInspector = new ControllerActionInspector();
        $this->argumentBinder = new ControllerArgumentBinder();
    }

    /**
     * Dispatches the matched controller action and normalizes its result to a PSR-7 response.
     *
     * The resolver binds the final route-middleware request into the active scope,
     * then reads the controller class, action, and route
     * parameters from the route match, resolves the controller through the
     * container, injects `ServerRequestInterface` action parameters directly, maps named
     * route parameters to action arguments, converts builtin `int`, `float`,
     * `bool`, and `string` parameters, applies declared default values when
     * route parameters are absent, invokes the action, and normalizes the
     * result.
     *
     * Existing PSR responses are returned unchanged. Scalar, stringable, and
     * `null` results are converted to a `200 text/html; charset=UTF-8`
     * response.
     *
     * @param RouteMatch $match Matched route carrying the controller class, action, and named route parameters.
     * @param ServerRequestInterface $request Current request used for dispatch and optional action injection.
     *
     * @throws RuntimeException If the controller class is empty, the resolved controller is not an object,
     *     the action is missing, a required action parameter cannot be resolved, scalar parameter conversion fails,
     *     or the controller action result cannot be normalized to a supported response type.
     */
    public function handle(RouteMatch $match, ServerRequestInterface $request): PsrResponseInterface
    {
        $actionDefinition = $match->controllerAction();
        $controllerClass = $actionDefinition->controllerClass();
        $action = $actionDefinition->method();
        $controllerClass = trim($controllerClass);
        if ($controllerClass === '') {
            throw new RuntimeException('Resolved controller class must be a non-empty string.');
        }
        /** @var non-empty-string $controllerClass */

        if (
            $this->container instanceof ScopedContainerInterface
            && $this->container->kind() === ScopeKind::Request
        ) {
            $this->container->bindScopedInstance(ServerRequestInterface::class, $request);
        }

        $this->diagnostics?->checkpoint(HttpCheckpoint::ControllerResolutionStarted);
        $controller = $this->container->get($controllerClass);
        if (!is_object($controller)) {
            throw new RuntimeException(sprintf(
                'Resolved controller "%s" must be an object.',
                $controllerClass,
            ));
        }

        $resolvedAction = $this->actionInspector->inspect($controller, $controllerClass, $action);

        $this->diagnostics?->checkpoint(HttpCheckpoint::ControllerResolved);
        $args = $this->argumentBinder->bind($resolvedAction, $match, $request);

        $this->diagnostics?->checkpoint(HttpCheckpoint::ControllerActionStarted);
        $result = $resolvedAction->method()->invokeArgs($resolvedAction->controller(), $args);
        $this->diagnostics?->checkpoint(HttpCheckpoint::ControllerActionFinished);

        $response = $result instanceof PsrResponseInterface
            ? $result
            : ($this->resultNormalizer ??= new ControllerResultNormalizer(
                $this->container->get(Responses::class),
            ))->normalize($result);
        $this->diagnostics?->checkpoint(HttpCheckpoint::ResponseCreated);

        return $response;
    }

}

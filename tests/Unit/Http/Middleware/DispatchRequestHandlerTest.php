<?php

declare(strict_types=1);

namespace Lemonade\Framework\Tests\Unit\Http\Middleware;

use Lemonade\Framework\Container\Container;
use Lemonade\Framework\Container\ContainerInterface;
use Lemonade\Framework\Container\ScopeKind;
use Lemonade\Framework\Core\ControllerResolver;
use Lemonade\Framework\Core\Http\RequestData;
use Lemonade\Framework\Http\Middleware\DispatchRequestHandler;
use Lemonade\Framework\Http\Middleware\MiddlewarePipeline;
use Lemonade\Framework\Http\Middleware\MiddlewareResolver;
use Lemonade\Framework\Routing\RouteMatch;
use Lemonade\Framework\Routing\Router;
use Lemonade\Framework\Routing\RouteRequestAttributes;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class DispatchRequestHandlerTest extends TestCase
{
    protected function tearDown(): void
    {
        DispatchFlowRecorder::$events = [];
        DispatchRouteContextMiddleware::$match = null;
        DispatchContextController::$match = null;
        DispatchContextController::$request = null;
        GlobalRouteContextMiddleware::$match = null;
        DispatchRequestIdentityController::$constructorRequests = [];
        DispatchRequestIdentityController::$actionRequests = [];
        DispatchRequestIdentityController::$requestDataRequests = [];
        DispatchRequestDataController::$requestData = null;
        DispatchRequestDataController::$actionRequest = null;
        RequestDataResolvingMiddleware::$resolvedData = null;
    }

    public function testHandleResolvesRouteAndRunsRouteMiddlewareBeforeController(): void
    {
        $container = $this->buildContainer();
        $router = new Router();
        $router->get('/demo', \Lemonade\Framework\Routing\ControllerAction::for(DispatchTestController::class, 'index'))
            ->middleware(DispatchMiddlewareOne::class, DispatchMiddlewareTwo::class);

        $handler = $this->buildHandler($router, $container);
        $request = (new Psr17Factory())->createServerRequest('GET', '/demo');
        $response = $handler->handle($request);

        self::assertSame('m1-before,m2-before,controller,m2-after,m1-after', (string) $response->getBody());
    }

    public function testInvalidResolvedMiddlewareThrowsRuntimeExceptionWithClassName(): void
    {
        $container = $this->buildContainer();
        $container->set(DispatchMiddlewareOne::class, new \stdClass());

        $router = new Router();
        $router->get('/demo', \Lemonade\Framework\Routing\ControllerAction::for(DispatchTestController::class, 'index'))
            ->middleware(DispatchMiddlewareOne::class);

        $handler = $this->buildHandler($router, $container);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage(sprintf(
            'Target class "%s" is not a valid middleware.',
            DispatchMiddlewareOne::class,
        ));
        $handler->handle((new Psr17Factory())->createServerRequest('GET', '/demo'));
    }

    public function testDispatchWorksWithoutDiagnostics(): void
    {
        $container = $this->buildContainer();
        $router = new Router();
        $router->get('/demo', \Lemonade\Framework\Routing\ControllerAction::for(DispatchTestController::class, 'index'));

        $handler = $this->buildHandler($router, $container);
        $response = $handler->handle((new Psr17Factory())->createServerRequest('GET', '/demo'));

        self::assertSame('controller', (string) $response->getBody());
    }

    public function testMatchedRouteContextIsSharedByRouteMiddlewareAndController(): void
    {
        $container = $this->buildContainer();
        $router = new Router();
        $router->getNamed('dispatch.context', '/context/{id}', \Lemonade\Framework\Routing\ControllerAction::for(DispatchContextController::class, 'show'))
            ->middleware(DispatchRouteContextMiddleware::class);

        $response = MiddlewarePipeline::create(
            [new GlobalRouteContextMiddleware()],
            $this->buildHandler($router, $container),
        )->handle((new Psr17Factory())->createServerRequest('GET', '/context/42'));

        self::assertSame('42', (string) $response->getBody());
        self::assertNull(GlobalRouteContextMiddleware::$match);
        self::assertInstanceOf(RouteMatch::class, DispatchRouteContextMiddleware::$match);
        self::assertSame(DispatchRouteContextMiddleware::$match, DispatchContextController::$match);
        self::assertInstanceOf(RouteMatch::class, DispatchContextController::$match);
        self::assertSame('dispatch.context', DispatchContextController::$match->name());
        self::assertSame(['id' => '42'], DispatchContextController::$match->params());
    }

    public function testHandleReusesCanonicalRouteMatchPreparedByGlobalAuthorization(): void
    {
        $container = $this->buildContainer();
        $router = new Router();
        $router->getNamed(
            'dispatch.prematched',
            '/context/{id}',
            \Lemonade\Framework\Routing\ControllerAction::for(DispatchContextController::class, 'show'),
        );
        $request = (new Psr17Factory())->createServerRequest('GET', '/context/42');
        $match = $router->match($request);

        $response = $this->buildHandler($router, $container)->handle(
            $request->withAttribute(RouteRequestAttributes::MATCH, $match),
        );

        self::assertSame('42', (string) $response->getBody());
        self::assertSame($match, DispatchContextController::$match);
    }

    public function testNonMatchedRequestDoesNotExposeRouteContextToGlobalMiddleware(): void
    {
        $pipeline = MiddlewarePipeline::create(
            [new GlobalRouteContextMiddleware()],
            $this->buildHandler(new Router(), $this->buildContainer()),
        );

        $this->expectException(\Lemonade\Framework\Routing\Exception\RouteNotFoundException::class);

        try {
            $pipeline->handle((new Psr17Factory())->createServerRequest('GET', '/missing'));
        } finally {
            self::assertNull(GlobalRouteContextMiddleware::$match);
        }
    }

    public function testMatchedRequestReplacesTheScopeLocalRequestBinding(): void
    {
        $container = $this->buildContainer();
        $scope = $container->beginScope(ScopeKind::Request);
        $originalRequest = (new Psr17Factory())->createServerRequest('GET', '/context/42');
        $scope->bindScopedInstance(ServerRequestInterface::class, $originalRequest);

        $router = new Router();
        $router->get('/context/{id}', \Lemonade\Framework\Routing\ControllerAction::for(DispatchContextController::class, 'show'));
        $handler = new DispatchRequestHandler(
            router: $router,
            resolver: new ControllerResolver($scope),
            middlewareResolver: new MiddlewareResolver($scope),
            scope: $scope,
        );

        $handler->handle($originalRequest);

        $matchedRequest = $scope->get(ServerRequestInterface::class);

        self::assertInstanceOf(ServerRequestInterface::class, $matchedRequest);
        self::assertNotSame($originalRequest, $matchedRequest);
        self::assertSame($matchedRequest, DispatchContextController::$request);
        self::assertInstanceOf(RouteMatch::class, $matchedRequest->getAttribute(RouteRequestAttributes::MATCH));
    }

    public function testRouteMiddlewareRequestIsIdenticalInControllerConstructorActionAndNewRequestData(): void
    {
        $container = $this->buildContainer();
        $scope = $container->beginScope(ScopeKind::Request);
        $originalRequest = (new Psr17Factory())
            ->createServerRequest('GET', '/request-identity')
            ->withHeader('X-Request-Id', 'route-request');
        $scope->bindScopedInstance(ServerRequestInterface::class, $originalRequest);
        $router = new Router();
        $router->get(
            '/request-identity',
            \Lemonade\Framework\Routing\ControllerAction::for(DispatchRequestIdentityController::class, 'show'),
        )->middleware(RouteRequestMutationMiddleware::class);
        $handler = new DispatchRequestHandler(
            router: $router,
            resolver: new ControllerResolver($scope),
            middlewareResolver: new MiddlewareResolver($scope),
            scope: $scope,
        );

        $handler->handle($originalRequest);

        $constructorRequest = DispatchRequestIdentityController::$constructorRequests[0] ?? null;
        $actionRequest = DispatchRequestIdentityController::$actionRequests[0] ?? null;
        $requestDataRequest = DispatchRequestIdentityController::$requestDataRequests[0] ?? null;
        self::assertInstanceOf(ServerRequestInterface::class, $constructorRequest);
        self::assertSame($constructorRequest, $actionRequest);
        self::assertSame($constructorRequest, $requestDataRequest);
        self::assertSame('route-request', $constructorRequest->getAttribute('route.request_id'));
        self::assertInstanceOf(RouteMatch::class, $constructorRequest->getAttribute(RouteRequestAttributes::MATCH));

        $scope->close();
    }

    public function testGlobalMiddlewareRequestChangesReachTheMatchedControllerScope(): void
    {
        $container = $this->buildContainer();
        $scope = $container->beginScope(ScopeKind::Request);
        $originalRequest = (new Psr17Factory())->createServerRequest('GET', '/request-global');
        $scope->bindScopedInstance(ServerRequestInterface::class, $originalRequest);
        $router = new Router();
        $router->get(
            '/request-global',
            \Lemonade\Framework\Routing\ControllerAction::for(DispatchRequestIdentityController::class, 'show'),
        );
        $dispatch = new DispatchRequestHandler(
            router: $router,
            resolver: new ControllerResolver($scope),
            middlewareResolver: new MiddlewareResolver($scope),
            scope: $scope,
        );

        MiddlewarePipeline::create([new GlobalRequestMutationMiddleware()], $dispatch)->handle($originalRequest);

        $constructorRequest = DispatchRequestIdentityController::$constructorRequests[0] ?? null;
        $actionRequest = DispatchRequestIdentityController::$actionRequests[0] ?? null;
        self::assertInstanceOf(ServerRequestInterface::class, $constructorRequest);
        self::assertSame($constructorRequest, $actionRequest);
        self::assertTrue($constructorRequest->getAttribute('global.changed'));
        self::assertInstanceOf(RouteMatch::class, $constructorRequest->getAttribute(RouteRequestAttributes::MATCH));

        $scope->close();
    }

    public function testRequestDataCreatedBeforeRouteMutationRemainsAnExplicitSnapshot(): void
    {
        $container = $this->buildContainer();
        $scope = $container->beginScope(ScopeKind::Request);
        $originalRequest = (new Psr17Factory())->createServerRequest('GET', '/request-data-snapshot');
        $scope->bindScopedInstance(ServerRequestInterface::class, $originalRequest);
        $router = new Router();
        $router->get(
            '/request-data-snapshot',
            \Lemonade\Framework\Routing\ControllerAction::for(DispatchRequestDataController::class, 'show'),
        )->middleware(RequestDataResolvingMiddleware::class);
        $handler = new DispatchRequestHandler(
            router: $router,
            resolver: new ControllerResolver($scope),
            middlewareResolver: new MiddlewareResolver($scope),
            scope: $scope,
        );

        $handler->handle($originalRequest);

        $requestData = DispatchRequestDataController::$requestData;
        $actionRequest = DispatchRequestDataController::$actionRequest;
        self::assertInstanceOf(RequestData::class, $requestData);
        self::assertSame(RequestDataResolvingMiddleware::$resolvedData, $requestData);
        self::assertInstanceOf(ServerRequestInterface::class, $actionRequest);
        self::assertNotSame($requestData->request(), $actionRequest);
        self::assertNull($requestData->request()->getAttribute('route.request_data'));
        self::assertTrue($actionRequest->getAttribute('route.request_data'));
        self::assertInstanceOf(RouteMatch::class, $requestData->request()->getAttribute(RouteRequestAttributes::MATCH));

        $scope->close();
    }

    public function testConsecutiveRequestScopesKeepFinalControllerRequestsIsolated(): void
    {
        $container = $this->buildContainer();
        $router = new Router();
        $router->get(
            '/request-isolation',
            \Lemonade\Framework\Routing\ControllerAction::for(DispatchRequestIdentityController::class, 'show'),
        )->middleware(RouteRequestMutationMiddleware::class);

        foreach (['first', 'second'] as $requestId) {
            $scope = $container->beginScope(ScopeKind::Request);
            $request = (new Psr17Factory())
                ->createServerRequest('GET', '/request-isolation')
                ->withHeader('X-Request-Id', $requestId);
            $scope->bindScopedInstance(ServerRequestInterface::class, $request);
            $handler = new DispatchRequestHandler(
                router: $router,
                resolver: new ControllerResolver($scope),
                middlewareResolver: new MiddlewareResolver($scope),
                scope: $scope,
            );

            $handler->handle($request);
            $scope->close();
        }

        self::assertCount(2, DispatchRequestIdentityController::$constructorRequests);
        self::assertNotSame(
            DispatchRequestIdentityController::$constructorRequests[0],
            DispatchRequestIdentityController::$constructorRequests[1],
        );
        self::assertSame(
            ['first', 'second'],
            array_map(
                static fn(ServerRequestInterface $request): mixed => $request->getAttribute('route.request_id'),
                DispatchRequestIdentityController::$constructorRequests,
            ),
        );
    }

    public function testDispatchPathOverridesOnlyRouteMatchingAndPreservesTheOriginalRequestUri(): void
    {
        $router = new Router();
        $router->get('/contact/{id}', \Lemonade\Framework\Routing\ControllerAction::for(DispatchContextController::class, 'show'));
        $request = (new Psr17Factory())
            ->createServerRequest('GET', '/en/contact/42?source=menu')
            ->withAttribute(RouteRequestAttributes::DISPATCH_PATH, '/contact/42');

        $response = $this->buildHandler($router, $this->buildContainer())->handle($request);

        self::assertSame('en/contact/42?source=menu', ltrim((string) DispatchContextController::$request?->getUri(), '/'));
        self::assertSame('source=menu', DispatchContextController::$request?->getUri()->getQuery());
        self::assertSame('42', (string) $response->getBody());
    }

    public function testExplicitRouteDispatchesPublicAction(): void
    {
        $router = new Router();
        $router->get('/visibility/show', \Lemonade\Framework\Routing\ControllerAction::for(DispatchVisibilityController::class, 'show'));

        $response = $this->buildHandler($router, $this->buildContainer())
            ->handle((new Psr17Factory())->createServerRequest('GET', '/visibility/show'));

        self::assertSame('public', (string) $response->getBody());
    }

    #[DataProvider('nonPublicExplicitActionProvider')]
    public function testExplicitRouteRejectsNonPublicActionBeforeInvocationWithDispatch(string $action): void
    {
        DispatchVisibilityController::$invoked = false;
        $router = new Router();
        $router->get('/visibility/' . $action, \Lemonade\Framework\Routing\ControllerAction::for(DispatchVisibilityController::class, $action));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('must be public');

        try {
            $this->buildHandler($router, $this->buildContainer())
                ->handle((new Psr17Factory())->createServerRequest('GET', '/visibility/' . $action));
        } finally {
            self::assertFalse(DispatchVisibilityController::$invoked);
        }
    }

    /** @return iterable<string, array{string}> */
    public static function nonPublicExplicitActionProvider(): iterable
    {
        yield 'protected action' => ['hidden'];
        yield 'private action' => ['secret'];
    }

    public function testUnregisteredConventionPathDoesNotDispatch(): void
    {
        $router = new Router();

        $this->expectException(\Lemonade\Framework\Routing\Exception\RouteNotFoundException::class);
        $this->buildHandler($router, $this->buildContainer())
            ->handle((new Psr17Factory())->createServerRequest('GET', '/dispatch-visibility/show'));
    }

    #[DataProvider('nonPublicConventionActionProvider')]
    public function testExplicitRouteRejectsNonPublicActionBeforeInvocation(string $action): void
    {
        DispatchVisibilityController::$invoked = false;
        $router = new Router();
        $router->get('/dispatch-visibility/' . $action, \Lemonade\Framework\Routing\ControllerAction::for(DispatchVisibilityController::class, $action));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('must be public');

        try {
            $this->buildHandler($router, $this->buildContainer())
                ->handle((new Psr17Factory())->createServerRequest('GET', '/dispatch-visibility/' . $action));
        } finally {
            self::assertFalse(DispatchVisibilityController::$invoked);
        }
    }

    /** @return iterable<string, array{string}> */
    public static function nonPublicConventionActionProvider(): iterable
    {
        yield 'protected action' => ['hidden'];
        yield 'private action' => ['secret'];
    }

    private function buildContainer(): Container
    {
        $container = new Container();
        $factory = new Psr17Factory();

        $container->singleton(\Psr\Http\Message\ResponseFactoryInterface::class, $factory);
        $container->singleton(\Psr\Http\Message\StreamFactoryInterface::class, $factory);
        $container->singleton(DispatchMiddlewareOne::class, DispatchMiddlewareOne::class);
        $container->singleton(DispatchMiddlewareTwo::class, DispatchMiddlewareTwo::class);
        $container->singleton(DispatchTestController::class, DispatchTestController::class);
        $container->singleton(DispatchContextController::class, DispatchContextController::class);
        $container->scoped(
            RequestData::class,
            static fn(ContainerInterface $container): RequestData => new RequestData(
                $container->get(ServerRequestInterface::class),
            ),
        );

        return $container;
    }

    private function buildHandler(Router $router, Container $container): DispatchRequestHandler
    {
        return new DispatchRequestHandler(
            router: $router,
            resolver: new ControllerResolver($container),
            middlewareResolver: new MiddlewareResolver($container),
        );
    }
}

final class DispatchMiddlewareOne implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        DispatchFlowRecorder::$events[] = 'm1-before';
        $response = $handler->handle($request);
        DispatchFlowRecorder::$events[] = 'm1-after';

        $factory = new Psr17Factory();
        $body = $factory->createStream(implode(',', DispatchFlowRecorder::$events));

        return $response->withBody($body);
    }
}

final class DispatchMiddlewareTwo implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        DispatchFlowRecorder::$events[] = 'm2-before';
        $response = $handler->handle($request);
        DispatchFlowRecorder::$events[] = 'm2-after';

        return $response;
    }
}

final class DispatchTestController
{
    public function index(): ResponseInterface
    {
        DispatchFlowRecorder::$events[] = 'controller';
        $factory = new Psr17Factory();

        return $factory->createResponse(200)->withBody($factory->createStream('controller'));
    }
}

final class DispatchContextController
{
    public static ?RouteMatch $match = null;
    public static ?ServerRequestInterface $request = null;

    public function show(ServerRequestInterface $request, int $id): ResponseInterface
    {
        self::$request = $request;
        $match = $request->getAttribute(RouteRequestAttributes::MATCH);
        self::$match = $match instanceof RouteMatch ? $match : null;

        return (new Psr17Factory())
            ->createResponse()
            ->withBody((new Psr17Factory())->createStream((string) $id));
    }
}

final class DispatchRouteContextMiddleware implements MiddlewareInterface
{
    public static ?RouteMatch $match = null;

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $match = $request->getAttribute(RouteRequestAttributes::MATCH);
        self::$match = $match instanceof RouteMatch ? $match : null;

        return $handler->handle($request);
    }
}

final class GlobalRouteContextMiddleware implements MiddlewareInterface
{
    public static ?RouteMatch $match = null;

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $match = $request->getAttribute(RouteRequestAttributes::MATCH);
        self::$match = $match instanceof RouteMatch ? $match : null;

        return $handler->handle($request);
    }
}

final class RouteRequestMutationMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        return $handler->handle($request->withAttribute(
            'route.request_id',
            $request->getHeaderLine('X-Request-Id'),
        ));
    }
}

final class GlobalRequestMutationMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        return $handler->handle($request->withAttribute('global.changed', true));
    }
}

final class RequestDataResolvingMiddleware implements MiddlewareInterface
{
    public static ?RequestData $resolvedData = null;

    public function __construct(private readonly RequestData $requestData)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        self::$resolvedData = $this->requestData;

        return $handler->handle($request->withAttribute('route.request_data', true));
    }
}

final class DispatchRequestIdentityController
{
    /** @var list<ServerRequestInterface> */
    public static array $constructorRequests = [];

    /** @var list<ServerRequestInterface> */
    public static array $actionRequests = [];

    /** @var list<ServerRequestInterface> */
    public static array $requestDataRequests = [];

    public function __construct(
        ServerRequestInterface $request,
        RequestData $requestData,
    ) {
        self::$constructorRequests[] = $request;
        self::$requestDataRequests[] = $requestData->request();
    }

    public function show(ServerRequestInterface $request): ResponseInterface
    {
        self::$actionRequests[] = $request;

        return (new Psr17Factory())->createResponse();
    }
}

final class DispatchRequestDataController
{
    public static ?RequestData $requestData = null;
    public static ?ServerRequestInterface $actionRequest = null;

    public function __construct(RequestData $requestData)
    {
        self::$requestData = $requestData;
    }

    public function show(ServerRequestInterface $request): ResponseInterface
    {
        self::$actionRequest = $request;

        return (new Psr17Factory())->createResponse();
    }
}

final class DispatchVisibilityController
{
    public static bool $invoked = false;

    public function show(): ResponseInterface
    {
        self::$invoked = true;

        $factory = new Psr17Factory();

        return $factory->createResponse(200)->withBody($factory->createStream('public'));
    }

    protected function hidden(): ResponseInterface
    {
        self::$invoked = true;

        return (new Psr17Factory())->createResponse(200);
    }

    // @phpstan-ignore-next-line
    private function secret(): ResponseInterface
    {
        self::$invoked = true;

        return (new Psr17Factory())->createResponse(200);
    }
}

final class DispatchFlowRecorder
{
    /** @var list<string> */
    public static array $events = [];
}

<?php

declare(strict_types=1);

namespace Lemonade\Framework\Tests\Unit\Core;

use Lemonade\Framework\Api\Config\ApiConfigDefinition;
use Lemonade\Framework\Container\Container;
use Lemonade\Framework\Container\ContainerBuilderInterface;
use Lemonade\Framework\Container\Exception\ScopedContainerClosedException;
use Lemonade\Framework\Container\ScopedContainerInterface;
use Lemonade\Framework\Core\BootableServiceProviderInterface;
use Lemonade\Framework\Core\Config\ConfigLoader;
use Lemonade\Framework\Core\Config\Definition\ConfigDefinitionRegistry;
use Lemonade\Framework\Core\Context\ApplicationContext;
use Lemonade\Framework\Core\Context\DebugMode;
use Lemonade\Framework\Core\Context\Environment;
use Lemonade\Framework\Core\Context\Path;
use Lemonade\Framework\Core\Framework;
use Lemonade\Framework\Core\Kernel;
use Lemonade\Framework\Core\KernelFactory;
use Lemonade\Framework\Http\Middleware\ErrorHandlingMiddleware;
use Lemonade\Framework\Http\Middleware\MiddlewareResolver;
use Lemonade\Framework\Http\Middleware\MiddlewareStack;
use Lemonade\Framework\Http\Psr\ResponseEmitter;
use Lemonade\Framework\Http\Psr\ServerRequestFactory;
use Lemonade\Framework\Routing\Exception\RouteNotFoundException;
use Lemonade\Framework\Routing\Router;
use Lemonade\Framework\Routing\RouteRegistrarRegistry;
use Lemonade\Framework\Routing\RouteRequestAttributes;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use ReflectionProperty;

final class KernelTest extends TestCase
{
    private string $root = '';

    protected function setUp(): void
    {
        $this->root = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'lemonade-kernel-' . uniqid('', true);
        mkdir($this->root . DIRECTORY_SEPARATOR . 'public', 0775, true);
        KernelRequestContextCaptureMiddleware::reset();
        KernelBootstrapFailureProbe::reset();
        KernelHealthLifecycleProvider::reset();
        KernelFailingRegistrationProvider::reset();
        KernelFailingBootProvider::reset();
        $this->writeDefaultConfigFiles();
    }

    protected function tearDown(): void
    {
        $this->deleteRecursive($this->root);
    }

    public function testRunReturns404ForRouteNotFound(): void
    {
        $this->writeThrowingConfig(RouteNotFoundException::class, 'Not found in bootstrap');
        $kernel = $this->kernel(false);
        $response = $kernel->run(new ServerRequest('GET', '/anything'));

        self::assertSame(404, $response->getStatusCode());
    }

    public function testRun404InDebugContainsExceptionMessage(): void
    {
        $this->writeThrowingConfig(RouteNotFoundException::class, 'Not found in bootstrap');
        $kernel = $this->kernel(true, Environment::Development);
        $response = $kernel->run(new ServerRequest('GET', '/anything'));
        $body = (string) $response->getBody();

        self::assertSame(404, $response->getStatusCode());
        self::assertStringContainsString('404 Not Found', $body);
        self::assertStringContainsString('Not found in bootstrap', $body);
    }

    public function testRun404OutsideDebugContainsOnlyGenericText(): void
    {
        $this->writeThrowingConfig(RouteNotFoundException::class, 'Not found in bootstrap');
        $kernel = $this->kernel(false);
        $response = $kernel->run(new ServerRequest('GET', '/anything'));
        $body = (string) $response->getBody();

        self::assertSame(404, $response->getStatusCode());
        self::assertSame('404 Not Found', $body);
    }

    public function testRunReturns500ForGeneralThrowable(): void
    {
        $this->writeThrowingConfig(\RuntimeException::class, 'Boom from bootstrap');
        $kernel = $this->kernel(false);
        $response = $kernel->run(new ServerRequest('GET', '/anything'));

        self::assertSame(500, $response->getStatusCode());
    }

    public function testRunWithoutConfigManifestUsesFrameworkDefaults(): void
    {
        @unlink($this->root . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'Config.yaml');
        $kernel = $this->kernel(false);
        $factory = $kernel->container()->get(Psr17Factory::class);

        $response = $kernel->run(new ServerRequest('GET', '/anything'));

        self::assertSame(404, $response->getStatusCode());
        self::assertSame($factory, $kernel->container()->get(Psr17Factory::class));
    }

    public function testRun500InDebugContainsClassAndMessage(): void
    {
        $this->writeThrowingConfig(\RuntimeException::class, 'Boom from bootstrap');
        $kernel = $this->kernel(true, Environment::Development);
        $response = $kernel->run(new ServerRequest('GET', '/anything'));
        $body = (string) $response->getBody();

        self::assertSame(500, $response->getStatusCode());
        self::assertStringContainsString(\RuntimeException::class, $body);
        self::assertStringContainsString('Boom from bootstrap', $body);
    }

    public function testRun500OutsideDebugContainsOnlyGenericText(): void
    {
        $this->writeThrowingConfig(\RuntimeException::class, 'Boom from bootstrap');
        $kernel = $this->kernel(false);
        $response = $kernel->run(new ServerRequest('GET', '/anything'));

        self::assertSame(500, $response->getStatusCode());
        self::assertSame('500 Internal Server Error', (string) $response->getBody());
    }

    public function testProductionRun500DoesNotExposeDetailsWhenDebugIsEnabled(): void
    {
        $this->writeThrowingConfig(\RuntimeException::class, 'Production detail must stay private');
        $kernel = $this->kernel(true, Environment::Production);

        $response = $kernel->run(new ServerRequest('GET', '/anything'));
        $body = (string) $response->getBody();

        self::assertSame(500, $response->getStatusCode());
        self::assertSame('500 Internal Server Error', $body);
        self::assertStringNotContainsString('Production detail must stay private', $body);
        self::assertStringNotContainsString(__FILE__, $body);
    }

    public function testRunExceptionIsLoggedWithoutItsPotentiallySensitiveMessage(): void
    {
        $routingPath = $this->root
            . DIRECTORY_SEPARATOR . 'app'
            . DIRECTORY_SEPARATOR . 'Config'
            . DIRECTORY_SEPARATOR . 'Routing.php';
        @unlink($routingPath);

        $kernel = $this->kernel(false);
        $kernel->run(new ServerRequest('GET', '/anything'));

        $logPath = $this->root
            . DIRECTORY_SEPARATOR . 'storage'
            . DIRECTORY_SEPARATOR . 'writable'
            . DIRECTORY_SEPARATOR . 'logs'
            . DIRECTORY_SEPARATOR . 'error-' . date('Y-m-d') . '.log';

        self::assertFileExists($logPath);
        $contents = file_get_contents($logPath);
        self::assertIsString($contents);
        self::assertStringContainsString('Unhandled HTTP request exception.', $contents);
        self::assertStringContainsString(\RuntimeException::class, $contents);
        self::assertStringNotContainsString('Routing file not found', $contents);
    }

    public function testHandlePassesResponseToEmitter(): void
    {
        $this->writeThrowingConfig(RouteNotFoundException::class, 'Not found in bootstrap');
        $kernel = $this->kernel(false);

        ob_start();
        $kernel->handle(new ServerRequest('GET', '/anything'));
        $output = ob_get_clean();

        self::assertIsString($output);
        self::assertStringContainsString('404 Not Found', $output);
    }

    public function testBootstrapIsIdempotent(): void
    {
        $kernel = $this->kernel(false);

        $kernel->bootstrap();
        $kernel->bootstrap();

        $response = $kernel->run(new ServerRequest('GET', '/missing'));
        self::assertSame(404, $response->getStatusCode());
    }

    public function testRouteBootstrapFailureIsFinalAndKeepsTheOriginalHttpError(): void
    {
        $this->writeConfigFile(
            'Routing.php',
            "<?php\n\ndeclare(strict_types=1);\n\nuse Lemonade\\Framework\\Routing\\Router;\nuse Lemonade\\Framework\\Tests\\Unit\\Core\\KernelBootstrapFailureProbe;\n\nreturn static function (Router \$router): void {\n    unset(\$router);\n    KernelBootstrapFailureProbe::fail();\n};\n",
        );
        $kernel = $this->kernel(true, Environment::Development);

        $first = $kernel->run(new ServerRequest('GET', '/api/framework/health'));
        $second = $kernel->run(new ServerRequest('GET', '/api/framework/health'));

        self::assertSame(500, $first->getStatusCode());
        self::assertSame(500, $second->getStatusCode());
        self::assertStringContainsString('route registration failed', (string) $first->getBody());
        self::assertStringContainsString('route registration failed', (string) $second->getBody());
        self::assertStringNotContainsString('ContainerFrozenException', (string) $second->getBody());
        self::assertSame(1, KernelBootstrapFailureProbe::$attempts);
    }

    public function testBootstrapRegistersHttpMiddlewareServices(): void
    {
        $kernel = $this->kernel(false);
        $kernel->bootstrap();

        $container = $kernel->container();

        self::assertTrue($container->has(MiddlewareStack::class));
        self::assertTrue($container->has(MiddlewareResolver::class));
    }

    public function testRunDoesNotBindRequestIntoRootContainerBeforeApplicationProvidersRegister(): void
    {
        $this->writeConfigFile(
            'Config.yaml',
            "shared:\n  - App\n  - Api\n  - Providers\nhttp: []\ncli:\n  - Commands\n",
        );
        $this->writeConfigFile(
            'Providers.yaml',
            "module: providers\nconfig:\n  providers:\n    - Lemonade\\Framework\\Tests\\Unit\\Core\\KernelRequestProbeProvider\n",
        );
        KernelRequestProbeProvider::$request = null;
        $request = new ServerRequest('GET', '/provider-request');
        $kernel = $this->kernel(false);

        $kernel->run($request);

        self::assertNull(KernelRequestProbeProvider::$request);
        self::assertFalse($kernel->container()->has(ServerRequestInterface::class));
    }

    public function testExplicitBootstrapRemainsRequestlessForApplicationProviders(): void
    {
        $this->writeConfigFile(
            'Config.yaml',
            "shared:\n  - App\n  - Api\n  - Providers\nhttp: []\ncli:\n  - Commands\n",
        );
        $this->writeConfigFile(
            'Providers.yaml',
            "module: providers\nconfig:\n  providers:\n    - Lemonade\\Framework\\Tests\\Unit\\Core\\KernelRequestProbeProvider\n",
        );
        KernelRequestProbeProvider::$request = null;
        $kernel = $this->kernel(false);

        $kernel->bootstrap();

        self::assertNull(KernelRequestProbeProvider::$request);
        self::assertFalse($kernel->container()->has(ServerRequestInterface::class));
    }

    public function testBootstrapRunsBootableProviderAfterAllConfiguredProvidersRegister(): void
    {
        $this->writeConfigFile(
            'Config.yaml',
            "shared:\n  - App\n  - Api\n  - Providers\nhttp: []\ncli:\n  - Commands\n",
        );
        $this->writeConfigFile(
            'Providers.yaml',
            "module: providers\nconfig:\n  providers:\n    - Lemonade\\Framework\\Tests\\Unit\\Core\\KernelBootDependencyProvider\n    - Lemonade\\Framework\\Tests\\Unit\\Core\\KernelBootObserverProvider\n",
        );
        KernelBootObserverProvider::$resolved = false;

        $kernel = $this->kernel(false);
        $kernel->bootstrap();

        self::assertTrue(KernelBootObserverProvider::$resolved);
    }

    public function testBootstrapExecutesProviderRouteRegistrarsAfterApplicationRoutesAndFreezesRouting(): void
    {
        $this->writeConfigFile(
            'Config.yaml',
            "shared:\n  - App\n  - Api\n  - Providers\nhttp: []\ncli:\n  - Commands\n",
        );
        $this->writeConfigFile(
            'Providers.yaml',
            "module: providers\nconfig:\n  providers:\n    - Lemonade\\Framework\\Tests\\Unit\\Core\\KernelRouteRegistrarProvider\n",
        );
        $this->writeConfigFile(
            'Routing.php',
            "<?php\n\ndeclare(strict_types=1);\n\nuse Lemonade\\Framework\\Routing\\Router;\n\nreturn static function (Router \$router): void {\n    \$router->get('/application-phase', \Lemonade\Framework\Routing\ControllerAction::for(\App\Controllers\KernelRouteRegistrarSupportController::class, 'application'));\n};\n",
        );

        $kernel = $this->kernel(false);
        $kernel->bootstrap();

        $container = $kernel->container();
        $router = $container->get(Router::class);
        $registry = $container->get(RouteRegistrarRegistry::class);

        self::assertTrue($router->isFrozen());
        self::assertTrue($registry->isFrozen());
        self::assertSame(
            'App\\Controllers\\KernelRouteRegistrarSupportController',
            $router->match(new ServerRequest('GET', '/application-phase'))->controller(),
        );
        self::assertSame(
            'App\\Controllers\\KernelRouteRegistrarSupportController',
            $router->match(new ServerRequest('GET', '/provider-phase'))->controller(),
        );
    }

    public function testBootstrapRejectsMissingExplicitlyDeclaredConfigFile(): void
    {
        $configDir = $this->root . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Config';
        @unlink($configDir . DIRECTORY_SEPARATOR . 'Api.yaml');

        $kernel = $this->kernel(false);
        $response = $kernel->run(new ServerRequest('GET', '/missing'));

        self::assertSame(500, $response->getStatusCode());
    }

    public function testKernelConventionalConfigDoesNotIncludeCommandsYaml(): void
    {
        $this->writeConfigFile(
            'Commands.yaml',
            "module: commands\nconfig:\n  commands:\n    - invalid\n",
        );

        $kernel = $this->kernel(false);
        $response = $kernel->run(new ServerRequest('GET', '/missing'));

        self::assertSame(404, $response->getStatusCode());
    }

    public function testRunHeadMissingRouteReturnsSameStatusAsGet(): void
    {
        $kernel = $this->kernel(false);

        $getResponse = $kernel->run(new ServerRequest('GET', '/missing'));
        $headResponse = $kernel->run(new ServerRequest('HEAD', '/missing'));

        self::assertSame($getResponse->getStatusCode(), $headResponse->getStatusCode());
        self::assertSame(404, $headResponse->getStatusCode());
    }

    public function testProductionWarmCacheMissingRouteStillReturns404(): void
    {
        $this->warmHttpConfigCache();
        $kernel = $this->kernel(false, Environment::Production);

        $response = $kernel->run(new ServerRequest('GET', '/missing'));

        self::assertSame(404, $response->getStatusCode());
    }

    public function testProductionWarmCacheNonHealthFailureStillReturns500(): void
    {
        $this->writeThrowingConfig(\RuntimeException::class, 'Boom from bootstrap');
        $this->warmHttpConfigCache();
        $kernel = $this->kernel(false, Environment::Production);

        $response = $kernel->run(new ServerRequest('GET', '/anything'));

        self::assertSame(500, $response->getStatusCode());
    }

    public function testHandleCreatesRequestFromGlobalsWhenNullProvided(): void
    {
        $this->writeRoutingHeadFallbackTarget();
        $kernel = $this->kernel(true, Environment::Development);
        $factory = $kernel->container()->get(Psr17Factory::class);

        $originalServer = $_SERVER;
        $_SERVER['REQUEST_METHOD'] = 'HEAD';
        $_SERVER['REQUEST_URI'] = '/head-fallback';

        try {
            ob_start();
            $kernel->handle(null);
            $output = ob_get_clean();
        } finally {
            $_SERVER = $originalServer;
        }

        self::assertSame('', is_string($output) ? $output : '');
        self::assertSame(207, http_response_code());

        $serverRequestFactory = $kernel->container()->get(ServerRequestFactory::class);
        $property = new ReflectionProperty(ServerRequestFactory::class, 'psr17Factory');

        self::assertSame($factory, $property->getValue($serverRequestFactory));
    }

    public function testHandleOptionsOnPathWithGetRouteReturns204WithoutBody(): void
    {
        $this->writeRoutingOptionsAutoTarget();
        $kernel = $this->kernel(false);

        ob_start();
        $kernel->handle(new ServerRequest('OPTIONS', '/options-auto'));
        $output = ob_get_clean();

        self::assertSame('', is_string($output) ? $output : '');
        self::assertSame(204, http_response_code());

        $headers = function_exists('headers_list') ? headers_list() : [];
        if ($headers !== []) {
            self::assertContains('Allow: GET, HEAD, OPTIONS', $headers);
        } else {
            self::addToAssertionCount(1);
        }
    }

    public function testHandleOptionsOnMissingPathFallsBackTo404(): void
    {
        $kernel = $this->kernel(false);

        ob_start();
        $kernel->handle(new ServerRequest('OPTIONS', '/missing'));
        $output = ob_get_clean();

        self::assertIsString($output);
        self::assertNotSame('', $output);
        self::assertSame(404, http_response_code());
    }

    public function testHandleOptionsUsesExplicitOptionsRouteWhenRegistered(): void
    {
        $this->writeRoutingExplicitOptionsTarget();
        $kernel = $this->kernel(false);

        ob_start();
        $kernel->handle(new ServerRequest('OPTIONS', '/options-explicit'));
        $output = ob_get_clean();

        self::assertSame('explicit-options', is_string($output) ? $output : '');
        self::assertSame(209, http_response_code());
    }

    public function testKernelFactoryRunsDefaultHealthThroughStandardLifecycle(): void
    {
        $context = new ApplicationContext(
            Environment::Testing,
            new Path($this->root),
            DebugMode::disabled(),
        );

        $kernel = (new KernelFactory())->create($context);
        $response = $kernel->run(new ServerRequest('GET', '/api/framework/health'));

        self::assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        self::assertTrue($kernel->container()->has(MiddlewareStack::class));

        $definitions = $kernel->container()->get(ConfigDefinitionRegistry::class);
        self::assertCount(2, $definitions->entriesFor(ApiConfigDefinition::moduleKey()));

        $kernel->bootstrap();

        self::assertCount(2, $definitions->entriesFor(ApiConfigDefinition::moduleKey()));
    }

    public function testStandardHealthLifecycleClosesTheRequestScope(): void
    {
        $context = new ApplicationContext(
            Environment::Testing,
            new Path($this->root),
            DebugMode::disabled(),
        );
        $container = new KernelScopeTrackingContainer(new Container());
        $framework = new Framework($container, $context);
        $kernel = new Kernel(
            $context,
            $container,
            $framework,
            new ResponseEmitter(),
            $container->get(\Lemonade\Framework\Observability\Http\Internal\HttpInstrumentation::class),
        );

        $response = $kernel->run(new ServerRequest('GET', '/api/framework/health'));

        self::assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        $scope = $container->lastScope;
        self::assertInstanceOf(ScopedContainerInterface::class, $scope);

        $this->expectException(ScopedContainerClosedException::class);
        $scope->get('anything');
    }

    public function testHealthRequestBootsApplicationProviderAndRunsGlobalMiddleware(): void
    {
        $this->writeConfigFile(
            'Config.yaml',
            "shared:\n  - App\n  - Api\n  - Providers\nhttp: []\ncli:\n  - Commands\n",
        );
        $this->writeConfigFile(
            'Providers.yaml',
            "module: providers\nconfig:\n  providers:\n    - Lemonade\\Framework\\Tests\\Unit\\Core\\KernelHealthLifecycleProvider\n",
        );
        $kernel = $this->kernel(false);

        $firstResponse = $kernel->run(new ServerRequest('GET', '/api/framework/health'));
        $secondResponse = $kernel->run(new ServerRequest('GET', '/api/framework/health'));
        $match = $kernel->container()->get(Router::class)->match(
            new ServerRequest('GET', '/api/framework/health'),
        );

        self::assertSame(200, $firstResponse->getStatusCode());
        self::assertSame(200, $secondResponse->getStatusCode());
        self::assertSame('executed', $firstResponse->getHeaderLine('X-Health-Lifecycle'));
        self::assertSame('executed', $secondResponse->getHeaderLine('X-Health-Lifecycle'));
        self::assertSame(1, KernelHealthLifecycleProvider::$registrations);
        self::assertSame(1, KernelHealthLifecycleProvider::$boots);
        self::assertSame(2, KernelHealthLifecycleMiddleware::$calls);
        self::assertInstanceOf(
            \Lemonade\Framework\Routing\RouteMatch::class,
            KernelHealthLifecycleMiddleware::$match,
        );
        self::assertSame('framework.health', KernelHealthLifecycleMiddleware::$match->name());
        self::assertInstanceOf(\Lemonade\Framework\Routing\RouteMatch::class, $match);
        self::assertSame(
            \Lemonade\Framework\Api\Framework\Health\HealthController::class,
            $match->controller(),
        );
        self::assertSame('framework.health', $match->name());
    }

    public function testHealthRequestPreservesFinalProviderRegistrationFailure(): void
    {
        $this->writeConfigFile(
            'Config.yaml',
            "shared:\n  - App\n  - Api\n  - Providers\nhttp: []\ncli:\n  - Commands\n",
        );
        $this->writeConfigFile(
            'Providers.yaml',
            "module: providers\nconfig:\n  providers:\n    - Lemonade\\Framework\\Tests\\Unit\\Core\\KernelFailingRegistrationProvider\n",
        );
        $kernel = $this->kernel(true, Environment::Development);

        $first = $kernel->run(new ServerRequest('GET', '/api/framework/health'));
        $second = $kernel->run(new ServerRequest('GET', '/api/framework/health'));

        self::assertSame(500, $first->getStatusCode());
        self::assertSame(500, $second->getStatusCode());
        self::assertStringContainsString('health provider registration failed', (string) $first->getBody());
        self::assertStringContainsString('health provider registration failed', (string) $second->getBody());
        self::assertSame(1, KernelFailingRegistrationProvider::$attempts);
    }

    public function testHealthRequestPreservesFinalProviderBootFailure(): void
    {
        $this->writeConfigFile(
            'Config.yaml',
            "shared:\n  - App\n  - Api\n  - Providers\nhttp: []\ncli:\n  - Commands\n",
        );
        $this->writeConfigFile(
            'Providers.yaml',
            "module: providers\nconfig:\n  providers:\n    - Lemonade\\Framework\\Tests\\Unit\\Core\\KernelFailingBootProvider\n",
        );
        $kernel = $this->kernel(true, Environment::Development);

        $first = $kernel->run(new ServerRequest('GET', '/api/framework/health'));
        $second = $kernel->run(new ServerRequest('GET', '/api/framework/health'));

        self::assertSame(500, $first->getStatusCode());
        self::assertSame(500, $second->getStatusCode());
        self::assertStringContainsString('health provider boot failed', (string) $first->getBody());
        self::assertStringContainsString('health provider boot failed', (string) $second->getBody());
        self::assertSame(1, KernelFailingBootProvider::$attempts);
    }

    public function testEachRequestUsesAnIsolatedScopeWithoutLeakingRequestIntoRoot(): void
    {
        $this->writeRequestScopeRouting();
        \App\Controllers\RequestScopeKernelController::reset();
        $kernel = $this->kernel(false);
        $root = $kernel->container();
        self::assertInstanceOf(ContainerBuilderInterface::class, $root);
        $root->scoped(RequestScopeKernelService::class, RequestScopeKernelService::class);
        $root->singleton(RequestScopeKernelSingleton::class, RequestScopeKernelSingleton::class);
        $firstRequest = new ServerRequest('GET', '/request-scope?request=first');
        $secondRequest = new ServerRequest('GET', '/request-scope?request=second');

        $firstResponse = $kernel->run($firstRequest);
        $secondResponse = $kernel->run($secondRequest);

        self::assertSame(200, $firstResponse->getStatusCode());
        self::assertSame(200, $secondResponse->getStatusCode());
        self::assertCount(2, \App\Controllers\RequestScopeKernelController::$requests);
        self::assertNotSame($firstRequest, \App\Controllers\RequestScopeKernelController::$requests[0]);
        self::assertNotSame($secondRequest, \App\Controllers\RequestScopeKernelController::$requests[1]);
        self::assertSame('first', \App\Controllers\RequestScopeKernelController::$requests[0]->getQueryParams()['request']);
        self::assertSame('second', \App\Controllers\RequestScopeKernelController::$requests[1]->getQueryParams()['request']);
        self::assertInstanceOf(
            \Lemonade\Framework\Routing\RouteMatch::class,
            \App\Controllers\RequestScopeKernelController::$requests[0]->getAttribute(RouteRequestAttributes::MATCH),
        );
        self::assertInstanceOf(
            \Lemonade\Framework\Routing\RouteMatch::class,
            \App\Controllers\RequestScopeKernelController::$requests[1]->getAttribute(RouteRequestAttributes::MATCH),
        );
        self::assertCount(2, \App\Controllers\RequestScopeKernelController::$containers);
        self::assertInstanceOf(ScopedContainerInterface::class, \App\Controllers\RequestScopeKernelController::$containers[0]);
        self::assertNotSame(\App\Controllers\RequestScopeKernelController::$containers[0], \App\Controllers\RequestScopeKernelController::$containers[1]);
        self::assertNotSame(\App\Controllers\RequestScopeKernelController::$services[0], \App\Controllers\RequestScopeKernelController::$services[1]);
        self::assertSame(\App\Controllers\RequestScopeKernelController::$singletons[0], \App\Controllers\RequestScopeKernelController::$singletons[1]);
        self::assertFalse($root->isBound(ServerRequestInterface::class));

        $this->expectException(ScopedContainerClosedException::class);
        \App\Controllers\RequestScopeKernelController::$containers[0]->get(RequestScopeKernelService::class);
    }

    public function testTrustedRequestContextsAreValidatedAndIsolatedAcrossRequests(): void
    {
        $this->writeHttpServerConfig();
        $kernel = $this->kernel(false);
        $container = $kernel->container();
        self::assertInstanceOf(ContainerBuilderInterface::class, $container);
        $container->scoped(KernelRequestContextCaptureMiddleware::class, KernelRequestContextCaptureMiddleware::class);
        $kernel->framework()->middleware(static function (MiddlewareStack $stack): void {
            $stack->prepend(KernelRequestContextCaptureMiddleware::class);
        });

        $proxyRequest = (new ServerRequest(
            method: 'GET',
            uri: 'http://backend.local/first',
            serverParams: ['REMOTE_ADDR' => '10.0.0.5'],
        ))
            ->withHeader('X-Forwarded-For', '198.51.100.25')
            ->withHeader('X-Forwarded-Proto', 'https')
            ->withHeader('X-Forwarded-Host', 'api.example.com')
            ->withHeader('X-Forwarded-Prefix', '/gateway');
        $directRequest = new ServerRequest(
            method: 'GET',
            uri: 'https://local.example/second',
            serverParams: ['REMOTE_ADDR' => '203.0.113.40'],
        );

        self::assertSame(404, $kernel->run($proxyRequest)->getStatusCode());
        self::assertSame(404, $kernel->run($directRequest)->getStatusCode());

        self::assertCount(2, KernelRequestContextCaptureMiddleware::$contexts);
        [$proxyContext, $directContext] = KernelRequestContextCaptureMiddleware::$contexts;
        self::assertNotSame($proxyContext, $directContext);
        self::assertSame('198.51.100.25', $proxyContext->clientIp());
        self::assertTrue($proxyContext->viaTrustedProxy());
        self::assertSame('https', $proxyContext->scheme());
        self::assertSame('api.example.com', $proxyContext->host());
        self::assertSame('/gateway', $proxyContext->prefix());
        self::assertSame('203.0.113.40', $directContext->clientIp());
        self::assertFalse($directContext->viaTrustedProxy());
        self::assertSame('https', $directContext->scheme());
        self::assertSame('local.example', $directContext->host());
        self::assertSame('', $directContext->prefix());
    }

    public function testExplicitRunRequestDoesNotUseUnrelatedGlobalServerMetadata(): void
    {
        $this->writeHttpServerConfig();
        $kernel = $this->kernel(false);
        $container = $kernel->container();
        self::assertInstanceOf(ContainerBuilderInterface::class, $container);
        $container->scoped(KernelRequestContextCaptureMiddleware::class, KernelRequestContextCaptureMiddleware::class);
        $kernel->framework()->middleware(static function (MiddlewareStack $stack): void {
            $stack->prepend(KernelRequestContextCaptureMiddleware::class);
        });
        $request = new ServerRequest(
            method: 'GET',
            uri: 'https://local.example/explicit',
            serverParams: ['REMOTE_ADDR' => '203.0.113.40'],
        );
        $originalServer = $_SERVER;
        $_SERVER = [
            'REMOTE_ADDR' => '10.0.0.5',
            'HTTP_X_FORWARDED_PROTO' => 'http',
            'HTTP_HOST' => 'evil.example',
        ];

        try {
            self::assertSame(404, $kernel->run($request)->getStatusCode());
        } finally {
            $_SERVER = $originalServer;
        }

        self::assertCount(1, KernelRequestContextCaptureMiddleware::$contexts);
        $context = KernelRequestContextCaptureMiddleware::$contexts[0];
        self::assertSame('203.0.113.40', $context->clientIp());
        self::assertFalse($context->viaTrustedProxy());
        self::assertSame('https', $context->scheme());
        self::assertSame('local.example', $context->host());
    }

    public function testTrustedMalformedProxyMetadataReturnsSafeBadRequestBeforeBootstrap(): void
    {
        $this->writeHttpServerConfig();
        $kernel = $this->kernel(true, Environment::Development);
        $request = (new ServerRequest(
            method: 'GET',
            uri: '/api/framework/health',
            serverParams: ['REMOTE_ADDR' => '10.0.0.5'],
        ))->withHeader('X-Forwarded-For', 'unknown');

        $response = $kernel->run($request);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame('400 Bad Request', (string) $response->getBody());
        self::assertFalse($kernel->container()->has(MiddlewareStack::class));
    }

    public function testUntrustedSpoofedProxyMetadataCannotBreakHealthLifecycle(): void
    {
        $this->writeHttpServerConfig();
        $kernel = $this->kernel(false);
        $request = (new ServerRequest(
            method: 'GET',
            uri: '/api/framework/health',
            serverParams: ['REMOTE_ADDR' => '203.0.113.40'],
        ))
            ->withHeader('X-Forwarded-For', 'unknown')
            ->withHeader('X-Forwarded-Proto', 'javascript');

        self::assertSame(200, $kernel->run($request)->getStatusCode());
        self::assertTrue($kernel->container()->has(MiddlewareStack::class));
    }

    public function testMalformedHostReturnsSafeBadRequestBeforeBootstrap(): void
    {
        $kernel = $this->kernel(true, Environment::Development);
        $request = (new ServerRequest(
            method: 'GET',
            uri: '/api/framework/health',
            serverParams: ['REMOTE_ADDR' => '203.0.113.40'],
        ))->withHeader('Host', 'bad host.example');

        $response = $kernel->run($request);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame('400 Bad Request', (string) $response->getBody());
    }

    public function testInvalidTrustedProxyConfigurationFailsDuringBootstrap(): void
    {
        $this->writeConfigFile(
            'Config.yaml',
            "shared:\n  - App\n  - Api\nhttp:\n  - HttpServer\ncli:\n  - Commands\n",
        );
        $this->writeConfigFile(
            'HttpServer.yaml',
            "module: http_server\nconfig:\n  trusted_proxies:\n    - proxy.example\n",
        );
        $kernel = $this->kernel(false);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('contains an invalid IP address');

        $kernel->bootstrap();
    }

    public function testAbsoluteUrlGenerationRejectsAHostOutsideTheAllowlist(): void
    {
        $this->writeBaseUrlRouting();
        $kernel = $this->kernel(true, Environment::Development);
        $request = new ServerRequest(
            method: 'GET',
            uri: 'http://evil.example/base-url',
            serverParams: ['REMOTE_ADDR' => '203.0.113.40'],
        );

        $response = $kernel->run($request);
        $body = (string) $response->getBody();

        self::assertSame(400, $response->getStatusCode());
        self::assertStringStartsWith('400 Bad Request', $body);
        self::assertStringNotContainsString('allowed_hosts', $body);
    }

    public function testAbsoluteUrlGenerationUsesTheValidatedProxyOriginAndPrefix(): void
    {
        $this->writeBaseUrlRouting();
        $this->writeHttpServerConfig();
        $kernel = $this->kernel(false);
        $request = (new ServerRequest(
            method: 'GET',
            uri: 'http://backend.local/base-url',
            serverParams: ['REMOTE_ADDR' => '10.0.0.5'],
        ))
            ->withHeader('X-Forwarded-For', '198.51.100.25')
            ->withHeader('X-Forwarded-Proto', 'https')
            ->withHeader('X-Forwarded-Host', 'api.example.com')
            ->withHeader('X-Forwarded-Prefix', '/gateway');

        $response = $kernel->run($request);

        self::assertSame(200, $response->getStatusCode());
        self::assertStringStartsWith('https://api.example.com/gateway', (string) $response->getBody());
    }

    public function testInvalidAppBaseUrlFailsDuringBootstrap(): void
    {
        $this->writeConfigFile(
            'App.yaml',
            "module: app\nconfig:\n  base_url: example.com\n",
        );
        $kernel = $this->kernel(false);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('App base_url must be an absolute http:// or https:// URL');

        $kernel->bootstrap();
    }

    public function testInvalidSessionCookiePolicyFailsDuringBootstrap(): void
    {
        $this->writeConfigFile(
            'Config.yaml',
            "shared:\n  - App\n  - Api\n  - Session\nhttp: []\ncli:\n  - Commands\n",
        );
        $this->writeConfigFile(
            'Session.yaml',
            "module: session\nconfig:\n  cookie:\n    secure: sometimes\n",
        );
        $kernel = $this->kernel(false);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid session cookie secure value "sometimes"');

        $kernel->bootstrap();
    }

    public function testRequestScopeClosesAfterRouteNotFound(): void
    {
        KernelScopeCaptureMiddleware::reset();
        $kernel = $this->kernel(false);
        $container = $kernel->container();
        self::assertInstanceOf(ContainerBuilderInterface::class, $container);
        $container->scoped(KernelScopeCaptureMiddleware::class, KernelScopeCaptureMiddleware::class);
        $kernel->framework()->middleware(static function (MiddlewareStack $stack): void {
            $stack->prepend(KernelScopeCaptureMiddleware::class);
        });

        $response = $kernel->run(new ServerRequest('GET', '/missing'));

        self::assertSame(404, $response->getStatusCode());
        $scope = KernelScopeCaptureMiddleware::$container;
        self::assertInstanceOf(ScopedContainerInterface::class, $scope);

        $this->expectException(ScopedContainerClosedException::class);
        $scope->get('anything');
    }

    public function testRequestScopeClosesAfterControllerExceptionHandledByErrorMiddleware(): void
    {
        $this->writeRequestScopeThrowingRouting();
        \App\Controllers\RequestScopeThrowingController::$container = null;
        \App\Controllers\RequestScopeThrowingController::$calls = 0;
        $kernel = $this->kernel(false);

        $first = $kernel->run(new ServerRequest('GET', '/request-scope-throw'));
        $second = $kernel->run(new ServerRequest('GET', '/request-scope-throw'));

        self::assertSame(500, $first->getStatusCode());
        self::assertSame(500, $second->getStatusCode());
        self::assertSame(2, \App\Controllers\RequestScopeThrowingController::$calls);
        $scope = \App\Controllers\RequestScopeThrowingController::$container;
        self::assertInstanceOf(ScopedContainerInterface::class, $scope);

        $this->expectException(ScopedContainerClosedException::class);
        $scope->get('anything');
    }

    public function testRequestScopeClosesAfterMiddlewareException(): void
    {
        KernelThrowingScopeMiddleware::$container = null;
        $kernel = $this->kernel(false);
        $container = $kernel->container();
        self::assertInstanceOf(ContainerBuilderInterface::class, $container);
        $container->scoped(KernelThrowingScopeMiddleware::class, KernelThrowingScopeMiddleware::class);
        $kernel->framework()->middleware(static function (MiddlewareStack $stack): void {
            $stack->insertAfter(ErrorHandlingMiddleware::class, KernelThrowingScopeMiddleware::class);
        });

        $response = $kernel->run(new ServerRequest('GET', '/api/framework/health'));

        self::assertSame(500, $response->getStatusCode());
        $scope = KernelThrowingScopeMiddleware::$container;
        self::assertInstanceOf(ScopedContainerInterface::class, $scope);

        $this->expectException(ScopedContainerClosedException::class);
        $scope->get('anything');
    }

    private function kernel(bool $debug, Environment $environment = Environment::Testing): Kernel
    {
        $context = new ApplicationContext(
            $environment,
            new Path(
                $this->root,
                $this->root . DIRECTORY_SEPARATOR . 'public',
            ),
            $debug ? DebugMode::enabled() : DebugMode::disabled(),
        );
        $container = new Container();
        $framework = new Framework($container, $context);

        return new Kernel(
            $context,
            $container,
            $framework,
            new ResponseEmitter(),
            $container->get(\Lemonade\Framework\Observability\Http\Internal\HttpInstrumentation::class),
        );
    }

    private function writeDefaultConfigFiles(): void
    {
        $configDir = $this->root . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Config';
        if (!is_dir($configDir)) {
            mkdir($configDir, 0775, true);
        }

        $defaults = [
            'Config.yaml',
            'App.yaml',
            'Api.yaml',
            'Commands.yaml',
        ];

        foreach ($defaults as $file) {
            if ($file === 'Config.yaml') {
                $this->writeConfigFile(
                    'Config.yaml',
                    "shared:\n  - App\n  - Api\nhttp: []\ncli:\n  - Commands\n",
                );
                continue;
            }

            $this->writeConfigFile($file, match ($file) {
                'App.yaml' => "module: app\nconfig: {}\n",
                'Api.yaml' => "module: api\nconfig: {}\n",
                'Commands.yaml' => "module: commands\nconfig:\n  commands: []\n",
            });
        }

        $this->writeRoutingNoRoutes();
    }

    private function writeHttpServerConfig(): void
    {
        $this->writeConfigFile(
            'Config.yaml',
            "shared:\n  - App\n  - Api\nhttp:\n  - HttpServer\ncli:\n  - Commands\n",
        );
        $this->writeConfigFile(
            'HttpServer.yaml',
            "module: http_server\nconfig:\n  trusted_proxies:\n    - 10.0.0.0/8\n  forwarded_header_profile: x_forwarded\n  trust_forwarded_prefix: true\n  allowed_hosts:\n    - api.example.com\n    - local.example\n",
        );
    }

    private function writeRoutingNoRoutes(): void
    {
        $this->writeConfigFile(
            'Routing.php',
            "<?php\n\ndeclare(strict_types=1);\n\nuse Lemonade\\Framework\\Routing\\Router;\n\nreturn static function (Router \$router): void {\n};\n",
        );
    }

    private function writeRoutingHeadFallbackTarget(): void
    {
        $this->writeConfigFile(
            'Routing.php',
            "<?php\n\ndeclare(strict_types=1);\n\nuse Lemonade\\Framework\\Routing\\Router;\n\nreturn static function (Router \$router): void {\n    \$router->get('/head-fallback', \Lemonade\Framework\Routing\ControllerAction::for(\App\Controllers\HeadKernelSupportController::class, 'index'));\n};\n",
        );
    }

    private function writeRoutingOptionsAutoTarget(): void
    {
        $this->writeConfigFile(
            'Routing.php',
            "<?php\n\ndeclare(strict_types=1);\n\nuse Lemonade\\Framework\\Routing\\Router;\n\nreturn static function (Router \$router): void {\n    \$router->get('/options-auto', \Lemonade\Framework\Routing\ControllerAction::for(\App\Controllers\OptionsKernelSupportController::class, 'index'));\n};\n",
        );
    }

    private function writeRoutingExplicitOptionsTarget(): void
    {
        $this->writeConfigFile(
            'Routing.php',
            "<?php\n\ndeclare(strict_types=1);\n\nuse Lemonade\\Framework\\Routing\\Router;\n\nreturn static function (Router \$router): void {\n    \$router->get('/options-explicit', \Lemonade\Framework\Routing\ControllerAction::for(\App\Controllers\OptionsKernelSupportController::class, 'index'));\n    \$router->options('/options-explicit', \Lemonade\Framework\Routing\ControllerAction::for(\App\Controllers\OptionsKernelSupportController::class, 'options'));\n};\n",
        );
    }

    private function writeRequestScopeRouting(): void
    {
        $this->writeConfigFile(
            'Routing.php',
            "<?php\n\ndeclare(strict_types=1);\n\nuse Lemonade\\Framework\\Routing\\Router;\n\nreturn static function (Router \$router): void {\n    \$router->get('/request-scope', \Lemonade\Framework\Routing\ControllerAction::for(\App\Controllers\RequestScopeKernelController::class, 'index'));\n};\n",
        );
    }

    private function writeRequestScopeThrowingRouting(): void
    {
        $this->writeConfigFile(
            'Routing.php',
            "<?php\n\ndeclare(strict_types=1);\n\nuse Lemonade\\Framework\\Routing\\Router;\n\nreturn static function (Router \$router): void {\n    \$router->get('/request-scope-throw', \Lemonade\Framework\Routing\ControllerAction::for(\App\Controllers\RequestScopeThrowingController::class, 'index'));\n};\n",
        );
    }

    private function writeBaseUrlRouting(): void
    {
        $this->writeConfigFile(
            'Routing.php',
            "<?php\n\ndeclare(strict_types=1);\n\nuse Lemonade\\Framework\\Routing\\Router;\n\nreturn static function (Router \$router): void {\n    \$router->get('/base-url', \\Lemonade\\Framework\\Routing\\ControllerAction::for(\\App\\Controllers\\BaseUrlKernelSupportController::class, 'index'));\n};\n",
        );
    }

    private function writeThrowingConfig(string $exceptionClass, string $message): void
    {
        $this->writeConfigFile(
            'Routing.php',
            "<?php\n\ndeclare(strict_types=1);\n\nuse Lemonade\\Framework\\Routing\\Router;\n\nreturn static function (Router \$router): void {\n    unset(\$router);\n    throw new {$exceptionClass}('" . addslashes($message) . "');\n};\n",
        );
    }

    private function writeConfigFile(string $file, string $contents): void
    {
        $path = $this->root . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . $file;
        file_put_contents($path, $contents);
    }

    private function warmHttpConfigCache(): void
    {
        $context = new ApplicationContext(
            Environment::Production,
            new Path(
                $this->root,
                $this->root . DIRECTORY_SEPARATOR . 'public',
            ),
            DebugMode::disabled(),
        );
        $framework = new Framework(new Container(), $context);

        (new ConfigLoader())->loadApplication($framework, $context, ConfigLoader::ENTRYPOINT_HTTP);
    }

    private function deleteRecursive(string $path): void
    {
        if (!file_exists($path)) {
            return;
        }

        if (is_file($path) || is_link($path)) {
            @unlink($path);
            return;
        }

        $items = scandir($path);
        if (!is_array($items)) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $this->deleteRecursive($path . DIRECTORY_SEPARATOR . $item);
        }

        @rmdir($path);
    }
}

final class KernelRequestContextCaptureMiddleware implements MiddlewareInterface
{
    /** @var list<\Lemonade\Framework\Http\Request\ResolvedRequestContext> */
    public static array $contexts = [];

    public function __construct(
        private readonly \Lemonade\Framework\Http\Request\ResolvedRequestContext $context,
    ) {
    }

    public static function reset(): void
    {
        self::$contexts = [];
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        self::$contexts[] = $this->context;

        return $handler->handle($request);
    }
}

final class KernelHealthLifecycleProvider implements \Lemonade\Framework\Core\ServiceProviderInterface, BootableServiceProviderInterface
{
    public static int $registrations = 0;
    public static int $boots = 0;

    public static function reset(): void
    {
        self::$registrations = 0;
        self::$boots = 0;
        KernelHealthLifecycleMiddleware::$calls = 0;
        KernelHealthLifecycleMiddleware::$match = null;
    }

    public function register(\Lemonade\Framework\Container\ContainerBuilderInterface $container): void
    {
        self::$registrations++;
        $container->scoped(KernelHealthLifecycleMiddleware::class, KernelHealthLifecycleMiddleware::class);
    }

    public function boot(\Lemonade\Framework\Container\ContainerInterface $container): void
    {
        self::$boots++;
        $container->get(MiddlewareStack::class)->insertAfter(
            \Lemonade\Framework\Api\Http\Middleware\ApiAuthorizationMiddleware::class,
            KernelHealthLifecycleMiddleware::class,
        );
    }
}

final class KernelHealthLifecycleMiddleware implements MiddlewareInterface
{
    public static int $calls = 0;

    public static ?\Lemonade\Framework\Routing\RouteMatch $match = null;

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        self::$calls++;
        $match = $request->getAttribute(RouteRequestAttributes::MATCH);
        self::$match = $match instanceof \Lemonade\Framework\Routing\RouteMatch ? $match : null;

        return $handler->handle($request)->withHeader('X-Health-Lifecycle', 'executed');
    }
}

final class KernelFailingRegistrationProvider implements \Lemonade\Framework\Core\ServiceProviderInterface
{
    public static int $attempts = 0;

    private static ?\RuntimeException $failure = null;

    public static function reset(): void
    {
        self::$attempts = 0;
        self::$failure = new \RuntimeException('health provider registration failed');
    }

    public function register(\Lemonade\Framework\Container\ContainerBuilderInterface $container): never
    {
        self::$attempts++;

        throw self::$failure ?? new \RuntimeException('health provider registration failed');
    }
}

final class KernelFailingBootProvider implements \Lemonade\Framework\Core\ServiceProviderInterface, BootableServiceProviderInterface
{
    public static int $attempts = 0;

    private static ?\RuntimeException $failure = null;

    public static function reset(): void
    {
        self::$attempts = 0;
        self::$failure = new \RuntimeException('health provider boot failed');
    }

    public function register(\Lemonade\Framework\Container\ContainerBuilderInterface $container): void {}

    public function boot(\Lemonade\Framework\Container\ContainerInterface $container): never
    {
        self::$attempts++;

        throw self::$failure ?? new \RuntimeException('health provider boot failed');
    }
}

namespace App\Controllers;

use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;

final class HeadKernelSupportController
{
    public function index(): ResponseInterface
    {
        $factory = new Psr17Factory();

        return $factory
            ->createResponse(207)
            ->withHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->withHeader('X-Head-Kernel', 'ok')
            ->withBody($factory->createStream('head-kernel-body'));
    }
}

final class OptionsKernelSupportController
{
    public function index(): ResponseInterface
    {
        return $this->response('options-index', 200);
    }

    public function options(): ResponseInterface
    {
        return $this->response('explicit-options', 209);
    }

    private function response(string $content, int $status): ResponseInterface
    {
        $factory = new Psr17Factory();

        return $factory
            ->createResponse($status)
            ->withHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->withBody($factory->createStream($content));
    }
}

final class KernelRouteRegistrarSupportController
{
    public function application(): ResponseInterface
    {
        return $this->response('application');
    }

    public function provider(): ResponseInterface
    {
        return $this->response('provider');
    }

    private function response(string $content): ResponseInterface
    {
        $factory = new Psr17Factory();

        return $factory->createResponse()->withBody($factory->createStream($content));
    }
}

final class RequestScopeKernelController
{
    /** @var list<\Psr\Http\Message\ServerRequestInterface> */
    public static array $requests = [];

    /** @var list<\Lemonade\Framework\Container\ContainerInterface> */
    public static array $containers = [];

    /** @var list<\Lemonade\Framework\Tests\Unit\Core\RequestScopeKernelService> */
    public static array $services = [];

    /** @var list<\Lemonade\Framework\Tests\Unit\Core\RequestScopeKernelSingleton> */
    public static array $singletons = [];

    public function __construct(
        private readonly \Psr\Http\Message\ServerRequestInterface $request,
        private readonly \Lemonade\Framework\Container\ContainerInterface $container,
        private readonly \Lemonade\Framework\Tests\Unit\Core\RequestScopeKernelService $service,
        private readonly \Lemonade\Framework\Tests\Unit\Core\RequestScopeKernelSingleton $singleton,
    ) {
    }

    public static function reset(): void
    {
        self::$requests = [];
        self::$containers = [];
        self::$services = [];
        self::$singletons = [];
    }

    public function index(): string
    {
        self::$requests[] = $this->request;
        self::$containers[] = $this->container;
        self::$services[] = $this->service;
        self::$singletons[] = $this->singleton;

        return 'request-scope';
    }
}

final class RequestScopeThrowingController
{
    public static ?\Lemonade\Framework\Container\ContainerInterface $container = null;
    public static int $calls = 0;

    public function __construct(\Lemonade\Framework\Container\ContainerInterface $container)
    {
        self::$container = $container;
    }

    public function index(): never
    {
        self::$calls++;

        throw new \RuntimeException('Request scope controller failure.');
    }
}

final class BaseUrlKernelSupportController
{
    public function __construct(
        private readonly \Lemonade\Framework\Support\BaseUrlResolver $baseUrl,
    ) {
    }

    public function index(): string
    {
        return $this->baseUrl->baseUrl();
    }
}

namespace Lemonade\Framework\Tests\Unit\Core;

final class KernelBootstrapFailureProbe
{
    public static int $attempts = 0;
    public static ?\RuntimeException $failure = null;

    public static function reset(): void
    {
        self::$attempts = 0;
        self::$failure = new \RuntimeException('route registration failed');
    }

    public static function fail(): never
    {
        self::$attempts++;

        throw self::$failure ?? new \RuntimeException('route registration failed');
    }
}

final class KernelScopeTrackingContainer implements \Lemonade\Framework\Container\ContainerInterface, \Lemonade\Framework\Container\ContainerBuilderInterface, \Lemonade\Framework\Container\ScopeFactoryInterface, \Lemonade\Framework\Container\TaggedServicesInterface
{
    public ?\Lemonade\Framework\Container\ScopedContainerInterface $lastScope = null;

    public function __construct(
        private readonly \Lemonade\Framework\Container\Container $delegate,
    ) {
    }

    public function beginScope(\Lemonade\Framework\Container\ScopeKind $kind): \Lemonade\Framework\Container\ScopedContainerInterface
    {
        return $this->lastScope = $this->delegate->beginScope($kind);
    }

    /**
     * @param callable(\Lemonade\Framework\Container\ContainerInterface):mixed|object|non-empty-string $concrete
     */
    public function set(string $id, callable|object|string $concrete): void
    {
        $this->delegate->set($id, $concrete);
    }

    /**
     * @param callable(\Lemonade\Framework\Container\ContainerInterface):mixed|object|non-empty-string $concrete
     */
    public function singleton(string $id, callable|object|string $concrete): void
    {
        $this->delegate->singleton($id, $concrete);
    }

    /**
     * @param callable(\Lemonade\Framework\Container\ContainerInterface):mixed|object|non-empty-string $concrete
     */
    public function scoped(string $id, callable|object|string $concrete): void
    {
        $this->delegate->scoped($id, $concrete);
    }

    /**
     * @param callable(\Lemonade\Framework\Container\ContainerInterface):mixed|object|non-empty-string $concrete
     */
    public function transient(string $id, callable|object|string $concrete): void
    {
        $this->delegate->transient($id, $concrete);
    }

    public function instance(string $id, object $instance): void
    {
        $this->delegate->instance($id, $instance);
    }

    public function alias(string $alias, string $target): void
    {
        $this->delegate->alias($alias, $target);
    }

    public function decorate(string $serviceId, string|callable $decorator, int $priority = 0): void
    {
        $this->delegate->decorate($serviceId, $decorator, $priority);
    }

    public function when(string $consumer): \Lemonade\Framework\Container\ContextualBindingBuilder
    {
        return $this->delegate->when($consumer);
    }

    public function compile(): \Lemonade\Framework\Container\CompiledContainerPlan
    {
        return $this->delegate->compile();
    }

    public function freeze(): \Lemonade\Framework\Container\CompiledContainerPlan
    {
        return $this->delegate->freeze();
    }

    public function isFrozen(): bool
    {
        return $this->delegate->isFrozen();
    }

    public function singletonTagged(string $id, callable|object|string $concrete, string ...$tags): void
    {
        $this->delegate->singletonTagged($id, $concrete, ...$tags);
    }

    public function tag(string $serviceId, string $tag): void
    {
        $this->delegate->tag($serviceId, $tag);
    }

    /**
     * @param non-empty-string $tag
     * @return iterable<string, object>
     */
    public function tagged(string $tag): iterable
    {
        return $this->delegate->tagged($tag);
    }

    public function has(string $id): bool
    {
        return $this->delegate->has($id);
    }

    public function isBound(string $id): bool
    {
        return $this->delegate->isBound($id);
    }

    public function get(string $id): mixed
    {
        return $this->delegate->get($id);
    }
}

final class KernelRouteRegistrarProvider implements \Lemonade\Framework\Core\ServiceProviderInterface
{
    public function register(\Lemonade\Framework\Container\ContainerBuilderInterface $container): void
    {
        $container->singletonTagged(
            KernelRouteRegistrar::class,
            KernelRouteRegistrar::class,
            \Lemonade\Framework\Routing\RouteRegistrarInterface::class,
        );
    }
}

final class KernelRequestProbeProvider implements \Lemonade\Framework\Core\ServiceProviderInterface
{
    public static ?\Psr\Http\Message\ServerRequestInterface $request = null;

    public function register(\Lemonade\Framework\Container\ContainerBuilderInterface $container): void
    {
        if (!$container->isBound(\Psr\Http\Message\ServerRequestInterface::class)) {
            return;
        }

        self::$request = $container->get(\Psr\Http\Message\ServerRequestInterface::class);
    }
}

final class KernelBootDependencyProvider implements \Lemonade\Framework\Core\DefinitionServiceProviderInterface
{
    public function register(\Lemonade\Framework\Container\ContainerBuilderInterface $builder): void
    {
        $builder->singleton(KernelBootDependency::class, KernelBootDependency::class);
    }
}

final class KernelBootObserverProvider implements \Lemonade\Framework\Core\BootableServiceProviderInterface
{
    public static bool $resolved = false;

    public function boot(\Lemonade\Framework\Container\ContainerInterface $container): void
    {
        self::$resolved = $container->get(KernelBootDependency::class) instanceof KernelBootDependency;
    }
}

final class KernelBootDependency
{
}

final class RequestScopeKernelService
{
}

final class RequestScopeKernelSingleton
{
}

final class KernelScopeCaptureMiddleware implements \Psr\Http\Server\MiddlewareInterface
{
    public static ?\Lemonade\Framework\Container\ContainerInterface $container = null;

    public function __construct(\Lemonade\Framework\Container\ContainerInterface $container)
    {
        self::$container = $container;
    }

    public static function reset(): void
    {
        self::$container = null;
    }

    public function process(
        \Psr\Http\Message\ServerRequestInterface $request,
        \Psr\Http\Server\RequestHandlerInterface $handler,
    ): \Psr\Http\Message\ResponseInterface {
        return $handler->handle($request);
    }
}

final class KernelThrowingScopeMiddleware implements \Psr\Http\Server\MiddlewareInterface
{
    public static ?\Lemonade\Framework\Container\ContainerInterface $container = null;

    public function __construct(\Lemonade\Framework\Container\ContainerInterface $container)
    {
        self::$container = $container;
    }

    public function process(
        \Psr\Http\Message\ServerRequestInterface $request,
        \Psr\Http\Server\RequestHandlerInterface $handler,
    ): \Psr\Http\Message\ResponseInterface {
        unset($request, $handler);
        throw new \RuntimeException('Request scope middleware failure.');
    }
}

final class KernelRouteRegistrar implements \Lemonade\Framework\Routing\RouteRegistrarInterface
{
    public function id(): string
    {
        return 'test.kernel-provider';
    }

    public function priority(): int
    {
        return 10;
    }

    public function registerRoutes(\Lemonade\Framework\Routing\Router $router): void
    {
        if (!$router->hasExplicitRouteForPath('GET', '/application-phase')) {
            throw new \RuntimeException('Application routes must register before provider routes.');
        }

        $router->get('/provider-phase', \Lemonade\Framework\Routing\ControllerAction::for(\App\Controllers\KernelRouteRegistrarSupportController::class, 'provider'));
    }
}

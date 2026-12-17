<?php

declare(strict_types=1);

namespace Lemonade\Framework\Tests\Unit\Api\Framework;

use Composer\InstalledVersions;
use Lemonade\Framework\Api\ApiServiceProvider;
use Lemonade\Framework\Api\Config\ApiConfig;
use Lemonade\Framework\Api\Endpoint\ApiAccess;
use Lemonade\Framework\Api\Endpoint\ApiEndpointMetadata;
use Lemonade\Framework\Api\Endpoint\ApiEndpointProviderInterface;
use Lemonade\Framework\Api\Endpoint\ApiEndpointRegistry;
use Lemonade\Framework\Api\Endpoint\ApiEndpointRequestResolver;
use Lemonade\Framework\Api\Http\Middleware\ApiAuthorizationMiddleware;
use Lemonade\Framework\Api\Http\Response\ApiExceptionResponseResolver;
use Lemonade\Framework\Api\Security\ApiAuthenticatorInterface;
use Lemonade\Framework\Api\Security\ApiIdentity;
use Lemonade\Framework\Api\Security\ApiIdentityTrust;
use Lemonade\Framework\Cli\ConsoleServiceProvider;
use Lemonade\Framework\Container\Container;
use Lemonade\Framework\Container\ContainerBuilderInterface;
use Lemonade\Framework\Core\Config;
use Lemonade\Framework\Core\Config\ConfigLoader;
use Lemonade\Framework\Core\Context\ApplicationContext;
use Lemonade\Framework\Core\Context\DebugMode;
use Lemonade\Framework\Core\Context\Environment;
use Lemonade\Framework\Core\Context\Path;
use Lemonade\Framework\Core\Framework;
use Lemonade\Framework\Core\Kernel;
use Lemonade\Framework\Core\ServiceProviderInterface;
use Lemonade\Framework\Http\Error\ExceptionResponseResolverInterface;
use Lemonade\Framework\Http\HttpServiceProvider;
use Lemonade\Framework\Http\Middleware\MiddlewareStack;
use Lemonade\Framework\Http\Middleware\OptionsMiddleware;
use Lemonade\Framework\Http\Psr\ResponseEmitter;
use Lemonade\Framework\Routing\ControllerAction;
use Lemonade\Framework\Routing\Router;
use Lemonade\Framework\Routing\RouteRequestAttributes;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;

final class FrameworkApiEndpointsTest extends TestCase
{
    private string $root = '';

    protected function setUp(): void
    {
        $this->root = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'lemonade-api-' . uniqid('', true);
        mkdir($this->root . DIRECTORY_SEPARATOR . 'public', 0775, true);
        ParameterizedProtectedApiController::$invoked = false;
        $this->writeDefaultConfigFiles();
    }

    protected function tearDown(): void
    {
        $this->deleteRecursive($this->root);
    }

    public function testGetFrameworkHealthReturnsJson200(): void
    {
        $response = $this->kernel()->run(new ServerRequest('GET', '/api/framework/health'));
        $frameworkVersion = InstalledVersions::getPrettyVersion('johnnyxlemonade/framework');

        self::assertNotNull($frameworkVersion);
        self::assertSame(200, $response->getStatusCode());
        self::assertSame('application/json; charset=utf-8', $response->getHeaderLine('Content-Type'));
        self::assertSame('Lemonade Framework / ' . $frameworkVersion, $response->getHeaderLine('X-Powered-Framework'));
        $decoded = json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        $data = $decoded['data'] ?? null;
        self::assertIsArray($data);
        self::assertSame('ok', $data['status'] ?? null);
        self::assertSame('Lemonade Framework', $data['service'] ?? null);
        self::assertSame($frameworkVersion, $data['version'] ?? null);
        $meta = $decoded['meta'] ?? null;
        self::assertIsArray($meta);
        self::assertIsString($meta['timestamp'] ?? null);
    }

    public function testHeadFrameworkHealthReturns200WithoutBody(): void
    {
        $kernel = $this->kernel();
        ob_start();
        $kernel->handle(new ServerRequest('HEAD', '/api/framework/health'));
        $output = ob_get_clean();

        self::assertSame('', is_string($output) ? $output : '');
        self::assertSame(200, http_response_code());
    }

    public function testHealthOptionsUsesStandardOptionsMiddleware(): void
    {
        $response = $this->kernel()->run(new ServerRequest('OPTIONS', '/api/framework/health'));

        self::assertSame(204, $response->getStatusCode());
        self::assertSame('GET, HEAD, OPTIONS', $response->getHeaderLine('Allow'));
        self::assertSame('', (string) $response->getBody());
    }

    public function testUnsupportedHealthMethodDoesNotDispatchController(): void
    {
        $response = $this->kernel()->run(new ServerRequest('POST', '/api/framework/health'));

        self::assertSame(404, $response->getStatusCode());
    }

    public function testSimilarHealthUrlDoesNotMatchFrameworkRoute(): void
    {
        $response = $this->kernel()->run(new ServerRequest('GET', '/api/framework/health-check'));

        self::assertSame(404, $response->getStatusCode());
    }

    public function testHealthResponseUsesStandardCorsMiddleware(): void
    {
        $this->writeConfigFile(
            'Config.yaml',
            "shared:\n  - App\n  - Api\n  - Cors\nhttp: []\ncli:\n  - Commands\n",
        );
        $this->writeConfigFile(
            'Cors.yaml',
            "module: cors\nconfig:\n  enabled: true\n  allowed_origins:\n    - https://app.test\n  allowed_methods:\n    - GET\n    - OPTIONS\n",
        );
        $request = (new ServerRequest('GET', '/api/framework/health'))
            ->withHeader('Origin', 'https://app.test');

        $response = $this->kernel()->run($request);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('https://app.test', $response->getHeaderLine('Access-Control-Allow-Origin'));
    }

    public function testHealthTimestampUsesConfiguredApplicationTimezone(): void
    {
        $this->writeConfigFile(
            'App.yaml',
            "module: app\nconfig:\n  timezone: Pacific/Kiritimati\n",
        );

        $response = $this->kernel()->run(new ServerRequest('GET', '/api/framework/health'));
        $decoded = json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        $meta = $decoded['meta'] ?? null;
        self::assertIsArray($meta);
        $timestamp = $meta['timestamp'] ?? null;
        self::assertIsString($timestamp);

        self::assertSame('+14:00', (new \DateTimeImmutable($timestamp))->format('P'));
    }

    public function testGetOpenApiWithoutTokenReturns401ProblemJson(): void
    {
        $response = $this->kernel()->run(new ServerRequest('GET', '/api/framework/openapi.json'));

        self::assertSame(401, $response->getStatusCode());
        self::assertSame('application/problem+json; charset=utf-8', $response->getHeaderLine('Content-Type'));
    }

    public function testAutomaticOptionsUsesDispatchPathOverrideAcrossAuthorizationAndOptionsMiddleware(): void
    {
        $request = (new ServerRequest('OPTIONS', '/localized/framework/openapi.json'))
            ->withAttribute(
                RouteRequestAttributes::DISPATCH_PATH,
                '/api/framework/openapi.json',
            );

        $response = $this->kernel()->run($request);

        self::assertSame(204, $response->getStatusCode());
        self::assertSame('GET, HEAD, OPTIONS', $response->getHeaderLine('Allow'));
        self::assertSame('', (string) $response->getBody());
    }

    public function testPercentEncodedProtectedEndpointCannotBypassKernelAuthorization(): void
    {
        $response = $this->kernel()->run(
            new ServerRequest('GET', '/api/framework/open%61pi.json'),
        );

        self::assertSame(401, $response->getStatusCode());
        self::assertSame('application/problem+json; charset=utf-8', $response->getHeaderLine('Content-Type'));
    }

    public function testParameterizedProtectedEndpointCannotExecuteWithoutAuthentication(): void
    {
        $this->writeConfigFile(
            'Api.yaml',
            "module: api\nconfig:\n  endpoint_providers:\n    - " . TestParameterizedProtectedApiEndpointProvider::class . "\n",
        );

        $response = $this->kernel()->run(
            new ServerRequest('GET', '/api/app/users/123'),
        );

        self::assertSame(401, $response->getStatusCode());
        self::assertFalse(ParameterizedProtectedApiController::$invoked);
    }

    public function testParameterizedProtectedEndpointExecutesAfterSuccessfulAuthorization(): void
    {
        $this->writeConfigFile(
            'Api.yaml',
            "module: api\nconfig:\n  endpoint_providers:\n    - " . TestParameterizedProtectedApiEndpointProvider::class . "\n  security:\n    static_bearer:\n      enabled: true\n      token: secret-token\n      scopes:\n        - users:read\n",
        );
        $request = (new ServerRequest('GET', '/api/app/users/123'))
            ->withHeader('Authorization', 'Bearer secret-token');

        $response = $this->kernel()->run($request);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('123', (string) $response->getBody());
        self::assertTrue(ParameterizedProtectedApiController::$invoked);
    }

    public function testGetOpenApiWithAdminTokenReturns200Json(): void
    {
        $this->writeConfigFile(
            'Api.yaml',
            "module: api\nconfig:\n  security:\n    static_bearer:\n      enabled: true\n      token: secret-token\n      scopes:\n        - api:admin\n",
        );

        $request = (new ServerRequest('GET', '/api/framework/openapi.json'))
            ->withHeader('Authorization', 'Bearer secret-token');

        $response = $this->kernel()->run($request);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('application/json; charset=utf-8', $response->getHeaderLine('Content-Type'));
    }

    public function testHealthIsAvailableWhenFrameworkEndpointsAreDisabled(): void
    {
        $this->writeConfigFile(
            'Api.yaml',
            "module: api\nconfig:\n  framework:\n    enabled: false\n",
        );

        $health = $this->kernel()->run(new ServerRequest('GET', '/api/framework/health'));
        $openapi = $this->kernel()->run(new ServerRequest('GET', '/api/framework/openapi.json'));
        $docs = $this->kernel()->run(new ServerRequest('GET', '/api/framework/docs'));

        self::assertSame(200, $health->getStatusCode());
        self::assertSame(404, $openapi->getStatusCode());
        self::assertSame(404, $docs->getStatusCode());
    }

    public function testDocsEndpointIsDisabledByDefault(): void
    {
        $response = $this->kernel()->run(new ServerRequest('GET', '/api/framework/docs'));

        self::assertSame(404, $response->getStatusCode());
    }

    public function testDocsEndpointCanBeEnabled(): void
    {
        $this->writeConfigFile(
            'Api.yaml',
            "module: api\nconfig:\n  framework:\n    docs:\n      enabled: true\n",
        );

        $response = $this->kernel()->run(new ServerRequest('GET', '/api/framework/docs'));

        self::assertSame(401, $response->getStatusCode());
    }

    public function testPublicDocsEndpointReturnsSwaggerUiHtml(): void
    {
        $this->writeConfigFile(
            'Api.yaml',
            "module: api\nconfig:\n  framework:\n    openapi:\n      access: public\n    docs:\n      enabled: true\n      access: public\n",
        );

        $response = $this->kernel()->run(new ServerRequest('GET', '/api/framework/docs'));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('text/html; charset=utf-8', $response->getHeaderLine('Content-Type'));
    }

    public function testApiEnabledFalseDisablesWholeApi(): void
    {
        $this->writeConfigFile(
            'Api.yaml',
            "module: api\nconfig:\n  enabled: false\n",
        );

        $health = $this->kernel()->run(new ServerRequest('GET', '/api/framework/health'));
        $openapi = $this->kernel()->run(new ServerRequest('GET', '/api/framework/openapi.json'));

        self::assertSame(404, $health->getStatusCode());
        self::assertSame(404, $openapi->getStatusCode());
    }

    public function testOpenApiContainsAppEndpointFromConfiguredProvider(): void
    {
        $this->writeConfigFile(
            'Api.yaml',
            "module: api\nconfig:\n  endpoint_providers:\n    - " . TestAppApiEndpointProvider::class . "\n  security:\n    static_bearer:\n      enabled: true\n      token: secret-token\n      scopes:\n        - api:admin\n",
        );

        $request = (new ServerRequest('GET', '/api/framework/openapi.json'))
            ->withHeader('Authorization', 'Bearer secret-token');
        $response = $this->kernel()->run($request);

        self::assertSame(200, $response->getStatusCode());
        $decoded = json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        $paths = $decoded['paths'] ?? null;
        self::assertIsArray($paths);
        self::assertArrayHasKey('/app/ping', $paths);
    }

    public function testApplicationAuthenticatorEnforcesInternalEndpointTrustAcrossKernelLifecycle(): void
    {
        $this->writeConfigFile(
            'Config.yaml',
            "shared:\n  - App\n  - Api\n  - Providers\nhttp: []\ncli:\n  - Commands\n",
        );
        $this->writeConfigFile(
            'Providers.yaml',
            "module: providers\nconfig:\n  providers:\n    - " . TestInternalAuthenticatorProvider::class . "\n",
        );
        $this->writeConfigFile(
            'Api.yaml',
            "module: api\nconfig:\n  endpoint_providers:\n    - " . TestInternalApiEndpointProvider::class . "\n",
        );

        $kernel = $this->kernel();
        $externalRequest = (new ServerRequest('GET', '/api/app/internal'))
            ->withHeader('Authorization', 'Bearer external-admin');
        $internalRequest = (new ServerRequest('GET', '/api/app/internal'))
            ->withHeader('Authorization', 'Bearer internal-service');

        $externalResponse = $kernel->run($externalRequest);
        $internalResponse = $kernel->run($internalRequest);

        self::assertSame(403, $externalResponse->getStatusCode());
        self::assertSame(200, $internalResponse->getStatusCode());
    }

    public function testApiControllerFailureUsesProblemDetailsBridge(): void
    {
        $this->writeConfigFile(
            'Api.yaml',
            "module: api\nconfig:\n  endpoint_providers:\n    - " . TestFailingApiEndpointProvider::class . "\n",
        );

        $response = $this->kernel()->run(new ServerRequest('GET', '/api/app/failure'));

        self::assertSame(500, $response->getStatusCode());
        self::assertSame('application/problem+json; charset=utf-8', $response->getHeaderLine('Content-Type'));
        self::assertStringNotContainsString('Controller failure detail.', (string) $response->getBody());
    }

    public function testConfiguredApiEndpointProviderMustImplementInterface(): void
    {
        $context = new ApplicationContext(
            Environment::Testing,
            new Path($this->root),
            DebugMode::disabled(),
        );
        $container = new Container();
        $framework = new Framework($container, $context);
        $file = $this->root . DIRECTORY_SEPARATOR . 'invalid-api-config.php';
        file_put_contents(
            $file,
            "<?php\n\ndeclare(strict_types=1);\n\nuse Lemonade\\Framework\\Api\\Config\\ApiConfigDefinition;\n\nreturn ApiConfigDefinition::create()->endpointProviders(['" . addslashes(TestInvalidApiEndpointProvider::class) . "']);\n",
        );
        $framework->configFromFile($file);

        $this->expectException(\LogicException::class);
        $framework->register(new ApiServiceProvider());
        $framework->bootProviders();
    }

    public function testApiServiceProviderSharesCanonicalRegistryAcrossAutowiredResolvers(): void
    {
        $context = new ApplicationContext(
            Environment::Testing,
            new Path($this->root),
            DebugMode::disabled(),
        );
        $container = new Container();
        $framework = new Framework($container, $context);

        $framework->register(
            new HttpServiceProvider(),
            new ApiServiceProvider(),
        );
        $framework->bootProviders();

        $registry = $container->get(ApiEndpointRegistry::class);
        $firstRequestResolver = $container->get(ApiEndpointRequestResolver::class);
        $secondRequestResolver = $container->get(ApiEndpointRequestResolver::class);
        $healthEndpoint = $registry->findByName('framework.health');

        self::assertNotNull($healthEndpoint);
        self::assertSame($registry, $container->get(ApiEndpointRegistry::class));
        self::assertFalse($container->has(ApiEndpointRequestResolver::class));
        self::assertNotSame($firstRequestResolver, $secondRequestResolver);
        self::assertSame(
            $healthEndpoint,
            $firstRequestResolver->resolve(new ServerRequest('GET', '/api/framework/health')),
        );
        self::assertSame(
            $healthEndpoint,
            $secondRequestResolver->resolve(new ServerRequest('GET', '/api/framework/health')),
        );

        $firstExceptionResolver = $container->get(ExceptionResponseResolverInterface::class);
        $secondExceptionResolver = $container->get(ExceptionResponseResolverInterface::class);

        self::assertInstanceOf(ApiExceptionResponseResolver::class, $firstExceptionResolver);
        self::assertNotSame($firstExceptionResolver, $secondExceptionResolver);
    }

    public function testApiServiceProviderContributesAuthorizationMiddlewareOnceBeforeOptions(): void
    {
        $context = new ApplicationContext(
            Environment::Testing,
            new Path($this->root),
            DebugMode::disabled(),
        );
        $container = new Container();
        $framework = new Framework($container, $context);

        $framework->register(
            new HttpServiceProvider(),
            new ApiServiceProvider(),
        );
        $framework->bootProviders();

        $middlewares = $container->get(MiddlewareStack::class)->all();
        $authorizationIndex = array_search(ApiAuthorizationMiddleware::class, $middlewares, true);
        $optionsIndex = array_search(OptionsMiddleware::class, $middlewares, true);

        self::assertSame(1, count(array_keys($middlewares, ApiAuthorizationMiddleware::class, true)));
        self::assertIsInt($authorizationIndex);
        self::assertIsInt($optionsIndex);
        self::assertSame($optionsIndex - 1, $authorizationIndex);
    }

    public function testApiServiceProviderSkipsHttpRouteRegistrationInCliRuntime(): void
    {
        $context = new ApplicationContext(
            Environment::Testing,
            new Path($this->root),
            DebugMode::disabled(),
        );
        $container = new Container();
        $framework = new Framework($container, $context);

        $framework->register(new ConsoleServiceProvider());
        $framework->register(new ApiServiceProvider());
        $framework->bootProviders();

        self::assertFalse($container->has(MiddlewareStack::class));
        self::assertFalse($framework->container()->get(Router::class)->hasExplicitRouteForPath('GET', '/api/framework/health'));
    }

    public function testConfiguredApiEndpointProviderMustImplementInterfaceInCliRuntime(): void
    {
        $context = new ApplicationContext(
            Environment::Testing,
            new Path($this->root),
            DebugMode::disabled(),
        );
        $container = new Container();
        $framework = new Framework($container, $context);
        $file = $this->root . DIRECTORY_SEPARATOR . 'invalid-api-config-cli.php';
        file_put_contents(
            $file,
            "<?php\n\ndeclare(strict_types=1);\n\nuse Lemonade\\Framework\\Api\\Config\\ApiConfigDefinition;\n\nreturn ApiConfigDefinition::create()->endpointProviders(['" . addslashes(TestInvalidApiEndpointProvider::class) . "']);\n",
        );
        $framework->configFromFile($file);
        $framework->register(new ConsoleServiceProvider());

        $this->expectException(\LogicException::class);
        $framework->register(new ApiServiceProvider());
        $framework->bootProviders();
    }

    public function testFrameworkRunsWithDefaultsWhenAppApiConfigIsNotDeclared(): void
    {
        $this->writeConfigFile(
            'Config.yaml',
            "shared:\n  - App\nhttp: []\ncli:\n  - Commands\n",
        );

        $response = $this->kernel()->run(new ServerRequest('GET', '/api/framework/health'));

        self::assertSame(200, $response->getStatusCode());
    }

    public function testAppApiConfigWithOnlyStaticBearerTokenKeepsOtherDefaults(): void
    {
        $this->writeConfigFile(
            'Api.yaml',
            "module: api\nconfig:\n  security:\n    static_bearer:\n      enabled: false\n      scopes:\n        - api:admin\n",
        );

        $kernel = $this->kernel();
        $kernel->bootstrap();
        $config = $kernel->framework()->container()->get(Config::class);

        self::assertTrue($config->bool('api.enabled'));
        self::assertSame('/api', $config->string('api.prefix'));
        self::assertTrue($config->bool('api.framework.openapi.enabled'));
        self::assertFalse($config->bool('api.security.static_bearer.enabled'));
        self::assertNull($config->string('api.security.static_bearer.token'));
    }

    public function testStaticBearerEnabledWithNullTokenDoesNotCrashAndAuthFails(): void
    {
        $this->writeConfigFile(
            'Api.yaml',
            "module: api\nconfig:\n  security:\n    static_bearer:\n      enabled: true\n      token: null\n      scopes:\n        - api:admin\n",
        );

        $response = $this->kernel()->run(new ServerRequest('GET', '/api/framework/openapi.json'));

        self::assertSame(401, $response->getStatusCode());
    }

    public function testApiPrefixNormalizationAcceptsApiVariants(): void
    {
        foreach (['/api', 'api', '/api/'] as $prefix) {
            $this->writeConfigFile(
                'Api.yaml',
                "module: api\nconfig:\n  prefix: " . $prefix . "\n",
            );

            $response = $this->kernel()->run(new ServerRequest('GET', '/api/framework/health'));
            self::assertSame(200, $response->getStatusCode(), 'Failed for prefix: ' . $prefix);
        }
    }

    public function testTypedApplicationApiDefinitionOverridesDefaults(): void
    {
        $this->writeConfigFile(
            'Api.yaml',
            "module: api\nconfig:\n  prefix: /typed\n  framework:\n    docs:\n      enabled: true\n",
        );

        $kernel = $this->kernel();
        $kernel->bootstrap();
        $config = $kernel->framework()->container()->get(ApiConfig::class);

        self::assertSame('/typed', $config->prefix());
        self::assertTrue($config->framework()->docs()->enabled());
    }

    public function testProductionHealthUsesStandardBootstrapAndKeepsResponseContract(): void
    {
        $this->warmHttpConfigCache();
        $kernel = $this->kernelProduction();

        $response = $kernel->run(new ServerRequest('GET', '/api/framework/health'));
        $frameworkVersion = InstalledVersions::getPrettyVersion('johnnyxlemonade/framework');

        self::assertNotNull($frameworkVersion);
        self::assertSame(200, $response->getStatusCode());
        self::assertSame('application/json; charset=utf-8', $response->getHeaderLine('Content-Type'));
        self::assertSame('Lemonade Framework / ' . $frameworkVersion, $response->getHeaderLine('X-Powered-Framework'));
        self::assertTrue($kernel->container()->has(MiddlewareStack::class));
        self::assertTrue($kernel->container()->has(ApiConfig::class));
    }

    public function testTestingHealthUsesStandardBootstrap(): void
    {
        $kernel = $this->kernel();
        $response = $kernel->run(new ServerRequest('GET', '/api/framework/health'));

        self::assertSame(200, $response->getStatusCode());
        self::assertTrue($kernel->container()->has(MiddlewareStack::class));
        self::assertTrue($kernel->container()->has(ApiConfig::class));
    }

    public function testProductionProtectedHealthDoesNotBypassHttpSecurityFlow(): void
    {
        $this->writeConfigFile(
            'Api.yaml',
            "module: api\nconfig:\n  security:\n    static_bearer:\n      enabled: true\n      token: secret-token\n      scopes:\n        - api:admin\n  framework:\n    health:\n      access: protected\n",
        );
        $this->warmHttpConfigCache();
        $kernel = $this->kernelProduction();

        $response = $kernel->run(new ServerRequest('GET', '/api/framework/health'));

        self::assertSame(401, $response->getStatusCode());
        self::assertTrue($kernel->container()->has(MiddlewareStack::class));
    }

    public function testHealthRouteRespectsCustomApiPrefix(): void
    {
        $this->writeConfigFile(
            'Api.yaml',
            "module: api\nconfig:\n  prefix: /internal\n",
        );

        $kernel = $this->kernel();
        $response = $kernel->run(new ServerRequest('GET', '/internal/framework/health'));

        self::assertSame(200, $response->getStatusCode());
        self::assertTrue($kernel->container()->has(MiddlewareStack::class));
    }

    public function testHealthRouteRespectsCustomPath(): void
    {
        $this->writeConfigFile(
            'Api.yaml',
            "module: api\nconfig:\n  framework:\n    health:\n      route: /status\n",
        );

        $kernel = $this->kernel();
        $response = $kernel->run(new ServerRequest('GET', '/api/status'));

        self::assertSame(200, $response->getStatusCode());
        self::assertTrue($kernel->container()->has(MiddlewareStack::class));
    }

    public function testHealthRouteRespectsCustomPrefixAndPath(): void
    {
        $this->writeConfigFile(
            'Api.yaml',
            "module: api\nconfig:\n  prefix: /internal\n  framework:\n    health:\n      route: /status\n",
        );

        $kernel = $this->kernel();
        $response = $kernel->run(new ServerRequest('GET', '/internal/status'));

        self::assertSame(200, $response->getStatusCode());
        self::assertTrue($kernel->container()->has(MiddlewareStack::class));
    }

    public function testDisabledHealthIsNotRegistered(): void
    {
        $this->writeConfigFile(
            'Api.yaml',
            "module: api\nconfig:\n  framework:\n    health:\n      enabled: false\n",
        );

        $kernel = $this->kernel();
        $response = $kernel->run(new ServerRequest('GET', '/api/framework/health'));

        self::assertSame(404, $response->getStatusCode());
        self::assertTrue($kernel->container()->has(MiddlewareStack::class));
    }

    public function testDisabledApiDoesNotRegisterHealth(): void
    {
        $this->writeConfigFile(
            'Api.yaml',
            "module: api\nconfig:\n  enabled: false\n",
        );

        $kernel = $this->kernel();
        $response = $kernel->run(new ServerRequest('GET', '/api/framework/health'));

        self::assertSame(404, $response->getStatusCode());
        self::assertTrue($kernel->container()->has(MiddlewareStack::class));
    }

    public function testProtectedHealthUsesStandardAuthorization(): void
    {
        $this->writeConfigFile(
            'Api.yaml',
            "module: api\nconfig:\n  security:\n    static_bearer:\n      enabled: true\n      token: secret-token\n      scopes:\n        - api:admin\n  framework:\n    health:\n      access: protected\n",
        );

        $kernel = $this->kernel();
        $response = $kernel->run(new ServerRequest('GET', '/api/framework/health'));

        self::assertSame(401, $response->getStatusCode());
        self::assertTrue($kernel->container()->has(MiddlewareStack::class));
    }

    public function testInternalHealthRejectsExternalAdminThroughStandardAuthorization(): void
    {
        $this->writeConfigFile(
            'Api.yaml',
            "module: api\nconfig:\n  security:\n    static_bearer:\n      enabled: true\n      token: secret-token\n      scopes:\n        - api:admin\n  framework:\n    health:\n      access: internal_only\n",
        );

        $request = (new ServerRequest('GET', '/api/framework/health'))
            ->withHeader('Authorization', 'Bearer secret-token');
        $kernel = $this->kernel();
        $response = $kernel->run($request);

        self::assertSame(403, $response->getStatusCode());
        self::assertTrue($kernel->container()->has(MiddlewareStack::class));
    }

    public function testOldDefaultHealthUrlDoesNotMatchAfterCustomConfiguration(): void
    {
        $this->writeConfigFile(
            'Api.yaml',
            "module: api\nconfig:\n  prefix: /internal\n  framework:\n    health:\n      route: /status\n",
        );

        $kernel = $this->kernel();
        $response = $kernel->run(new ServerRequest('GET', '/api/framework/health'));

        self::assertSame(404, $response->getStatusCode());
        self::assertTrue($kernel->container()->has(MiddlewareStack::class));
    }

    public function testProductionHealthRespectsCustomPrefixAndRouteWithWarmCache(): void
    {
        $this->writeConfigFile(
            'Api.yaml',
            "module: api\nconfig:\n  prefix: /internal\n  framework:\n    health:\n      route: /status\n",
        );
        $this->warmHttpConfigCache();
        $kernel = $this->kernelProduction();

        $response = $kernel->run(new ServerRequest('GET', '/internal/status'));

        self::assertSame(200, $response->getStatusCode());
        self::assertTrue($kernel->container()->has(MiddlewareStack::class));
        self::assertTrue($kernel->container()->has(ApiConfig::class));
    }

    public function testProductionOldDefaultHealthUrlDoesNotMatchAfterCustomConfiguration(): void
    {
        $this->writeConfigFile(
            'Api.yaml',
            "module: api\nconfig:\n  prefix: /internal\n  framework:\n    health:\n      route: /status\n",
        );
        $this->warmHttpConfigCache();
        $kernel = $this->kernelProduction();

        $response = $kernel->run(new ServerRequest('GET', '/api/framework/health'));

        self::assertSame(404, $response->getStatusCode());
        self::assertTrue($kernel->container()->has(MiddlewareStack::class));
    }

    private function kernel(): Kernel
    {
        $context = new ApplicationContext(
            Environment::Testing,
            new Path($this->root),
            DebugMode::disabled(),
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

    private function kernelProduction(): Kernel
    {
        $context = new ApplicationContext(
            Environment::Production,
            new Path(
                $this->root,
                $this->root . DIRECTORY_SEPARATOR . 'public',
            ),
            DebugMode::disabled(),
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

        foreach ([
            'Config.yaml',
            'App.yaml',
            'Api.yaml',
            'Commands.yaml',
        ] as $file) {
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

        $this->writeConfigFile(
            'Routing.php',
            "<?php\n\ndeclare(strict_types=1);\n\nuse Lemonade\\Framework\\Routing\\Router;\n\nreturn static function (Router \$router): void {\n};\n",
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

final class TestAppApiEndpointProvider implements ApiEndpointProviderInterface
{
    public function register(ApiEndpointRegistry $registry): void
    {
        $registry->get(
            path: '/app/ping',
            controllerAction: ControllerAction::for(AppPingController::class, 'show'),
            name: 'app.ping',
            summary: 'App ping',
            description: 'App ping endpoint',
            access: ApiAccess::Public,
            metadata: new ApiEndpointMetadata(
                tags: ['App'],
            ),
        );
    }
}

final class TestFailingApiEndpointProvider implements ApiEndpointProviderInterface
{
    public function register(ApiEndpointRegistry $registry): void
    {
        $registry->get(
            path: '/app/failure',
            controllerAction: ControllerAction::for(FailingApiController::class, 'show'),
            name: 'app.failure',
            summary: 'App failure',
            description: 'Throws an unexpected exception',
            access: ApiAccess::Public,
        );
    }
}

final class TestInternalApiEndpointProvider implements ApiEndpointProviderInterface
{
    public function register(ApiEndpointRegistry $registry): void
    {
        $registry->get(
            path: '/app/internal',
            controllerAction: ControllerAction::for(AppInternalController::class, 'show'),
            name: 'app.internal',
            summary: 'Internal app endpoint',
            description: 'Accessible only to an authenticated internal identity',
            access: ApiAccess::InternalOnly,
            metadata: new ApiEndpointMetadata(
                tags: ['App'],
                scopes: ['internal:read'],
            ),
        );
    }
}

final class TestParameterizedProtectedApiEndpointProvider implements ApiEndpointProviderInterface
{
    public function register(ApiEndpointRegistry $registry): void
    {
        $registry->get(
            path: '/app/users/{id}',
            controllerAction: ControllerAction::for(ParameterizedProtectedApiController::class, 'show'),
            name: 'app.users.show',
            summary: 'App user',
            description: 'Returns one protected application user',
            access: ApiAccess::Protected,
            metadata: new ApiEndpointMetadata(
                tags: ['App'],
                scopes: ['users:read'],
            ),
        );
    }
}

final class TestInternalAuthenticatorProvider implements ServiceProviderInterface
{
    public function register(ContainerBuilderInterface $container): void
    {
        $container->singleton(ApiAuthenticatorInterface::class, TestInternalApiAuthenticator::class);
    }
}

final class TestInternalApiAuthenticator implements ApiAuthenticatorInterface
{
    public function authenticate(ServerRequestInterface $request): ?ApiIdentity
    {
        return match ($request->getHeaderLine('Authorization')) {
            'Bearer external-admin' => new ApiIdentity(
                id: 'external-admin',
                type: 'service',
                scopes: ['api:admin'],
            ),
            'Bearer internal-service' => new ApiIdentity(
                id: 'internal-service',
                type: 'service',
                scopes: ['internal:read'],
                trust: ApiIdentityTrust::Internal,
            ),
            default => null,
        };
    }
}

final class TestInvalidApiEndpointProvider
{
}

final class AppPingController
{
    public function show(): void
    {
    }
}

final class AppInternalController
{
    public function show(): void
    {
    }
}

final class ParameterizedProtectedApiController
{
    public static bool $invoked = false;

    public function show(string $id): string
    {
        self::$invoked = true;

        return $id;
    }
}

final class FailingApiController
{
    public function show(): never
    {
        throw new \RuntimeException('Controller failure detail.');
    }
}

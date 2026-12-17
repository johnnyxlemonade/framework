<?php

declare(strict_types=1);

namespace Lemonade\Framework\Tests\Unit\Api\Documentation;

use Composer\InstalledVersions;
use Lemonade\Framework\Api\Config\ApiConfig;
use Lemonade\Framework\Api\Config\ApiEndpointConfig;
use Lemonade\Framework\Api\Config\ApiSecurityConfig;
use Lemonade\Framework\Api\Config\FrameworkApiConfig;
use Lemonade\Framework\Api\Config\StaticBearerConfig;
use Lemonade\Framework\Api\Documentation\OpenApiGenerator;
use Lemonade\Framework\Api\Endpoint\ApiAccess;
use Lemonade\Framework\Api\Endpoint\ApiEndpointMetadata;
use Lemonade\Framework\Api\Endpoint\ApiEndpointRegistry;
use Lemonade\Framework\Core\Config\AppConfig;
use Lemonade\Framework\Core\FrameworkInfo;
use Lemonade\Framework\Routing\ControllerAction;
use PHPUnit\Framework\TestCase;

final class OpenApiGeneratorTest extends TestCase
{
    public function testPublicEndpointHasNoSecurityAndProtectedHasBearerAuth(): void
    {
        $registry = new ApiEndpointRegistry();
        $registry->get(
            path: '/framework/health',
            controllerAction: ControllerAction::for('HealthController', 'show'),
            name: 'framework.health',
            summary: 'Health',
            description: 'Health endpoint',
            access: ApiAccess::Public,
            metadata: new ApiEndpointMetadata(
                tags: ['Framework'],
            ),
        );
        $registry->get(
            path: '/framework/openapi.json',
            controllerAction: ControllerAction::for('OpenApiController', 'show'),
            name: 'framework.openapi',
            summary: 'OpenAPI',
            description: 'OpenAPI endpoint',
            access: ApiAccess::Protected,
            metadata: new ApiEndpointMetadata(
                tags: ['Framework'],
                scopes: ['openapi:read'],
                parameters: [[
                    'name' => 'id',
                    'in' => 'query',
                    'required' => false,
                    'schema' => ['type' => 'string'],
                ]],
                requestBodySchema: ['type' => 'object'],
                responseSchema: ['type' => 'object', 'properties' => ['ok' => ['type' => 'boolean']]],
                successStatusCodes: [201],
            ),
        );
        $registry->get(
            path: '/framework/docs',
            controllerAction: ControllerAction::for('DocsController', 'show'),
            name: 'framework.docs',
            summary: 'Docs',
            description: 'Docs endpoint',
            access: ApiAccess::Protected,
            metadata: new ApiEndpointMetadata(
                tags: ['Framework'],
                scopes: ['openapi:read'],
                responseContentType: 'text/html; charset=utf-8',
            ),
        );
        $registry->get(
            path: '/internal/status',
            controllerAction: ControllerAction::for('InternalStatusController', 'show'),
            name: 'internal.status',
            summary: 'Internal status',
            description: 'Internal status endpoint',
            access: ApiAccess::InternalOnly,
            metadata: new ApiEndpointMetadata(
                tags: ['Internal'],
                scopes: ['internal:read'],
            ),
        );

        $document = (new OpenApiGenerator(
            $registry,
            new ApiConfig(
                enabled: true,
                prefix: '/api',
                endpointProviders: [],
                security: new ApiSecurityConfig(new StaticBearerConfig('token', ['api:admin'])),
                framework: new FrameworkApiConfig(
                    enabled: true,
                    health: new ApiEndpointConfig(true, '/framework/health', ApiAccess::Public),
                    openapi: new ApiEndpointConfig(true, '/framework/openapi.json', ApiAccess::Protected, ['openapi:read']),
                    docs: new ApiEndpointConfig(false, '/framework/docs', ApiAccess::Protected, ['openapi:read']),
                ),
            ),
            new AppConfig(null, 'https://example.test', '', '', 'testing', false, '', '', ''),
            new FrameworkInfo(),
        ))->generate();

        self::assertSame('3.1.0', $document['openapi']);
        $info = $document['info'] ?? null;
        self::assertIsArray($info);
        self::assertSame('Lemonade Framework API', $info['title'] ?? null);
        self::assertSame(
            InstalledVersions::getPrettyVersion('johnnyxlemonade/framework'),
            $info['version'] ?? null,
        );
        $servers = $document['servers'] ?? null;
        self::assertIsArray($servers);
        $firstServer = $servers[0] ?? null;
        self::assertIsArray($firstServer);
        self::assertSame('https://example.test/api', $firstServer['url'] ?? null);

        $paths = $document['paths'] ?? null;
        self::assertIsArray($paths);
        self::assertArrayHasKey('/framework/health', $paths);
        self::assertArrayHasKey('/framework/openapi.json', $paths);
        self::assertArrayHasKey('/framework/docs', $paths);
        self::assertArrayHasKey('/internal/status', $paths);
        self::assertArrayNotHasKey('/api/framework/health', $paths);

        $healthPath = $paths['/framework/health'] ?? null;
        self::assertIsArray($healthPath);
        $healthGet = $healthPath['get'] ?? null;
        self::assertIsArray($healthGet);
        self::assertArrayNotHasKey('security', $healthGet);

        $openapiPath = $paths['/framework/openapi.json'] ?? null;
        self::assertIsArray($openapiPath);
        $openapiGet = $openapiPath['get'] ?? null;
        self::assertIsArray($openapiGet);
        self::assertSame([['BearerAuth' => ['openapi:read']]], $openapiGet['security'] ?? null);
        $parameters = $openapiGet['parameters'] ?? null;
        self::assertIsArray($parameters);
        $firstParameter = $parameters[0] ?? null;
        self::assertIsArray($firstParameter);
        self::assertSame('id', $firstParameter['name'] ?? null);
        $responses = $openapiGet['responses'] ?? null;
        self::assertIsArray($responses);
        self::assertArrayHasKey('201', $responses);
        self::assertArrayHasKey('401', $responses);
        self::assertArrayHasKey('403', $responses);
        self::assertArrayHasKey('404', $responses);

        $docsPath = $paths['/framework/docs'] ?? null;
        self::assertIsArray($docsPath);
        $docsGet = $docsPath['get'] ?? null;
        self::assertIsArray($docsGet);
        self::assertSame([['BearerAuth' => ['openapi:read']]], $docsGet['security'] ?? null);
        $docsResponses = $docsGet['responses'] ?? null;
        self::assertIsArray($docsResponses);
        $docs200 = $docsResponses['200'] ?? null;
        self::assertIsArray($docs200);
        $docs200Content = $docs200['content'] ?? null;
        self::assertIsArray($docs200Content);
        self::assertArrayHasKey('text/html; charset=utf-8', $docs200Content);
        $docsHtmlContent = $docs200Content['text/html; charset=utf-8'] ?? null;
        self::assertIsArray($docsHtmlContent);
        $docsHtmlSchema = $docsHtmlContent['schema'] ?? null;
        self::assertIsArray($docsHtmlSchema);
        self::assertSame('object', $docsHtmlSchema['type'] ?? null);

        $internalPath = $paths['/internal/status'] ?? null;
        self::assertIsArray($internalPath);
        $internalGet = $internalPath['get'] ?? null;
        self::assertIsArray($internalGet);
        self::assertSame([['BearerAuth' => ['internal:read']]], $internalGet['security'] ?? null);
        self::assertSame(ApiAccess::InternalOnly->value, $internalGet['x-lemonade-access'] ?? null);
        self::assertArrayNotHasKey('x-lemonade-access', $openapiGet);
    }
}

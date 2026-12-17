# Lemonade Framework

[![Tests](https://img.shields.io/github/actions/workflow/status/johnnyxlemonade/framework/phpunit.yml?branch=main&label=Tests&logo=githubactions&logoColor=white&labelColor=0f766e)](https://github.com/johnnyxlemonade/framework/actions/workflows/phpunit.yml)
[![PHP 8.3–8.6](https://img.shields.io/badge/PHP-8.3%20%7C%208.4%20%7C%208.5%20%7C%208.6-777BB4?logo=php&logoColor=white)](#requirements)
[![PHPStan](https://img.shields.io/github/actions/workflow/status/johnnyxlemonade/framework/phpstan.yml?branch=main&label=PHPStan&logo=php&logoColor=white&labelColor=5b4baf)](https://github.com/johnnyxlemonade/framework/actions/workflows/phpstan.yml)
[![License](https://img.shields.io/badge/license-Apache--2.0-green.svg)](LICENSE)

**Website:** [lemonadeframework.cz](https://lemonadeframework.cz/)

Lemonade Framework is a modular PHP 8.3+ application framework for maintainable web applications, administration systems, CMS projects and integration-oriented services.

It combines a PSR-based HTTP runtime, a PSR-11 compatible service container, provider-based bootstrap, routing, a CLI kernel and reusable infrastructure for long-lived application development.

It is an application framework rather than a micro-framework layer. Its architecture keeps application flow explicit: a request enters the kernel, configuration is loaded, services are registered through providers, middleware is executed, the router resolves a controller action and the result is normalized into a PSR response.

The framework is intended for projects where predictable control flow and maintainable composition matter: internal tools, administration systems, CMS applications, backend integrations, cron-driven workflows and legacy-friendly modernization projects.

## Status

The current stable release is `2.0.1`, with `2.0.2` in preparation. Public APIs follow semantic versioning.

## Design Goals

Lemonade Framework favors visible application flow over hidden lifecycle magic.

The framework focuses on:

- explicit service registration through providers
- PSR-compatible HTTP primitives
- predictable synchronous request lifecycle
- shared HTTP and CLI composition model
- conservative dependency injection
- pragmatic controller ergonomics
- modular infrastructure services composed through providers
- CLI and cron-friendly execution
- strict typing and static-analysis-friendly APIs

## Runtime Model

Lemonade Framework is designed for the traditional synchronous PHP runtime model:

- PHP-FPM
- Apache mod_php
- built-in PHP development server
- standard CLI execution
- cron jobs

It is not designed as a long-running worker framework. Environments such as Swoole or RoadRunner require stricter control over shared state, request-scoped services and service lifetimes.

An HTTP request is expected to run in an isolated PHP request lifecycle.

## Installation

```bash
composer require johnnyxlemonade/framework:^2.0
```

For local framework development:

```bash
composer install
```

## Requirements

Required platform requirements:

- PHP `>= 8.3`
- `ext-fileinfo`
- `ext-mbstring`
- `ext-xmlwriter`

Official support covers PHP 8.3, 8.4, 8.5 and 8.6. The syntax and runtime target is PHP 8.3: new framework source and generated PHP source must remain PHP 8.3 compatible, even when development or CI runs on a newer supported PHP version. Framework source does not use PHP 8.4+ syntax.

Composer installs the required PSR and Nyholm packages automatically.
The framework registers no automatic Composer lifecycle scripts. Installation and autoload
generation do not run framework-owned setup code; operational setup uses explicit CLI commands.

Optional dependencies depend on selected modules and integrations:

- `ext-gd` for image upload re-encoding
- `ext-pdo` for the PDO database driver
- `ext-mysqli` for the MySQLi database driver
- `ext-odbc` for the ODBC database driver
- `ext-curl` for selected HTTP client implementations using cURL transport
- `guzzlehttp/guzzle` for the built-in Guzzle PSR-18 HTTP client provider
- `symfony/http-client` for the built-in Symfony PSR-18 HTTP client provider
- `php-http/curl-client` for the built-in PHP-HTTP cURL PSR-18 client provider
- `php-http/discovery` for automatic PSR-18 HTTP client discovery

## What the Framework Provides

The framework source is organized into focused modules under `src/`. Applications compose them through service providers, so configured services remain the integration boundary instead of manually wired framework internals.

### Runtime, HTTP and Routing

- `Core` — application context, HTTP and CLI kernels, provider bootstrap, controller dispatch and response normalization; each HTTP run uses an isolated Request scope
- `Http` — PSR-7 request and response handling, PSR-15 middleware pipeline, response emitting, `HttpStatus` enum and Nyholm PSR-17 integration
- HTTP middleware for errors, CORS, `OPTIONS`, HTML minification and response headers
- `Routing` — explicit controller actions, normalized route paths, route collections, named routes and URL generation, route groups and localized routes
- `Api` — configurable endpoint registry, health endpoint, OpenAPI and HTML documentation, Problem Details responses, and bearer-token scope authorization

### Container, Providers and Configuration

- `Container` — PSR-11 runtime resolution with a separate frozen definition builder; transient, singleton and scoped lifetimes; aliases, decorators, contextual bindings and conservative autowiring
- `ServiceProviderInterface` — explicit registration and composition of framework, application and integration services, with bootstrap-safe provider constructor DI and dependency ordering
- `Config` — YAML application configuration mapped to typed definitions and runtime DTOs, environment values and production config caching
- package extension points for application providers, API endpoint providers, event listeners, sitemap providers, views and components

### CLI and Operations

- `Cli` and `bin/lemonade` — lazy command definitions, command registry and a CLI kernel; a selected command runs in its own Command scope with `CommandContext`, `CommandInput` and `CommandOutput`
- command-driven operations such as migrations, queue installation and workers, and sitemap generation; suitable for cron-driven tasks
- `Discovery` — configurable `robots.txt`, sitemap and sitemap-index generation

### Data, State and Integration

- `Database` — PDO, MySQLi and ODBC drivers, schema tools, migrations and explicit migration-directory discovery; no ORM is required
- `Cache` — PSR-6 cache pools with file, array and null stores
- `Filesystem` and `Session` — storage and session services
- `Event` — scoped event dispatch with immutable listener definitions, class listeners and priorities
- `Queue` — synchronous and database-backed transports, message serialization, delayed jobs and worker commands; class-string handlers run in isolated Job scopes
- optional PSR-18 HTTP client providers for Guzzle, Symfony HTTP Client and PHP-HTTP cURL transport

### Application Building Blocks

- `Localization` and `Validation` — file-backed translation catalogs, locale-aware routing support and validation rules
- `Security` — CSRF token management, middleware and view helpers
- `Upload` — profile-based file and image uploads, MIME and dimension validation, storage, and optional GD re-encoding
- `View` and `Component` — view resources and helpers plus reusable pagination, breadcrumb and metadata components
- `Logging`, `Debug` and `Observability` — PSR-3 logging and opt-in HTTP/SQL diagnostics

### Support Utilities

- `Lemonade\Framework\Support\Slug\Slugger` — a URLify-inspired best-effort ASCII slug generator with curated transliteration maps; it is intended for URL slugs, not as a general Unicode transliterator
- environment and base-URL helpers, escaping and formatting helpers, clock abstractions and XML stream writing

## Basic Usage

### HTTP entrypoint

A typical HTTP entrypoint creates an application context, creates the kernel and lets the kernel handle the current request.

```php
<?php

use Lemonade\Framework\Core\Context\ApplicationContextFactory;
use Lemonade\Framework\Core\KernelFactory;

require __DIR__ . '/../vendor/autoload.php';

$context = (new ApplicationContextFactory())->fromGlobals(
    dirname(__DIR__),
);

$kernel = (new KernelFactory())->create($context);
$kernel->handle();
```

### Routes

Routes are usually defined in `app/Config/Routing.php`.

```php
<?php

use Lemonade\Framework\Routing\Router;
use Lemonade\Framework\Routing\ControllerAction;

return static function (Router $router): void {
    $router->getNamed('home', '/', ControllerAction::for(HomeController::class, 'index'));

    $router
        ->get('/articles/{id}', ControllerAction::for(ArticleController::class, 'detail'))
        ->name('article.detail');
};
```

### Controller

New controllers are plain `final` classes with explicit constructor dependencies. The
framework resolves them in the active Request scope, and action methods must be `public`.

```php
<?php

namespace App\Controllers;

final class HomeController
{
    public function __construct(
        private readonly HomePage $homePage,
    ) {}

    public function index(): string
    {
        return $this->homePage->render();
    }
}
```

Controller actions may return a PSR response directly. Scalar, stringable and `null` return values are normalized into HTML responses.

Controllers use constructor injection for services and action arguments for request and route
data. See the [controller documentation](docs/controllers.md).

### Service Provider

Application services are registered through providers.

New providers register definitions through `ServiceProviderInterface::register()`. Providers that need
runtime initialization additionally implement `BootableServiceProviderInterface` for `boot()`. See [service provider documentation](docs/service-providers.md).

```php
<?php

namespace App\Providers;

use App\Services\InvoiceImportRegistry;
use Lemonade\Framework\Container\ContainerBuilderInterface;
use Lemonade\Framework\Core\ServiceProviderInterface;

final class AppServiceProvider implements ServiceProviderInterface
{
    public function register(ContainerBuilderInterface $builder): void
    {
        $builder->singleton(InvoiceImportRegistry::class, InvoiceImportRegistry::class);
    }
}
```

Application providers are configured in `app/Config/Providers.yaml`.

```yaml
module: providers
config:
  providers:
    - App\Providers\AppServiceProvider
```

### Configuration

Application config uses YAML as the primary app-level format, but the framework still loads typed config definitions internally.

Applications that need configuration declare shared and entrypoint-specific files in the optional
`app/Config/Config.yaml` manifest. Applications without a manifest use framework defaults:

```yaml
shared:
  - App
  - Providers
  - Api
http:
  - HtmlMinify
cli:
  - Commands
```

The `shared`, `http`, and `cli` sections are independently optional. Declared files must exist;
unknown manifest keys and invalid section types fail bootstrap explicitly.

Each YAML file is only an input adapter. It is mapped to a concrete `*ConfigDefinition` class, then resolved through the existing typed resolvers and runtime DTOs. YAML is not the internal core config model.

```yaml
module: api
config:
  enabled: true
  prefix: /api
  framework:
    docs:
      enabled: true
```

Environment-backed values use explicit YAML directives:

```yaml
module: app
config:
  base_url:
    $env: APP_BASE_URL
    type: string
    default: http://localhost
```

If an application needs a custom config definition that is not covered by the built-in registry, `app/Config/ConfigMap.php` can be used as an advanced extension point to map YAML file aliases to `ConfigDefinitionInterface` classes. This is not part of the primary happy-path application setup.

In production, application config definitions are compiled automatically into entrypoint-specific generated PHP cache files under `storage/cache/framework/config/`. Development and testing load YAML or explicit PHP sources returning `ConfigDefinitionInterface` directly; raw PHP arrays are not supported. See [docs/configuration.md](docs/configuration.md) for cache lifecycle, invalidation, and deployment workflow details.

### CLI Command

CLI commands implement `CommandInterface` and are configured in `app/Config/Commands.yaml`.

```php
<?php

namespace App\Console;

use Lemonade\Framework\Cli\CommandInterface;

final class ImportProductsCommand implements CommandInterface
{
    public function name(): string
    {
        return 'products:import';
    }

    public function description(): string
    {
        return 'Import products from the configured source.';
    }

    /**
     * @param list<string> $args
     */
    public function run(array $args): int
    {
        // ...

        return 0;
    }
}
```

```yaml
module: commands
config:
  commands:
    - name: products:import
      class: App\Console\ImportProductsCommand
      description: Import products from the configured source.
```

Run commands through:

```bash
vendor/bin/lemonade
vendor/bin/lemonade list
vendor/bin/lemonade products:import
```

## Documentation

Detailed documentation lives in [docs/index.md](docs/index.md).

For lifecycle details, see [HTTP flow](docs/http-flow.md), [CLI flow](docs/cli-flow.md), [service container](docs/service-container.md), [service providers](docs/service-providers.md), [database migrations](docs/database.md#migrations) and [infrastructure modules](docs/infrastructure.md).

## Testing

The framework uses complementary testing techniques:

- **Property-based testing (Eris)** generates varied input datasets and verifies invariants across a broader input space than example-based tests alone.
- **Mutation testing (Infection)** applies small changes to production code and checks whether the test suite detects the resulting behavioral changes. Manual local suites cover the routing core, container invariants and the `Slugger` utility.

Run the standard quality suite with:

```bash
composer qa
```

Property-based tests can also run separately:

```bash
composer test:property
```

Run routing mutation tests with:

```bash
composer test:mutation:routing
```

Run container mutation tests, including tagged-service collection invariants, with:

```bash
composer test:mutation:container
```

Run manual Slugger mutation tests with Xdebug coverage enabled:

```bash
composer test:mutation:slugger
```

Regenerate local API documentation with Doctum:

```bash
composer docs:api
```

## Code Quality

The project is designed to be static-analysis friendly.

Development scripts:

```bash
composer lint
composer stan
composer stan:ci
composer cs:check
composer cs:fix
composer qa
composer check
```

`composer check` runs full validation including Composer validation, platform checks, syntax linting, coding standards, PHPStan and tests.

## Development Server

The framework package does not provide a standalone HTTP application entrypoint or public scaffold. Run its HTTP runtime through a consuming application's own public entrypoint and document root.

## License

Licensed under the Apache License, Version 2.0. See `LICENSE` for details.

Third-party components retain their respective licenses. See `NOTICE` for attribution and license details.

## HTTP diagnostics and optional Profiler

HTTP diagnostics default to disabled in every environment. Load `HttpDiagnostics` through
`Config.yaml` and explicitly set `http_diagnostics.enabled` to expose only
`X-Lemonade-Time-Ms`, `X-Lemonade-PHP-Peak-Bytes`, `X-Lemonade-SQL-Count` and
`X-Lemonade-SQL-Time-Ms`. The response body and other headers remain unchanged.

For local request history, sanitized SQL details, rendering intervals and an automatic HTML
toolbar, install the separate `johnnyxlemonade/profiler` development package and append
`Lemonade\Profiler\ProfilerServiceProvider` to the standard `Providers.yaml`. Keep `Providers`
in the configuration manifest; no additional PHP registration is needed. The Profiler itself
runs only in development. Omit its YAML entry when the package is absent.

See [HTTP diagnostics](docs/http-diagnostics-foundation.md) for measurement boundaries,
provider activation and migration from the removed Benchmark API.

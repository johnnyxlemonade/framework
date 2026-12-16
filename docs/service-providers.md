# Service Providers

Service providers are the main composition mechanism for framework and application services.

## Provider lifecycle

New providers should separate service definitions from runtime side effects.
`ServiceProviderInterface::register()` receives `ContainerBuilderInterface` and should only
declare bindings and tags. It must not resolve runtime services through that contract.
`scoped()` is a builder operation; scope creation itself belongs to
`ScopeFactoryInterface::beginScope()` at the runtime boundary.

```php
use Lemonade\Framework\Container\ContainerBuilderInterface;
use Lemonade\Framework\Core\ServiceProviderInterface;

final class BillingProvider implements ServiceProviderInterface
{
    public function register(ContainerBuilderInterface $builder): void
    {
        $builder->singleton(InvoiceImportRegistry::class, InvoiceImportRegistry::class);
    }
}
```

Providers that need a fully registered runtime container implement
`BootableServiceProviderInterface`. Their `boot()` method runs after all core, framework and
application providers have registered, in provider declaration order. Use it for routes, commands,
migrations, listeners and other runtime registry side effects.

```php
use Lemonade\Framework\Container\ContainerInterface;
use Lemonade\Framework\Core\BootableServiceProviderInterface;

final class BillingRoutesProvider implements BootableServiceProviderInterface
{
    public function boot(ContainerInterface $container): void
    {
        $container->get(BillingRouteRegistry::class)->registerRoutes();
    }
}
```

`DefinitionServiceProviderInterface` remains a transitional compatibility contract for existing
providers. New providers use `ServiceProviderInterface`; both registration contracts receive the
same builder-only API. New code keeps `register()` definition-only and moves runtime side effects to
`boot()`.

At bootstrap, `ApplicationBootstrapper` creates one internal `ProviderLifecyclePlan`. It contains
the early core providers, the HTTP or CLI entrypoint provider, configured framework providers and
application providers. Its complete dependency graph is validated and stably ordered before any
provider registers. Definitions then register through the builder, the builder freezes, and only
then do optional `boot(ContainerInterface $container)` hooks run. A boot hook is runtime-only and
cannot change container definitions.

A failed bootstrap is final for that runtime instance. The lifecycle preserves and rethrows the
original exception on every later bootstrap attempt without repeating completed provider or route
side effects. It does not roll providers back and does not retry them; create a new framework runtime
after correcting the failure. A successful bootstrap remains idempotent. Exceptions raised later by
ordinary HTTP controllers, middleware or CLI commands are request or command failures and do not
change this bootstrap state.

## Provider dependencies

A provider can implement `DependentServiceProviderInterface` to declare provider classes that must
run first. Dependencies are sorted before either `register()` or `boot()` runs. The sorter preserves
the configured order for providers that are otherwise independent, and boot uses the same resolved
order as registration.

```php
use Lemonade\Framework\Core\DependentServiceProviderInterface;

final class BillingRoutesProvider implements DependentServiceProviderInterface
{
    /** @return list<class-string> */
    public static function requires(): array
    {
        return [BillingProvider::class];
    }
}
```

Every dependency must be a supported provider class and must be included in the same configured
provider list. Missing, invalid and cyclic dependencies fail during bootstrap with a descriptive
exception. Provider priorities and automatic discovery are intentionally not part of this model.

A service provider implements `ServiceProviderInterface` and receives the builder through its
`register()` method. Inside that method it can register transient bindings, singleton bindings,
factories, concrete objects or string service IDs. A string service ID is an ordinary binding
identifier, not a service alias; explicit aliases use `ContainerBuilderInterface::alias()`.

## Provider example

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

## Application provider configuration

Application providers are configured through:

```text
app/Config/Providers.yaml
```

```yaml
module: providers
config:
  providers:
    - App\Providers\AppServiceProvider
```

This YAML payload is mapped into `ProvidersConfigDefinition`, and the existing typed resolver pipeline still produces the runtime `ProvidersConfig` object used during bootstrap.

## Bootstrap order

Framework providers are resolved from `FrameworkConfigDefinition`. Application providers are resolved from `ProvidersConfigDefinition`.

During bootstrap, the kernel registers core providers first, then the HTTP or CLI entrypoint
provider, common framework providers and finally application providers. This allows application
code to extend or override services after the framework services have been registered.

Application providers register during requestless bootstrap. `Kernel::run($request)` creates the
request scope only after configuration loading and binds the exact `ServerRequestInterface` only in
that scope for middleware and dispatch. Providers must therefore not read or retain a current
request during `register()` or `boot()`; request-dependent work belongs in a scoped runtime service.
Calling `Kernel::bootstrap()` directly remains requestless and does not create an HTTP request.

### Provider constructor dependencies

Configured framework and application provider class strings may use constructor dependencies, but
only for bootstrap-safe root services that were explicitly bound before configured providers are
created. This makes value and configuration services available without allowing a provider to
resolve arbitrary runtime services.

Provider constructors cannot receive a container, a container builder, a scope, request values, or
the Command/Job scope-local values (`CommandContext`, `CommandInput`, `CommandOutput`, `JobContext`,
`QueuedMessage`). They also cannot depend on a service registered by the same provider or
by another provider in the same registration batch, because provider construction happens before
that batch is registered. A constructor dependency that is not already explicitly bound, or is
scope-local, fails during bootstrap with a clear exception.

`register()` and `boot()` remain requestless. The static provider dependency graph still orders
provider registration and booting; it does not make another provider's services available to a
constructor.

Core bootstrap providers are constructed from root-safe services only. The same rule applies to
application and integration providers: constructor injection is for explicitly bound bootstrap
values, configuration and other root-safe services, never for runtime or scope-local state.

### Breaking migration: request-aware providers

Older framework versions exposed the current `ServerRequestInterface` as a root-container binding
before application providers registered. That pattern has been removed: a request-specific value in
the root container can leak into a singleton or a later request. It is a breaking change for a
provider that called `isBound(ServerRequestInterface::class)` or `get(ServerRequestInterface::class)`
during `register()` or `boot()`.

Do not restore this pattern. Move request-dependent decisions to runtime middleware, a scoped
service, or a controller. `ServerRequestInterface` is available only from the active `Request`
scope; provider registration and boot remain requestless composition phases.

## Translation resources

Providers may contribute file translation resources without copying them into the application
`Language/` directory. A bootable provider registers a resource root with
`TranslationResourceRegistry` during its `boot()` method. Each resource uses the conventional
`<locale>/<group>.php` layout.

```php
use Lemonade\Framework\Container\ContainerInterface;
use Lemonade\Framework\Core\BootableServiceProviderInterface;
use Lemonade\Framework\Localization\TranslationResourceRegistry;

final class ExampleServiceProvider implements BootableServiceProviderInterface
{
    public function boot(ContainerInterface $container): void
    {
        $translationResources = $container->get(TranslationResourceRegistry::class);
        $translationResources->register(__DIR__ . '/Resources/lang');
    }
}
```

Catalogs are merged with this exact precedence:

```text
framework translations
→ provider resources in registration order
→ application translations
```

For a conflicting translation key, the last registered provider resource wins. Application
translations always provide the final override. Merging happens per translation key, not by
replacing an entire group, so unrelated keys from earlier resources remain available.
The catalog loads each locale lazily and reuses requested groups for subsequent lookups within the same instance.

The resource root must exist and be a directory. Equivalent paths, including paths with a trailing
slash or a symlink to the same directory, are canonicalized and registered only once.

Resources are a bootstrap-time contribution: register them during provider boot before the
translator is first used. Once a translator reads a catalog, further resource registration is
rejected to avoid inconsistent cached catalogs. Enabling, disabling, installing, or removing a
provider therefore takes effect on the next application bootstrap; a provider absent from bootstrap
does not contribute translations.

`TranslatorInterface::all()` exposes the merged server-side catalog. Consumers may later build an
explicit export mechanism on top of it, but the framework does not automatically publish server
translations to clients.

This is a provider contribution: registering a provider makes its translations available to
`TranslatorInterface` automatically.

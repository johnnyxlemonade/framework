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

use Lemonade\Framework\Cache\CacheServiceProvider;
use Lemonade\Framework\Cli\ConsoleServiceProvider;
use Lemonade\Framework\Container\ContainerInterface;
use Lemonade\Framework\Core\Config\AppConfigDefinition;
use Lemonade\Framework\Core\Config\ConfigLoader;
use Lemonade\Framework\Core\Config\FrameworkConfig;
use Lemonade\Framework\Core\Config\ProvidersConfig;
use Lemonade\Framework\Core\Context\ApplicationContext;
use Lemonade\Framework\Core\Logging\LoggingServiceProvider;
use Lemonade\Framework\Filesystem\FilesystemServiceProvider;
use Lemonade\Framework\Http\HttpServiceProvider;
use Lemonade\Framework\Http\Request\RequestContextResolver;
use Lemonade\Framework\Observability\Http\HttpCheckpoint;
use Lemonade\Framework\Observability\Http\Internal\HttpInstrumentation;
use Throwable;

/**
 * Coordinates the shared root-container bootstrap for application entrypoints.
 *
 * Configuration is deliberately loaded separately from the complete bootstrap:
 * the HTTP kernel needs its configuration before creating the request scope and
 * evaluating the health fast-path.
 *
 * @internal
 */
final class ApplicationBootstrapper
{
    /** @var array<string, true> */
    private array $loadedConfigurations = [];

    private bool $booted = false;

    private ?Throwable $failure = null;

    /**
     * Shares the root bootstrap services and the HTTP boundary without starting a request.
     */
    public function __construct(
        private readonly ApplicationContext $context,
        private readonly ContainerInterface $container,
        private readonly Framework $framework,
        private readonly HttpInstrumentation $diagnostics,
    ) {
    }

    /**
     * Loads configuration definitions for one entrypoint at most once.
     */
    public function loadConfiguration(BootstrapEntrypoint $entrypoint): void
    {
        $this->rethrowFailure();

        if (isset($this->loadedConfigurations[$entrypoint->value])) {
            return;
        }

        try {
            (new ConfigLoader())->loadApplication(
                $this->framework,
                $this->context,
                match ($entrypoint) {
                    BootstrapEntrypoint::Http => ConfigLoader::ENTRYPOINT_HTTP,
                    BootstrapEntrypoint::Cli => ConfigLoader::ENTRYPOINT_CLI,
                },
            );

            $this->loadedConfigurations[$entrypoint->value] = true;
            $this->diagnostics->checkpoint(HttpCheckpoint::ConfigurationLoaded);
        } catch (Throwable $exception) {
            $this->fail($exception);
        }
    }

    /**
     * Performs the root-container bootstrap after entrypoint configuration has loaded.
     */
    public function bootstrap(BootstrapEntrypoint $entrypoint): void
    {
        $this->rethrowFailure();

        if ($this->booted) {
            return;
        }

        try {
            if ($entrypoint === BootstrapEntrypoint::Http) {
                $this->diagnostics->checkpoint(HttpCheckpoint::BootstrapStarted);
            }

            $this->loadConfiguration($entrypoint);
            if ($entrypoint === BootstrapEntrypoint::Http) {
                $this->container->get(RequestContextResolver::class);
            }
            $this->applyRuntimeAppConfig();
            $plan = $this->providerPlan($entrypoint);
            $this->framework->registerPlan($plan);
            $this->diagnostics->checkpoint(HttpCheckpoint::ProvidersRegistered);

            $this->framework->bootProviders();
            $this->diagnostics->checkpoint(HttpCheckpoint::ProvidersBooted);

            $this->registerRoutes($entrypoint);
            $this->framework->finalizeRoutes();

            if ($entrypoint === BootstrapEntrypoint::Http) {
                $this->diagnostics->checkpoint(HttpCheckpoint::RoutesRegistered);
            }

            $this->booted = true;
        } catch (Throwable $exception) {
            $this->fail($exception);
        }
    }

    private function applyRuntimeAppConfig(): void
    {
        $this->framework->config(
            AppConfigDefinition::create()
                ->basePath($this->context->basePath())
                ->publicPath($this->context->publicPath())
                ->env($this->context->environment()->value)
                ->debug($this->context->debug())
                ->appPath($this->context->appPath())
                ->configPath($this->context->configPath())
                ->storagePath($this->context->storagePath()),
        );
    }

    private function providerPlan(BootstrapEntrypoint $entrypoint): ProviderLifecyclePlan
    {
        return new ProviderLifecyclePlan([
            new CoreServiceProvider(),
            new FilesystemServiceProvider(),
            new CacheServiceProvider(),
            new LoggingServiceProvider(),
            $this->primaryProvider($entrypoint),
            ...$this->commonFrameworkProviders(),
            ...$this->configuredProviders(),
        ]);
    }

    private function primaryProvider(BootstrapEntrypoint $entrypoint): object
    {
        return match ($entrypoint) {
            BootstrapEntrypoint::Http => new HttpServiceProvider(),
            BootstrapEntrypoint::Cli => new ConsoleServiceProvider(),
        };
    }

    /** @return list<object> */
    private function commonFrameworkProviders(): array
    {
        $providerClasses = $this->container->get(FrameworkConfig::class)->providers;

        return $this->providerInstances($providerClasses);
    }

    /** @return list<object> */
    private function configuredProviders(): array
    {
        $providerClasses = $this->container->get(ProvidersConfig::class)->providers;

        return $this->providerInstances($providerClasses);
    }

    /**
     * @param list<class-string> $providerClasses
     * @return list<object>
     */
    private function providerInstances(array $providerClasses): array
    {
        $providers = [];
        $factory = new ProviderFactory($this->container);

        foreach ($providerClasses as $providerClass) {
            $providers[] = $factory->create($providerClass);
        }

        return $providers;
    }

    private function registerRoutes(BootstrapEntrypoint $entrypoint): void
    {
        $routingConfig = $this->context->configPath('Routing.php');

        if ($entrypoint === BootstrapEntrypoint::Cli && !is_file($routingConfig)) {
            return;
        }

        $this->framework->routesFromFile($routingConfig);
    }

    private function rethrowFailure(): void
    {
        if ($this->failure !== null) {
            throw $this->failure;
        }
    }

    private function fail(Throwable $exception): never
    {
        $this->failure ??= $exception;

        throw $this->failure;
    }

}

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

namespace Lemonade\Framework\Core\Health;

use Lemonade\Framework\Api\Config\ApiConfig;
use Lemonade\Framework\Api\Config\ApiConfigDefinition;
use Lemonade\Framework\Api\Config\ApiConfigResolver;
use Lemonade\Framework\Core\Config\AppConfig;
use Lemonade\Framework\Core\Config\AppConfigDefinition;
use Lemonade\Framework\Core\Config\AppConfigResolver;
use Lemonade\Framework\Core\Config\Definition\ConfigDefinitionInterface;
use Lemonade\Framework\Core\Config\Definition\ConfigDefinitionRegistry;
use Lemonade\Framework\Http\Config\CorsConfig;
use Lemonade\Framework\Http\Config\CorsConfigDefinition;
use Lemonade\Framework\Http\Config\CorsConfigResolver;

final class FrameworkHealthConfigSnapshotLoader
{
    public function __construct(
        private readonly ConfigDefinitionRegistry $definitions,
    ) {
    }

    public function load(): ?FrameworkHealthConfigSnapshot
    {
        $definitions = $this->loadDefinitions();
        if ($definitions === []) {
            return null;
        }

        $apiConfig = $this->resolveApiConfig($definitions);
        $appConfig = $this->resolveAppConfig($definitions);
        if (!$apiConfig instanceof ApiConfig || !$appConfig instanceof AppConfig) {
            return null;
        }

        return new FrameworkHealthConfigSnapshot(
            api: $apiConfig,
            app: $appConfig,
            cors: $this->resolveCorsConfig($definitions),
        );
    }

    /**
     * @return list<ConfigDefinitionInterface>
     */
    private function loadDefinitions(): array
    {
        return [
            ...$this->definitions->entriesFor(ApiConfigDefinition::moduleKey()),
            ...$this->definitions->entriesFor(AppConfigDefinition::moduleKey()),
            ...$this->definitions->entriesFor(CorsConfigDefinition::moduleKey()),
        ];
    }

    /**
     * @param list<ConfigDefinitionInterface> $definitions
     */
    private function resolveApiConfig(array $definitions): ?ApiConfig
    {
        $resolved = $this->filterDefinitions($definitions, ApiConfigDefinition::class);
        if ($resolved === []) {
            return null;
        }

        /** @var list<ApiConfigDefinition> $resolved */
        return (new ApiConfigResolver())->resolve(...$resolved);
    }

    /**
     * @param list<ConfigDefinitionInterface> $definitions
     */
    private function resolveAppConfig(array $definitions): ?AppConfig
    {
        $resolved = $this->filterDefinitions($definitions, AppConfigDefinition::class);
        if ($resolved === []) {
            return null;
        }

        /** @var list<AppConfigDefinition> $resolved */
        return (new AppConfigResolver())->resolve(...$resolved);
    }

    /**
     * @param list<ConfigDefinitionInterface> $definitions
     */
    private function resolveCorsConfig(array $definitions): ?CorsConfig
    {
        $resolved = $this->filterDefinitions($definitions, CorsConfigDefinition::class);
        if ($resolved === []) {
            return null;
        }

        /** @var list<CorsConfigDefinition> $resolved */
        return (new CorsConfigResolver())->resolve(...$resolved);
    }

    /**
     * @template T of ConfigDefinitionInterface
     *
     * @param list<ConfigDefinitionInterface> $definitions
     * @param class-string<T> $definitionClass
     * @return list<T>
     */
    private function filterDefinitions(array $definitions, string $definitionClass): array
    {
        $filtered = array_values(array_filter(
            $definitions,
            static fn(ConfigDefinitionInterface $definition): bool => $definition instanceof $definitionClass,
        ));

        /** @var list<T> $filtered */
        return $filtered;
    }
}

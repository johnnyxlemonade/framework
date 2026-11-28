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

namespace Lemonade\Framework\Core\Config;

use Lemonade\Framework\Core\Config\Definition\ConfigDefinitionInterface;
use Lemonade\Framework\Core\Config\Yaml\YamlDefinitionClassMap;
use Lemonade\Framework\Core\Config\Yaml\YamlDefinitionLoader;
use LogicException;
use RuntimeException;

/**
 * Loads typed configuration definitions from PHP and YAML source files.
 */
final class ConfigFileLoader
{
    private const string CONFIG_MAP_FILE = 'ConfigMap.php';

    /**
     * @var array<string, YamlDefinitionClassMap>
     */
    private array $yamlClassMapsByDirectory = [];

    /**
     * Loads one typed configuration definition from a source file.
     */
    public function load(string $file, ?string $rootKey = null): ConfigDefinitionInterface
    {
        return $this->loadWithMetadata($file, $rootKey)->definition();
    }

    /**
     * Loads one definition together with the environment and source metadata it consumed.
     */
    public function loadWithMetadata(string $file, ?string $rootKey = null): LoadedConfigFile
    {
        if (!is_file($file)) {
            throw new RuntimeException(sprintf('Config file not found: %s', $file));
        }

        $extension = strtolower((string) pathinfo($file, PATHINFO_EXTENSION));
        if ($extension === 'yaml' || $extension === 'yml') {
            $loader = new YamlDefinitionLoader();
            $definition = $loader->load(
                $file,
                $rootKey,
                $this->yamlClassMapForDirectory(dirname($file)),
            );

            return new LoadedConfigFile(
                definition: $definition,
                envKeys: $loader->usedEnvKeys(),
                sourceFiles: [
                    $file,
                    dirname($file) . DIRECTORY_SEPARATOR . self::CONFIG_MAP_FILE,
                ],
            );
        }

        $data = require $file;

        if ($data instanceof ConfigDefinitionInterface) {
            $moduleKey = $data::moduleKey();

            if ($rootKey !== null && $rootKey !== '' && $rootKey !== $moduleKey) {
                throw new LogicException(sprintf(
                    'Config definition "%s" belongs to module "%s", manifest expects "%s".',
                    $data::class,
                    $moduleKey,
                    $rootKey,
                ));
            }

            return new LoadedConfigFile(
                definition: $data,
                sourceFiles: [$file],
            );
        }

        if ($rootKey !== null && $rootKey !== '') {
            throw new LogicException(sprintf(
                'Root-key manifest mapping is not supported for config definition files: %s',
                $file,
            ));
        }

        throw new RuntimeException(sprintf(
            'Config file "%s" must return an instance of %s. Raw array config is not supported.',
            $file,
            ConfigDefinitionInterface::class,
        ));
    }

    /**
     * Returns the cached YAML definition map for one configuration directory.
     */
    private function yamlClassMapForDirectory(string $directory): YamlDefinitionClassMap
    {
        if (isset($this->yamlClassMapsByDirectory[$directory])) {
            return $this->yamlClassMapsByDirectory[$directory];
        }

        $map = YamlDefinitionClassMap::withDefaults();
        $mapFile = $directory . DIRECTORY_SEPARATOR . self::CONFIG_MAP_FILE;

        if (is_file($mapFile)) {
            /** @var mixed $customMap */
            $customMap = require $mapFile;

            if (!is_array($customMap)) {
                throw new LogicException(sprintf(
                    'Config map file "%s" must return array<string, class-string<ConfigDefinitionInterface>>.',
                    $mapFile,
                ));
            }

            foreach ($customMap as $alias => $definitionClass) {
                if (!is_string($alias) || trim($alias) === '') {
                    throw new LogicException(sprintf(
                        'Config map file "%s" contains invalid alias or definition class.',
                        $mapFile,
                    ));
                }

                $this->assertDefinitionClassString($definitionClass, $mapFile);
                $map->register($alias, $definitionClass);
            }
        }

        $this->yamlClassMapsByDirectory[$directory] = $map;

        return $map;
    }

    /**
     * @phpstan-assert class-string<ConfigDefinitionInterface> $definitionClass
     */
    private function assertDefinitionClassString(mixed $definitionClass, string $mapFile): void
    {
        if (!is_string($definitionClass) || trim($definitionClass) === '') {
            throw new LogicException(sprintf(
                'Config map file "%s" contains invalid alias or definition class.',
                $mapFile,
            ));
        }
    }
}

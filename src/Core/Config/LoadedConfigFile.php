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

/**
 * Carries one loaded definition together with its environment and source dependencies.
 */
final readonly class LoadedConfigFile
{
    /**
     * @param list<string> $envKeys
     * @param list<string> $sourceFiles
     */
    public function __construct(
        private ConfigDefinitionInterface $definition,
        private array $envKeys = [],
        private array $sourceFiles = [],
    ) {
    }

    /**
     * Returns the typed configuration definition loaded from the source file.
     */
    public function definition(): ConfigDefinitionInterface
    {
        return $this->definition;
    }

    /**
     * @return list<string>
     */
    public function envKeys(): array
    {
        return $this->envKeys;
    }

    /**
     * @return list<string>
     */
    public function sourceFiles(): array
    {
        return $this->sourceFiles;
    }
}

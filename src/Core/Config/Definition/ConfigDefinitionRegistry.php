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

namespace Lemonade\Framework\Core\Config\Definition;

use LogicException;

/**
 * Registers and retrieves typed configuration definitions by module key.
 */
final class ConfigDefinitionRegistry
{
    /**
     * @var array<string, list<ConfigDefinitionInterface>>
     */
    private array $entries = [];

    /**
     * Adds one typed definition to its module-key group.
     */
    public function addDefinition(ConfigDefinitionInterface $definition): void
    {
        $this->entries[$definition::moduleKey()][] = $definition;
    }

    /**
     * @return list<ConfigDefinitionInterface>
     */
    public function entriesFor(string $moduleKey): array
    {
        return $this->entries[$moduleKey] ?? [];
    }

    /**
     * @template T of ConfigDefinitionInterface
     * @param class-string<T> $definitionClass
     * @return list<T>
     */
    public function typedEntriesFor(string $moduleKey, string $definitionClass): array
    {
        $typed = [];

        foreach ($this->entriesFor($moduleKey) as $entry) {
            if (!$entry instanceof $definitionClass) {
                throw new LogicException(sprintf(
                    'Config definition for module "%s" must be instance of %s, %s given.',
                    $moduleKey,
                    $definitionClass,
                    $entry::class,
                ));
            }

            $typed[] = $entry;
        }

        return $typed;
    }
}

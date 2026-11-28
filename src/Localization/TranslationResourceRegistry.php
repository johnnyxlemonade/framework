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

namespace Lemonade\Framework\Localization;

use InvalidArgumentException;
use LogicException;

final class TranslationResourceRegistry
{
    /**
     * @var list<string>
     */
    private array $directories = [];

    /**
     * @var list<TranslationResourceDefinition>
     */
    private array $resources = [];

    private bool $frozen = false;

    /**
     * @throws InvalidArgumentException When the resource root does not exist or is not a directory.
     * @throws LogicException When registration happens after a translator has read a catalog.
     */
    public function register(string $directory, ?string $owner = null): void
    {
        if ($this->frozen) {
            throw new LogicException('Translation resources must be registered during provider registration before the translator is first used.');
        }

        $normalized = realpath($directory);

        if ($normalized === false || !is_dir($normalized)) {
            throw new InvalidArgumentException(sprintf(
                'Translation resource root "%s" must exist and be a directory.',
                $directory,
            ));
        }

        if (in_array($normalized, $this->directories, true)) {
            return;
        }

        $this->directories[] = $normalized;
        $this->resources[] = new TranslationResourceDefinition($normalized, $owner);
    }

    /**
     * Freezes resource registration when a translator begins reading catalogs.
     *
     * Translation resources are a bootstrap-time provider contribution. Refusing
     * later registrations prevents cached locale/group catalogs from becoming
     * inconsistent within a running application.
     *
     * @internal Used by FileTranslator to enforce the bootstrap lifecycle.
     */
    public function freeze(): void
    {
        $this->frozen = true;
    }

    /**
     * Registered directories use the conventional <locale>/<group>.php layout.
     *
     * @return list<string>
     */
    public function directories(): array
    {
        return $this->directories;
    }

    /**
     * Registered resources preserve optional provider ownership metadata.
     *
     * @return list<TranslationResourceDefinition>
     */
    public function resources(): array
    {
        return $this->resources;
    }
}

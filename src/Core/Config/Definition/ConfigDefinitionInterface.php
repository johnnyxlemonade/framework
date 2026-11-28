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

/**
 * Defines the typed representation of one named configuration module.
 */
interface ConfigDefinitionInterface
{
    /**
     * Returns the stable module key used to group this definition.
     */
    public static function moduleKey(): string;

    /**
     * @return array<mixed>
     */
    public function toArray(): array;
}

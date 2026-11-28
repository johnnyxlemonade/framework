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

namespace Lemonade\Framework\Http\Bags;

/**
 * Exposes uploaded-file input without interpreting or restructuring its values.
 */
final readonly class FileBag
{
    /**
     * Stores the uploaded-file map for read-only access.
     *
     * @param array<string, mixed> $files
     */
    public function __construct(private array $files = [])
    {
    }

    /**
     * Returns the complete uploaded-file map.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->files;
    }

    /**
     * Returns one uploaded-file value or null when the name is absent.
     */
    public function get(string $name): mixed
    {
        return $this->files[$name] ?? null;
    }
}

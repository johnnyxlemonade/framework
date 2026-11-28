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

namespace Lemonade\Framework\Component\Pagination\Config;

use Lemonade\Framework\Core\Config\Internal\ConfigValueNormalizer;

/**
 * Merges ordered pagination definitions and normalizes them into usable defaults.
 */
final class PaginationConfigResolver
{
    /**
     * Resolves definitions in order, retaining the prior default for unsupported values.
     */
    public function resolve(PaginationConfigDefinition ...$definitions): PaginationConfig
    {
        $defaultPerPage = 20;
        $maxPerPage = 100;
        $visiblePages = 7;
        $showFirstLast = true;
        $classes = [];

        foreach ($definitions as $definition) {
            $data = $definition->toArray();
            if (array_key_exists('default_per_page', $data)) {
                $defaultPerPage = max(
                    1,
                    ConfigValueNormalizer::intOr($data['default_per_page'], $defaultPerPage),
                );
            }
            if (array_key_exists('max_per_page', $data)) {
                $maxPerPage = max(1, ConfigValueNormalizer::intOr($data['max_per_page'], $maxPerPage));
            }
            if (array_key_exists('visible_pages', $data)) {
                $visiblePages = max(1, ConfigValueNormalizer::intOr($data['visible_pages'], $visiblePages));
            }
            if (array_key_exists('show_first_last', $data)) {
                $showFirstLast = ConfigValueNormalizer::boolOr($data['show_first_last'], $showFirstLast);
            }
            if (array_key_exists('classes', $data) && is_array($data['classes'])) {
                $classes = $this->normalizeClasses($data['classes']);
            }
        }

        return new PaginationConfig($defaultPerPage, $maxPerPage, $visiblePages, $showFirstLast, $classes);
    }

    /**
     * @param array<mixed> $classes
     * @return array<string, string>
     */
    private function normalizeClasses(array $classes): array
    {
        $normalized = [];

        foreach ($classes as $key => $value) {
            if (!is_string($key) || !is_scalar($value)) {
                continue;
            }
            $key = trim($key);
            $value = trim((string) $value);
            if ($key === '' || $value === '') {
                continue;
            }
            $normalized[$key] = $value;
        }

        return $normalized;
    }

}

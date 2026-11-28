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

namespace Lemonade\Framework\Observability\Http\Config;

use Lemonade\Framework\Core\Config\Internal\ConfigValueNormalizer;

/**
 * Resolves ordered diagnostic exposure settings without consulting environment or debug state.
 */
final readonly class HttpDiagnosticsConfigResolver
{
    /**
     * Defaults to disabled and applies explicit overrides; invalid values disable exposure.
     */
    public function resolve(HttpDiagnosticsConfigDefinition ...$definitions): HttpDiagnosticsConfig
    {
        $enabled = false;

        foreach ($definitions as $definition) {
            $data = $definition->toArray();

            if (array_key_exists('enabled', $data)) {
                $enabled = ConfigValueNormalizer::boolOr($data['enabled'], false);
            }
        }

        return new HttpDiagnosticsConfig($enabled);
    }
}

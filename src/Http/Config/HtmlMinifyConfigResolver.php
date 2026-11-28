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

namespace Lemonade\Framework\Http\Config;

use Lemonade\Framework\Core\Config\Internal\ConfigValueNormalizer;

/**
 * Merges ordered HTML minification definitions into one runtime setting.
 */
final readonly class HtmlMinifyConfigResolver
{
    /**
     * Resolves the last configured switch, defaulting to disabled.
     */
    public function resolve(HtmlMinifyConfigDefinition ...$definitions): HtmlMinifyConfig
    {
        $enabled = false;

        foreach ($definitions as $definition) {
            $data = $definition->toArray();

            if (array_key_exists('enabled', $data)) {
                $enabled = ConfigValueNormalizer::boolOr($data['enabled'], false);
            }
        }

        return new HtmlMinifyConfig($enabled);
    }
}

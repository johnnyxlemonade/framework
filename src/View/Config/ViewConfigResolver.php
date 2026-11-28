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

namespace Lemonade\Framework\View\Config;

use Lemonade\Framework\Core\Config\Internal\ConfigValueNormalizer;

final class ViewConfigResolver
{
    public function resolve(ViewConfigDefinition ...$definitions): ViewConfig
    {
        $basePath = 'app/Views';

        foreach ($definitions as $definition) {
            $data = $definition->toArray();

            if (array_key_exists('base_path', $data)) {
                $basePath = ConfigValueNormalizer::scalarStringOr($data['base_path'], $basePath);
            }
        }

        return new ViewConfig($basePath);
    }

}

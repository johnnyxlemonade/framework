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

use Lemonade\Framework\Core\Config\Definition\AbstractConfigDefinition;

final class ViewConfigDefinition extends AbstractConfigDefinition
{
    public static function create(): self
    {
        return new self();
    }

    public static function moduleKey(): string
    {
        return 'view';
    }

    public function basePath(string $basePath): self
    {
        return $this->set('base_path', $basePath);
    }
}

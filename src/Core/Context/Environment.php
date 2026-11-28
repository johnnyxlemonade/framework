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

namespace Lemonade\Framework\Core\Context;

enum Environment: string
{
    case Development = 'dev';
    case Production = 'prod';
    case Testing = 'test';

    public function isDebugDefault(): bool
    {
        return $this !== self::Production;
    }

    public function isDevelopment(): bool
    {
        return $this === self::Development;
    }

    public function isProduction(): bool
    {
        return $this === self::Production;
    }

    public function isTesting(): bool
    {
        return $this === self::Testing;
    }

    public static function fromString(?string $value): self
    {
        return match (strtolower(trim((string) $value))) {
            'dev', 'development', 'local' => self::Development,
            'test', 'testing' => self::Testing,
            default => self::Production,
        };
    }
}

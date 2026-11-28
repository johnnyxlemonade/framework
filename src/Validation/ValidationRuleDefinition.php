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

namespace Lemonade\Framework\Validation;

use InvalidArgumentException;

final readonly class ValidationRuleDefinition
{
    private function __construct(
        private string $name,
        private ?string $param = null,
        private ?string $message = null,
    ) {
    }

    public static function create(string $name, ?string $param = null, ?string $message = null): self
    {
        return new self(
            self::normalizeName($name),
            self::normalizeOptionalString($param),
            self::normalizeOptionalString($message),
        );
    }

    public function name(): string
    {
        return $this->name;
    }

    public function param(): ?string
    {
        return $this->param;
    }

    public function message(): ?string
    {
        return $this->message;
    }

    public function withMessage(string $message): self
    {
        $message = self::normalizeOptionalString($message);
        if ($message === null) {
            throw new InvalidArgumentException('Validation rule message cannot be empty.');
        }

        return new self($this->name, $this->param, $message);
    }

    private static function normalizeName(string $name): string
    {
        $name = trim($name);

        if ($name === '') {
            throw new InvalidArgumentException('Validation rule name cannot be empty.');
        }

        return $name;
    }

    private static function normalizeOptionalString(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);

        return $value !== '' ? $value : null;
    }
}

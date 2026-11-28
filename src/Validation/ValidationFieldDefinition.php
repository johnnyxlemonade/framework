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

final readonly class ValidationFieldDefinition
{
    /**
     * @param list<ValidationRuleDefinition> $rules
     */
    public function __construct(
        private string $name,
        private string $label,
        private array $rules,
    ) {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function label(): string
    {
        return $this->label;
    }

    /**
     * @return list<ValidationRuleDefinition>
     */
    public function rules(): array
    {
        return $this->rules;
    }

    public function withRule(ValidationRuleDefinition $rule): self
    {
        return new self($this->name, $this->label, [...$this->rules, $rule]);
    }

    public function withLastRuleMessage(string $message): self
    {
        if ($this->rules === []) {
            throw new \LogicException('Cannot set a message before adding a validation rule.');
        }

        $rules = $this->rules;
        $last = array_key_last($rules);
        if ($last === null) {
            throw new \LogicException('Cannot set a message before adding a validation rule.');
        }

        $rules[$last] = $rules[$last]->withMessage($message);

        return new self($this->name, $this->label, array_values($rules));
    }
}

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

namespace Lemonade\Framework\Routing;

use Psr\Http\Server\MiddlewareInterface;

final class Route
{
    /**
     * @param array<int, class-string<MiddlewareInterface>> $middleware
     * @param array<string, list<string>> $parameterConstraints
     * @param array<string,\Closure(string,?\Psr\Http\Message\ServerRequestInterface):bool> $parameterConstraintPredicates
     * @param (\Closure(): bool)|null $assertMutable
     * @param (\Closure(self, string): void)|null $registerName
     */
    public function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly ControllerAction $controllerAction,
        private array $middleware = [],
        private array $parameterConstraints = [],
        private array $parameterConstraintPredicates = [],
        private ?string $name = null,
        private readonly ?\Closure $assertMutable = null,
        private readonly ?\Closure $registerName = null,
    ) {
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function controller(): string
    {
        return $this->controllerAction->controllerClass();
    }

    public function action(): string
    {
        return $this->controllerAction->method();
    }

    public function controllerAction(): ControllerAction
    {
        return $this->controllerAction;
    }

    public function routeName(): ?string
    {
        return $this->name;
    }

    public function name(?string $name = null): self|string|null
    {
        if ($name === null) {
            return $this->name;
        }

        $this->assertMutable();

        if ($this->name !== null && $this->name !== $name) {
            throw new \LogicException(sprintf(
                'Route "%s %s" is already named "%s".',
                $this->method,
                $this->path,
                $this->name,
            ));
        }

        if ($this->name === $name) {
            return $this;
        }

        if ($this->registerName !== null) {
            ($this->registerName)($this, $name);
        }

        $this->name = $name;

        return $this;
    }

    /**
     * @param class-string<MiddlewareInterface> ...$middleware
     */
    public function middleware(string ...$middleware): self
    {
        $this->assertMutable();

        foreach ($middleware as $item) {
            $this->middleware[] = $item;
        }

        return $this;
    }

    /**
     * @return array<int, class-string<MiddlewareInterface>>
     */
    public function middlewareStack(): array
    {
        return $this->middleware;
    }

    /**
     * @param list<string> $allowedValues
     */
    public function constrainParameter(string $name, array $allowedValues): self
    {
        $this->assertMutable();

        $normalized = [];

        foreach ($allowedValues as $value) {
            $item = trim($value);

            if ($item === '' || in_array($item, $normalized, true)) {
                continue;
            }

            $normalized[] = $item;
        }

        $this->parameterConstraints[$name] = $normalized;

        return $this;
    }

    /**
     * @return array<string, list<string>>
     */
    public function parameterConstraints(): array
    {
        return $this->parameterConstraints;
    }

    /**
     * Replaces one runtime predicate, evaluated after path and static constraints match
     *
     * Receives the decoded value and the matching request (null for path-only lookups).
     * A predicate can omit the request argument when it does not need runtime context.
     *
     * @param \Closure(string,?\Psr\Http\Message\ServerRequestInterface):bool $predicate
     */
    public function constrainParameterUsing(string $name, \Closure $predicate): self
    {
        $this->assertMutable();
        $this->parameterConstraintPredicates[$name] = $predicate;

        return $this;
    }

    /**
     * @return array<string,\Closure(string,?\Psr\Http\Message\ServerRequestInterface):bool>
     */
    public function parameterConstraintPredicates(): array
    {
        return $this->parameterConstraintPredicates;
    }

    private function assertMutable(): void
    {
        if ($this->assertMutable !== null) {
            ($this->assertMutable)();
        }
    }
}

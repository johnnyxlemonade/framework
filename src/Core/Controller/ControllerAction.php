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

namespace Lemonade\Framework\Core\Controller;

use ReflectionMethod;

final readonly class ControllerAction
{
    public function __construct(
        private object $controller,
        private ReflectionMethod $method,
        private string $controllerClass,
        private string $name,
    ) {
    }

    public function controller(): object
    {
        return $this->controller;
    }

    public function method(): ReflectionMethod
    {
        return $this->method;
    }

    public function controllerClass(): string
    {
        return $this->controllerClass;
    }

    public function name(): string
    {
        return $this->name;
    }
}

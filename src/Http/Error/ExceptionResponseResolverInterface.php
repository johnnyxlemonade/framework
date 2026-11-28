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

namespace Lemonade\Framework\Http\Error;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

/**
 * Allows an HTTP integration to render selected exceptions before the default HTML fallback is used.
 */
interface ExceptionResponseResolverInterface
{
    public function resolve(
        Throwable $exception,
        ServerRequestInterface $request,
    ): ?ResponseInterface;
}

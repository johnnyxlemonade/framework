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

use Lemonade\Framework\Http\Response\Responses;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

final class ControllerResultNormalizer
{
    public function __construct(
        private readonly Responses $responses,
    ) {
    }

    public function normalize(
        mixed $result,
    ): ResponseInterface {
        if ($result instanceof ResponseInterface) {
            return $result;
        }

        if (is_scalar($result) || $result === null || $result instanceof \Stringable) {
            return $this->responses->html((string) $result);
        }

        throw new RuntimeException(sprintf(
            'Controller action result must be scalar|stringable|null or %s, %s given.',
            ResponseInterface::class,
            get_debug_type($result),
        ));
    }
}

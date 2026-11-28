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

namespace Lemonade\Framework\Routing\Exception;

use InvalidArgumentException;

final class MissingRouteParameterException extends InvalidArgumentException
{
    public function __construct(
        private readonly string $parameter,
    ) {
        parent::__construct(sprintf(
            'Missing route parameter "%s".',
            $parameter,
        ));
    }

    public function parameter(): string
    {
        return $this->parameter;
    }
}

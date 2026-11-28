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

namespace Lemonade\Framework\Discovery\Robots;

use Lemonade\Framework\Http\HttpStatus;
use Lemonade\Framework\Http\Response\Responses;
use Psr\Http\Message\ResponseInterface;

final class RobotsController
{
    public function __construct(
        private readonly RobotsTxtGenerator $generator,
        private readonly Responses $responses,
    ) {
    }

    public function index(): ResponseInterface
    {
        return $this->responses->text(
            $this->generator->generate(),
            HttpStatus::OK->value,
        );
    }
}

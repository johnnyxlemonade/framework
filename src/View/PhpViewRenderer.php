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

namespace Lemonade\Framework\View;

use Lemonade\Framework\Core\Http\ResponseBuilder;
use Psr\Http\Message\ResponseInterface;

final class PhpViewRenderer implements ViewRendererInterface
{
    public function __construct(
        private readonly View $view,
        private readonly ResponseBuilder $responses,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function render(string $template, array $data = [], int $status = 200): ResponseInterface
    {
        return $this->responses->html($this->content($template, $data), $status);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function content(string $template, array $data = []): string
    {
        return $this->view->render($template, $data);
    }
}

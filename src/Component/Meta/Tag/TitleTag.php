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

namespace Lemonade\Framework\Component\Meta\Tag;

use Lemonade\Framework\Component\Meta\Traits\SimpleTagTrait;

/**
 * Renders an escaped document title when a title is available.
 */
final readonly class TitleTag implements TagInterface
{
    use SimpleTagTrait;

    /**
     * Initializes the optional title content.
     */
    public function __construct(
        private ?string $title,
    ) {
    }

    /**
     * Renders the title element or suppresses it for empty content.
     */
    public function render(): string
    {
        return $this->renderSimpleTag(
            '<title>%s</title>',
            $this->title,
        );
    }
}

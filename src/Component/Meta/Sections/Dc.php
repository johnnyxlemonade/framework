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

namespace Lemonade\Framework\Component\Meta\Sections;

use Lemonade\Framework\Component\Meta\Tag\DcTag;

/**
 * Renders Dublin Core metadata derived from the page's standard values.
 */
final readonly class Dc extends AbstractMetaEntity
{
    /**
     * Renders the supported Dublin Core tag set.
     */
    public function render(): string
    {
        $tags = [];

        // DC metatags
        $tags[] = new DcTag('title', $this->data->getTitle());
        $tags[] = new DcTag('description', $this->data->getDescription());
        $tags[] = new DcTag('keywords', $this->data->getKeywords());
        $tags[] = new DcTag('creator', $this->data->getAuthor());
        $tags[] = new DcTag('publisher', $this->data->getAuthor());
        $tags[] = new DcTag('rights', $this->data->getAuthor());

        return $this->renderTags($tags);
    }
}

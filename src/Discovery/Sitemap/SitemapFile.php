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

namespace Lemonade\Framework\Discovery\Sitemap;

use DateTimeInterface;

final class SitemapFile
{
    public function __construct(
        private readonly string $path,
        private readonly string $publicUrl,
        private readonly DateTimeInterface|string|null $lastmod = null,
    ) {
    }

    public function path(): string
    {
        return $this->path;
    }

    public function publicUrl(): string
    {
        return $this->publicUrl;
    }

    public function lastmod(): DateTimeInterface|string|null
    {
        return $this->lastmod;
    }
}

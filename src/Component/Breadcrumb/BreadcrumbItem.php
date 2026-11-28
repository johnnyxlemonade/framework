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

namespace Lemonade\Framework\Component\Breadcrumb;

/**
 * Stores one caller-owned breadcrumb label and its optional navigable URL.
 */
final readonly class BreadcrumbItem
{
    /**
     * Initializes the immutable label and optional URL displayed by a trail.
     */
    public function __construct(
        private string $label,
        private ?string $url = null,
    ) {
    }

    /**
     * Returns the already-localized label supplied by the caller.
     */
    public function label(): string
    {
        return $this->label;
    }

    /**
     * Returns the caller-provided URL or null when the item is not navigable.
     */
    public function url(): ?string
    {
        return $this->url;
    }

}

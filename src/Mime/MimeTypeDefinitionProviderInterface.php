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

namespace Lemonade\Framework\Mime;

/**
 * Supplies deterministic application-owned MIME families during catalog composition.
 */
interface MimeTypeDefinitionProviderInterface
{
    /**
     * Returns the additional definitions contributed by this capability in deterministic order
     *
     * @return iterable<MimeTypeDefinition>
     */
    public function definitions(): iterable;
}

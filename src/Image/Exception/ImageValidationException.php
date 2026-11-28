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

namespace Lemonade\Framework\Image\Exception;

/** Signals that image input, geometry, or encoder options violate a documented invariant. */
final class ImageValidationException extends ImageException
{
    public const int DIMENSIONS_EXCEEDED = 1;

    public const int DECODE_MEMORY_EXCEEDED = 2;

    /**
     * Carries validation values for localized feedback without duplicating processor limits
     *
     * @param array<string,int> $parameters
     */
    public function __construct(
        string $message = '',
        int $code = 0,
        ?\Throwable $previous = null,
        public readonly array $parameters = [],
    ) {
        parent::__construct($message, $code, $previous);
    }
}

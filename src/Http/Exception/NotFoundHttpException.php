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

namespace Lemonade\Framework\Http\Exception;

use RuntimeException;

/**
 * Marks an application-level resource miss that HTTP error handling maps to a 404 response.
 */
final class NotFoundHttpException extends RuntimeException
{
    /**
     * Creates the failure with a caller-facing diagnostic message.
     */
    public static function create(string $message = 'Resource not found.'): self
    {
        return new self($message);
    }
}

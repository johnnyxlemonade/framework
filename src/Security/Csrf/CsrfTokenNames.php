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

namespace Lemonade\Framework\Security\Csrf;

/**
 * Defines the stable transport names used to submit CSRF tokens.
 */
final class CsrfTokenNames
{
    /**
     * Identifies the CSRF token field in submitted HTML forms.
     */
    public const string FORM_FIELD = 'LEMONADE_CSRF';

    /**
     * Identifies the request and response header carrying a CSRF token.
     */
    public const string HEADER = 'X-CSRF-Token';
}

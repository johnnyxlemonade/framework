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

namespace Lemonade\Framework\Validation\Endpoint;

final class DefaultValidationEndpointProvider implements ValidationEndpointProviderInterface
{
    public function emailValidationUrl(string $email): string
    {
        unset($email);

        throw new ValidationEndpointNotConfiguredException(
            'Email validation endpoint is not configured.',
        );
    }

    public function activeCompanyValidationUrl(string $ico): string
    {
        unset($ico);

        throw new ValidationEndpointNotConfiguredException(
            'Company validation endpoint is not configured.',
        );
    }
}

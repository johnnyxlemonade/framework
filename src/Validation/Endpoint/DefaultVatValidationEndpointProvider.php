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

final class DefaultVatValidationEndpointProvider implements VatValidationEndpointProviderInterface
{
    public function validationUrl(string $countryCode, string $vatNumber): string
    {
        unset($countryCode, $vatNumber);

        throw new ValidationEndpointNotConfiguredException(
            'VAT validation endpoint is not configured.',
        );
    }
}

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

namespace Lemonade\Framework\Validation\Rule;

use Lemonade\Framework\Validation\Rule\Traits\RegexValidationTrait;

final class ValidTextNoLinkRule implements ValidationRuleInterface
{
    use RegexValidationTrait;

    public function validate(mixed $value, ?string $param, array $data): bool
    {
        unset($param, $data);

        if (!is_string($value)) {
            return false;
        }

        $text = html_entity_decode(trim($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return !$this->matchesString(
            $text,
            '~(?:https?://|www\.|href\s*=|mailto:|ftp://|[a-z0-9.-]+\.[a-z]{2,})\S*~iu',
        );
    }
}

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
 * Classifies a format for security policies that decide how detected content may be stored or delivered.
 */
enum MimeRisk: string
{
    case Passive = 'passive';
    case Container = 'container';
    case ActiveContent = 'active_content';
    case Executable = 'executable';
    case Unclassified = 'unclassified';
}

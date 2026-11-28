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

namespace Lemonade\Framework\Database\Migration;

/**
 * State of a registered migration.
 */
enum MigrationState: string
{
    /** The migration is recorded in the database history. */
    case Applied = 'applied';

    /** The migration is registered but absent from the database history. */
    case Pending = 'pending';

    /** The database history could not be verified; this is not a migration failure. */
    case Unknown = 'unknown';
}

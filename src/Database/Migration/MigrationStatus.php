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
 * Immutable snapshot of the migration status known to the framework.
 */
final readonly class MigrationStatus
{
    /**
     * Captures registered migration states, orphaned ledger entries, and history availability at one point in time.
     *
     * @param array<string, MigrationState> $registered
     * @param list<string> $orphaned
     * @param bool $databaseAvailable Whether the database-backed history was available for verification.
     */
    public function __construct(
        private array $registered,
        private array $orphaned,
        private bool $databaseAvailable = true,
    ) {
    }

    /**
     * Returns the registered migrations and their current states.
     *
     * @return array<string, MigrationState>
     */
    public function registered(): array
    {
        return $this->registered;
    }

    /**
     * Returns applied migration identifiers that are no longer registered.
     *
     * @return list<string>
     */
    public function orphaned(): array
    {
        return $this->orphaned;
    }

    /**
     * Indicates whether the database-backed migration history was available.
     */
    public function databaseAvailable(): bool
    {
        return $this->databaseAvailable;
    }
}

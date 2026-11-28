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

namespace Lemonade\Framework\Database\Driver\Pdo;

use Lemonade\Framework\Container\ContainerBuilderInterface;
use Lemonade\Framework\Container\ContainerInterface;
use Lemonade\Framework\Core\ServiceProviderInterface;
use Lemonade\Framework\Database\Connection\ConnectionInterface;
use Lemonade\Framework\Database\Connection\DatabaseConfig;
use Lemonade\Framework\Database\Connection\DatabaseDialect;
use Lemonade\Framework\Database\Connection\Driver;
use Lemonade\Framework\Database\DatabaseDriverRegistry;
use Lemonade\Framework\Database\Driver\Mysql\MysqlIdentifierEscaper;
use Lemonade\Framework\Database\Driver\Mysql\MysqlSchemaGrammar;
use Lemonade\Framework\Database\Driver\Sqlite\SqliteIdentifierEscaper;
use Lemonade\Framework\Database\Driver\Sqlite\SqliteSchemaGrammar;
use Lemonade\Framework\Database\Exception\DatabaseException;
use Lemonade\Framework\Database\Schema\SchemaGrammarInterface;
use Lemonade\Framework\Database\Sql\IdentifierEscaperInterface;
use Lemonade\Framework\Database\Sql\IdentifierProtector;

/**
 * Registers PDO-specific driver and schema-grammar factories.
 */
final readonly class PdoDatabaseServiceProvider implements ServiceProviderInterface
{
    /**
     * Registers the database capability with the framework container or registry.
     */
    public function register(ContainerBuilderInterface $container): void
    {
        $registry = $container->get(DatabaseDriverRegistry::class);

        $registry->registerDriver(
            Driver::Pdo,
            static function (
                ConnectionInterface $connection,
                DatabaseConfig $config,
                ContainerInterface $container,
            ): PdoDatabaseDriver {
                if (!$connection instanceof PdoConnection) {
                    throw DatabaseException::invalidConfiguration(
                        'Driver "pdo" requires PdoConnection.',
                    );
                }

                $identifierEscaper = self::resolveIdentifierEscaper($config, $container);
                $identifierProtector = new IdentifierProtector($identifierEscaper);

                return new PdoDatabaseDriver(
                    connection: $connection,
                    identifierEscaper: $identifierEscaper,
                    identifierProtector: $identifierProtector,
                );
            },
        );

        $registry->registerSchemaGrammar(
            Driver::Pdo,
            static function (
                DatabaseConfig $config,
                ContainerInterface $container,
            ): SchemaGrammarInterface {
                return match ($config->dialect()) {
                    DatabaseDialect::Mysql => self::resolveMysqlGrammar($config, $container),
                    DatabaseDialect::Sqlite => self::resolveSqliteGrammar($config, $container),
                    default => throw DatabaseException::invalidConfiguration(
                        'Schema grammar for driver "pdo" requires explicit supported dialect. Currently supported PDO dialects: mysql, sqlite.',
                    ),
                };
            },
        );
    }

    /**
     * Resolves the effective value from the configured database dependencies and input.
     */
    private static function resolveMysqlGrammar(DatabaseConfig $config, ContainerInterface $container): SchemaGrammarInterface
    {
        if (!PdoDsnResolver::isMysql($config)) {
            throw DatabaseException::invalidConfiguration(
                'PDO dialect "mysql" requires DSN with "mysql:" prefix (explicit or fallback).',
            );
        }

        return $container->get(MysqlSchemaGrammar::class);
    }

    /**
     * Resolves the effective value from the configured database dependencies and input.
     */
    private static function resolveSqliteGrammar(DatabaseConfig $config, ContainerInterface $container): SchemaGrammarInterface
    {
        if (!PdoDsnResolver::isSqlite($config)) {
            throw DatabaseException::invalidConfiguration(
                'PDO dialect "sqlite" requires DSN with "sqlite:" prefix.',
            );
        }

        return $container->get(SqliteSchemaGrammar::class);
    }

    /**
     * Resolves the effective value from the configured database dependencies and input.
     */
    private static function resolveIdentifierEscaper(
        DatabaseConfig $config,
        ContainerInterface $container,
    ): IdentifierEscaperInterface {
        return match ($config->dialect()) {
            DatabaseDialect::Sqlite => $container->get(SqliteIdentifierEscaper::class),
            default => $container->get(MysqlIdentifierEscaper::class),
        };
    }
}

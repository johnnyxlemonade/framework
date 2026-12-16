<?php

declare(strict_types=1);

namespace Lemonade\Framework\Tests\Integration\Queue;

use Lemonade\Framework\Database\Connection\ConnectionInterface;
use Lemonade\Framework\Database\Connection\DatabaseConfig;
use Lemonade\Framework\Database\Driver\Mysql\MysqlConnection;
use Lemonade\Framework\Database\Driver\Mysql\MysqlDatabaseDriver;
use Lemonade\Framework\Database\Driver\Mysql\MysqlIdentifierEscaper;
use Lemonade\Framework\Database\Driver\Pdo\PdoConnection;
use Lemonade\Framework\Database\Driver\Pdo\PdoDatabaseDriver;
use Lemonade\Framework\Database\Instrumentation\Internal\DatabaseInstrumentation;
use Lemonade\Framework\Database\Sql\IdentifierProtector;
use Lemonade\Framework\Queue\Exception\QueueLeaseLostException;
use Lemonade\Framework\Queue\Internal\DatabaseQueueDialect;
use Lemonade\Framework\Queue\Internal\DatabaseQueueSchemaValidator;
use Lemonade\Framework\Queue\MessageCodecInterface;
use Lemonade\Framework\Queue\MessageCodecRegistry;
use Lemonade\Framework\Queue\MessageSerializer;
use Lemonade\Framework\Queue\QueuedMessage;
use Lemonade\Framework\Queue\Transport\DatabaseQueueTransport;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DatabaseQueueTransportMysqlTest extends TestCase
{
    #[DataProvider('mysqlAdapterProvider')]
    public function testMysqlLeaseRecoveryFencesTheStaleWorker(bool $nativeConnection): void
    {
        $this->withTransport(function (
            ConnectionInterface $connection,
            DatabaseQueueTransport $first,
            string $table,
            string $failedTable,
        ): void {
            $second = $this->transport($connection, $table, $failedTable);
            $first->enqueue(new QueuedMessage(new MysqlLeaseMessage('mysql')));
            $stale = $first->dequeue('default');
            self::assertInstanceOf(QueuedMessage::class, $stale);
            $connection->statement(sprintf('UPDATE `%s` SET reserved_until = 0', $table));
            $current = $second->dequeue('default');
            self::assertInstanceOf(QueuedMessage::class, $current);
            self::assertSame(2, $current->attempts());

            try {
                $first->ack($stale);
                self::fail('Expected stale MySQL acknowledgement to lose ownership.');
            } catch (QueueLeaseLostException) {
                $second->ack($current);
                self::assertSame([], $connection->select(sprintf('SELECT id FROM `%s`', $table)));
            }
        }, $nativeConnection);
    }

    #[DataProvider('mysqlAdapterProvider')]
    public function testMysqlDequeueRejectsAnActiveApplicationTransactionWithoutChangingTheJob(bool $nativeConnection): void
    {
        $this->withTransport(function (
            ConnectionInterface $connection,
            DatabaseQueueTransport $transport,
            string $table,
        ): void {
            $transport->enqueue(new QueuedMessage(new MysqlLeaseMessage('transaction')));
            $caught = null;

            $connection->beginTransaction();
            try {
                try {
                    $transport->dequeue('default');
                } catch (\LogicException $exception) {
                    $caught = $exception;
                }

                self::assertInstanceOf(\LogicException::class, $caught);
                $row = $connection->select(sprintf(
                    'SELECT attempts, reserved_at, reservation_token, reserved_until FROM `%s`',
                    $table,
                ))[0];
                self::assertSame(0, (int) $row['attempts']);
                self::assertNull($row['reserved_at']);
                self::assertNull($row['reservation_token']);
                self::assertNull($row['reserved_until']);
            } finally {
                if ($connection->inTransaction()) {
                    $connection->rollBack();
                }
            }
        }, $nativeConnection);
    }

    #[DataProvider('mysqlAdapterProvider')]
    public function testMysqlRepeatedRenewalInTheSameSecondDoesNotAccumulateLeaseTime(bool $nativeConnection): void
    {
        $this->withTransport(function (
            ConnectionInterface $connection,
            DatabaseQueueTransport $transport,
        ): void {
            $transport->enqueue(new QueuedMessage(new MysqlLeaseMessage('renew')));
            $delivery = $transport->dequeue('default');
            self::assertInstanceOf(QueuedMessage::class, $delivery);

            $firstRenewal = $transport->renew($delivery);
            $secondRenewal = $transport->renew($delivery);

            self::assertSame($firstRenewal, $secondRenewal);
        }, $nativeConnection);
    }

    #[DataProvider('mysqlAdapterProvider')]
    public function testMysqlStrictModeStoresBoundaryUtf8FailureAndMovesTheJob(bool $nativeConnection): void
    {
        $this->withTransport(function (
            ConnectionInterface $connection,
            DatabaseQueueTransport $transport,
            string $table,
            string $failedTable,
        ): void {
            $transport->enqueue(new QueuedMessage(new MysqlLeaseMessage('failure')));
            $delivery = $transport->dequeue('default');
            self::assertInstanceOf(QueuedMessage::class, $delivery);

            $transport->fail($delivery, str_repeat('a', 2_047) . 'č');

            self::assertSame([], $connection->select(sprintf('SELECT id FROM `%s`', $table)));
            $failed = $connection->select(sprintf('SELECT error_message FROM `%s`', $failedTable));
            self::assertCount(1, $failed);
            self::assertSame(str_repeat('a', 2_047), $failed[0]['error_message']);
            self::assertTrue(mb_check_encoding($failed[0]['error_message'], 'UTF-8'));
        }, $nativeConnection);
    }

    /** @return iterable<string, array{bool}> */
    public static function mysqlAdapterProvider(): iterable
    {
        yield 'PDO MySQL' => [false];
        yield 'native MySQLi' => [true];
    }

    private function transport(
        ConnectionInterface $connection,
        string $table,
        string $failedTable,
    ): DatabaseQueueTransport {
        $escaper = new MysqlIdentifierEscaper('');
        $protector = new IdentifierProtector($escaper);

        if ($connection instanceof MysqlConnection) {
            $config = $this->nativeConfig();
            $driver = new MysqlDatabaseDriver($connection, $config, $escaper, $protector);
        } elseif ($connection instanceof PdoConnection) {
            $config = $this->config();
            $driver = new PdoDatabaseDriver($connection, $escaper, $protector);
        } else {
            throw new \LogicException('Unsupported MySQL test connection.');
        }

        $dialect = DatabaseQueueDialect::fromConfig($config);

        return new DatabaseQueueTransport(
            db: $driver,
            serializer: $this->serializer(),
            connection: $connection,
            dialect: $dialect,
            schemaValidator: new DatabaseQueueSchemaValidator($driver, $connection, $dialect),
            table: $table,
            failedTable: $failedTable,
        );
    }

    /**
     * @param callable(ConnectionInterface, DatabaseQueueTransport, string, string): void $test
     */
    private function withTransport(callable $test, bool $nativeConnection): void
    {
        if (!$nativeConnection && !extension_loaded('pdo_mysql')) {
            self::markTestSkipped('pdo_mysql is required for the MySQL queue lifecycle test.');
        }
        if ($nativeConnection && !extension_loaded('mysqli')) {
            self::markTestSkipped('mysqli is required for the native MySQL queue lifecycle test.');
        }

        $suffix = bin2hex(random_bytes(6));
        $table = 'queue_lease_' . $suffix;
        $failedTable = 'queue_failed_' . $suffix;
        $connection = $nativeConnection
            ? new MysqlConnection($this->nativeConfig(), new DatabaseInstrumentation())
            : new PdoConnection($this->config(), new DatabaseInstrumentation());

        try {
            $connection->serverVersion();
        } catch (\Throwable $exception) {
            self::markTestSkipped('MySQL queue lifecycle database is unavailable: ' . $exception->getMessage());
        }

        try {
            $connection->statement(sprintf(
                'CREATE TABLE `%s` ('
                . 'id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, '
                . 'queue_name VARCHAR(120) NOT NULL, payload LONGTEXT NOT NULL, attempts INT UNSIGNED NOT NULL, '
                . 'available_at INT UNSIGNED NOT NULL, reserved_at INT UNSIGNED NULL, '
                . 'reservation_token CHAR(64) NULL, reserved_until BIGINT UNSIGNED NULL, '
                . 'created_at INT UNSIGNED NOT NULL, updated_at INT UNSIGNED NOT NULL)',
                $table,
            ));
            $connection->statement(sprintf(
                'CREATE TABLE `%s` ('
                . 'id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, job_id BIGINT UNSIGNED NULL, '
                . 'queue_name VARCHAR(120) NOT NULL, payload LONGTEXT NOT NULL, attempts INT UNSIGNED NOT NULL, '
                . 'error_message TEXT NOT NULL, failed_at INT UNSIGNED NOT NULL)',
                $failedTable,
            ));

            $test($connection, $this->transport($connection, $table, $failedTable), $table, $failedTable);
        } finally {
            try {
                $connection->statement(sprintf('DROP TABLE IF EXISTS `%s`', $table));
                $connection->statement(sprintf('DROP TABLE IF EXISTS `%s`', $failedTable));
            } catch (\Throwable) {
                // The test is already skipped or failed because the integration database is unavailable.
            }
        }
    }

    private function config(): DatabaseConfig
    {
        $host = getenv('DB_HOST');
        $port = getenv('DB_PORT');
        $database = getenv('DB_NAME');
        $username = getenv('DB_USER');
        $password = getenv('DB_PASS');

        return DatabaseConfig::fromArray([
            'driver' => 'pdo',
            'dialect' => 'mysql',
            'dsn' => sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                is_string($host) ? $host : 'db',
                is_string($port) ? $port : '3306',
                is_string($database) ? $database : 'db',
            ),
            'username' => is_string($username) ? $username : 'db',
            'password' => is_string($password) ? $password : 'db',
        ]);
    }

    private function nativeConfig(): DatabaseConfig
    {
        $host = getenv('DB_HOST');
        $port = getenv('DB_PORT');
        $database = getenv('DB_NAME');
        $username = getenv('DB_USER');
        $password = getenv('DB_PASS');

        return DatabaseConfig::fromArray([
            'driver' => 'mysql',
            'host' => is_string($host) ? $host : 'db',
            'port' => is_string($port) ? (int) $port : 3306,
            'database' => is_string($database) ? $database : 'db',
            'username' => is_string($username) ? $username : 'db',
            'password' => is_string($password) ? $password : 'db',
            'charset' => 'utf8mb4',
            'strict' => true,
        ]);
    }

    private function serializer(): MessageSerializer
    {
        $registry = new MessageCodecRegistry();
        $registry->register(
            alias: 'mysql.lease.message',
            messageClass: MysqlLeaseMessage::class,
            codec: new MysqlLeaseMessageCodec(),
        );

        return new MessageSerializer($registry, 'mysql-queue-lease-test-secret');
    }
}

final readonly class MysqlLeaseMessage
{
    public function __construct(public string $value)
    {
    }
}

final class MysqlLeaseMessageCodec implements MessageCodecInterface
{
    public function encode(object $message): array
    {
        if (!$message instanceof MysqlLeaseMessage) {
            throw new \InvalidArgumentException('Unexpected MySQL lease message.');
        }

        return ['value' => $message->value];
    }

    public function decode(array $payload): object
    {
        $value = $payload['value'] ?? null;
        if (!is_string($value)) {
            throw new \InvalidArgumentException('Invalid MySQL lease message payload.');
        }

        return new MysqlLeaseMessage($value);
    }
}

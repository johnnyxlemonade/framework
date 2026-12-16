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

namespace Lemonade\Framework\Queue;

use Lemonade\Framework\Cli\CommandDefinition;
use Lemonade\Framework\Cli\CommandRegistry;
use Lemonade\Framework\Container\ContainerBuilderInterface;
use Lemonade\Framework\Container\ContainerInterface;
use Lemonade\Framework\Container\ScopeFactoryInterface;
use Lemonade\Framework\Core\Config\AppConfig;
use Lemonade\Framework\Core\Config\Definition\ConfigDefinitionRegistry;
use Lemonade\Framework\Core\ServiceProviderInterface;
use Lemonade\Framework\Database\Connection\ConnectionInterface;
use Lemonade\Framework\Database\Connection\DatabaseConfig;
use Lemonade\Framework\Database\DatabaseDriverInterface;
use Lemonade\Framework\Queue\Cli\QueueInstallCommand;
use Lemonade\Framework\Queue\Cli\QueueWorkCommand;
use Lemonade\Framework\Queue\Config\QueueConfig;
use Lemonade\Framework\Queue\Config\QueueConfigDefinition;
use Lemonade\Framework\Queue\Config\QueueConfigResolver;
use Lemonade\Framework\Queue\Internal\DatabaseQueueDialect;
use Lemonade\Framework\Queue\Internal\DatabaseQueueSchemaValidator;
use Lemonade\Framework\Queue\Transport\DatabaseQueueTransport;
use Lemonade\Framework\Queue\Transport\SyncQueueTransport;

/**
 * Registers synchronous queue execution and lazily composes the authenticated database transport.
 *
 * Applications may register message codecs through {@see MessageCodecRegistry} from a later
 * provider without affecting the zero-configuration synchronous transport.
 */
final readonly class QueueServiceProvider implements ServiceProviderInterface
{
    /**
     * Registers queue configuration, transports, handler invocation, codecs, and CLI entry points.
     */
    public function register(ContainerBuilderInterface $container): void
    {
        // These are framework CLI entry points, so their bindings belong to
        // the queue provider rather than to every consuming application.
        $container->set(QueueInstallCommand::class, QueueInstallCommand::class);
        $container->set(QueueWorkCommand::class, QueueWorkCommand::class);

        $container->singleton(QueueConfigResolver::class, QueueConfigResolver::class);
        $container->singleton(QueueConfig::class, static function (ContainerInterface $container): QueueConfig {
            return $container
                ->get(QueueConfigResolver::class)
                ->resolve(...$container->get(ConfigDefinitionRegistry::class)->typedEntriesFor(
                    QueueConfigDefinition::moduleKey(),
                    QueueConfigDefinition::class,
                ));
        });
        $container->singleton(MessageCodecRegistry::class, MessageCodecRegistry::class);
        $container->singleton(MessageSerializer::class, static function (ContainerInterface $container): MessageSerializer {
            $secret = $container->get(AppConfig::class)->secret();

            if ($secret === null || trim($secret) === '') {
                throw new \LogicException(
                    'APP_SECRET must be configured before using the database queue transport.',
                );
            }

            return new MessageSerializer(
                codecs: $container->get(MessageCodecRegistry::class),
                applicationSecret: $secret,
            );
        });
        $container->singleton(JobHandlerRegistry::class, JobHandlerRegistry::class);
        $container->singleton(JobHandlerInvoker::class, static function (ContainerInterface $container): JobHandlerInvoker {
            if (!$container instanceof ScopeFactoryInterface) {
                throw new \LogicException(sprintf(
                    'Queue handler invocation requires a container implementing %s.',
                    ScopeFactoryInterface::class,
                ));
            }

            return new JobHandlerInvoker(
                handlers: $container->get(JobHandlerRegistry::class),
                scopeFactory: $container,
            );
        });
        $container->singleton(SyncQueueTransport::class, SyncQueueTransport::class);
        $container->singleton(DatabaseQueueDialect::class, static function (ContainerInterface $container): DatabaseQueueDialect {
            return DatabaseQueueDialect::fromConfig($container->get(DatabaseConfig::class));
        });
        $container->singleton(
            DatabaseQueueSchemaValidator::class,
            static function (ContainerInterface $container): DatabaseQueueSchemaValidator {
                return new DatabaseQueueSchemaValidator(
                    db: $container->get(DatabaseDriverInterface::class),
                    connection: $container->get(ConnectionInterface::class),
                    dialect: $container->get(DatabaseQueueDialect::class),
                );
            },
        );
        $container->singleton(DatabaseQueueTransport::class, static function (ContainerInterface $container): DatabaseQueueTransport {
            $config = $container->get(QueueConfig::class);

            return new DatabaseQueueTransport(
                serializer: $container->get(MessageSerializer::class),
                db: $container->get(DatabaseDriverInterface::class),
                connection: $container->get(ConnectionInterface::class),
                dialect: $container->get(DatabaseQueueDialect::class),
                schemaValidator: $container->get(DatabaseQueueSchemaValidator::class),
                table: $config->database->table,
                failedTable: $config->database->failedTable,
                leaseSeconds: $config->database->leaseSeconds,
                maxAttempts: $config->database->maxAttempts,
            );
        });

        $container->singleton(QueueBusInterface::class, static function (ContainerInterface $container): QueueBusInterface {
            $config = $container->get(QueueConfig::class);

            $default = $config->defaultTransport;
            $transportNames = $config->transports;
            $handlers = $config->handlers;
            $transports = [];
            foreach ($transportNames as $name) {
                $transports[$name] = match ($name) {
                    'sync' => static fn(): QueueTransportInterface => $container->get(SyncQueueTransport::class),
                    'database' => static fn(): QueueTransportInterface => $container->get(DatabaseQueueTransport::class),
                    default => throw new \LogicException(sprintf(
                        'Queue transport "%s" passed runtime configuration validation unexpectedly.',
                        $name,
                    )),
                };
            }

            $bus = new QueueBus(
                container: $container,
                transports: $transports,
                defaultTransport: $default,
                handlers: $container->get(JobHandlerRegistry::class),
                invoker: $container->get(JobHandlerInvoker::class),
            );

            foreach ($handlers as $messageClass => $handler) {
                if (!is_string($messageClass)) {
                    continue;
                }
                if (is_string($handler) && class_exists($handler)) {
                    /** @var class-string $handler */
                    $bus->addHandler($messageClass, $handler);
                    continue;
                }

                if (is_callable($handler)) {
                    $bus->addHandler(
                        $messageClass,
                        static function (object $message) use ($handler): void {
                            $handler($message);
                        },
                    );
                }
            }

            return $bus;
        });

        $container->singleton('queue', QueueBusInterface::class);
        if ($container->isBound(CommandRegistry::class)) {
            $commands = $container->get(CommandRegistry::class);
            $commands->registerDefinition(new CommandDefinition(
                name: 'queue:install',
                commandClass: QueueInstallCommand::class,
                description: 'Create queue tables for database transport.',
            ));
            $commands->registerDefinition(new CommandDefinition(
                name: 'queue:work',
                commandClass: QueueWorkCommand::class,
                description: 'Process queued jobs from an async transport.',
            ));
        }
    }
}

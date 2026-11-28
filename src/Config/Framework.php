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

use Lemonade\Framework\Api\ApiServiceProvider;
use Lemonade\Framework\Component\ComponentServiceProvider;
use Lemonade\Framework\Core\Config\FrameworkConfigDefinition;
use Lemonade\Framework\Database\DatabaseServiceProvider;
use Lemonade\Framework\Database\Driver\Mysql\MysqlDatabaseServiceProvider;
use Lemonade\Framework\Database\Driver\Odbc\OdbcDatabaseServiceProvider;
use Lemonade\Framework\Database\Driver\Pdo\PdoDatabaseServiceProvider;
use Lemonade\Framework\Database\Driver\Sqlite\SqliteDatabaseServiceProvider;
use Lemonade\Framework\Database\Migration\MigrationServiceProvider;
use Lemonade\Framework\Debug\DebugServiceProvider;
use Lemonade\Framework\Discovery\DiscoveryServiceProvider;
use Lemonade\Framework\Event\EventServiceProvider;
use Lemonade\Framework\Image\ImageServiceProvider;
use Lemonade\Framework\Localization\LocalizationServiceProvider;
use Lemonade\Framework\Mime\MimeServiceProvider;
use Lemonade\Framework\Queue\QueueServiceProvider;
use Lemonade\Framework\RateLimit\RateLimitServiceProvider;
use Lemonade\Framework\Routing\RoutingServiceProvider;
use Lemonade\Framework\Security\SecurityServiceProvider;
use Lemonade\Framework\Session\SessionServiceProvider;
use Lemonade\Framework\Upload\UploadServiceProvider;
use Lemonade\Framework\Validation\ValidationServiceProvider;
use Lemonade\Framework\View\ViewServiceProvider;

return FrameworkConfigDefinition::create()
    ->providers([
        LocalizationServiceProvider::class,
        ApiServiceProvider::class,
        RoutingServiceProvider::class,
        DiscoveryServiceProvider::class,
        SecurityServiceProvider::class,
        DatabaseServiceProvider::class,
        MysqlDatabaseServiceProvider::class,
        OdbcDatabaseServiceProvider::class,
        PdoDatabaseServiceProvider::class,
        SqliteDatabaseServiceProvider::class,
        MigrationServiceProvider::class,
        RateLimitServiceProvider::class,
        SessionServiceProvider::class,
        ComponentServiceProvider::class,
        ValidationServiceProvider::class,
        ImageServiceProvider::class,
        MimeServiceProvider::class,
        UploadServiceProvider::class,
        DebugServiceProvider::class,
        ViewServiceProvider::class,
        EventServiceProvider::class,
        QueueServiceProvider::class,
    ]);

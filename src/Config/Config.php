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

return [
    'shared' => [
        'App.php',
        'Framework.php',
        'Container.php',
        'Api.php',
        'HttpClient.php',
        'Discovery.php',
        'Logging.php',
        'Database.php',
        'Cache.php',
        'Localization.php',
        'Events.php',
        'Queue.php',
        'Session.php',
        'Upload.php',
        'View.php',
        'Components.php',
        'Meta.php',
        'Pagination.php',
    ],
    'http' => [
        'HttpServer.php',
        'Error.php',
        'Cors.php',
        'HtmlMinify.php',
    ],
    'cli' => [],
];

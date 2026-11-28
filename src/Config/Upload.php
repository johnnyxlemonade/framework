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

use Lemonade\Framework\Mime\MimeRisk;
use Lemonade\Framework\Upload\Config\UploadConfigDefinition;

return UploadConfigDefinition::create()
    ->fileProfile(
        profile: 'default',
        targetDirectory: 'files',
        maxBytes: 2 * 1024 * 1024,
        allowedExtensions: ['pdf', 'doc', 'docx', 'txt'],
        allowedRisks: [MimeRisk::Container],
    )
    ->imageProfile(
        profile: 'default',
        targetDirectory: 'images',
        maxBytes: 2 * 1024 * 1024,
        allowedExtensions: ['jpg', 'jpeg', 'png', 'webp'],
        reencode: true,
    );

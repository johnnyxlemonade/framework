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

use RuntimeException;

/**
 * Detects a file's media type from server-visible content rather than client metadata.
 */
final readonly class MimeTypeDetector implements MimeTypeDetectorInterface
{
    /**
     * Detects one normalized media type through the fileinfo extension
     */
    public function detect(string $path): MimeType
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);

        if (!is_string($mime) || $mime === '') {
            throw new RuntimeException('MIME type cannot be detected.');
        }

        return MimeType::fromString($mime);
    }
}

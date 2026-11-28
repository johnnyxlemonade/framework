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

namespace Lemonade\Framework\Core\Cli;

final class CliEnvironmentResolver
{
    public function resolveBasePath(string $packageRoot, ?string $workingDirectory = null): string
    {
        if ($workingDirectory === null) {
            $currentWorkingDirectory = getcwd();
            $workingDirectory = is_string($currentWorkingDirectory) ? $currentWorkingDirectory : null;
        }

        if (
            $workingDirectory !== null
            && is_dir($workingDirectory . '/app')
            && is_dir($workingDirectory . '/storage')
        ) {
            return $workingDirectory;
        }

        return $packageRoot;
    }
}

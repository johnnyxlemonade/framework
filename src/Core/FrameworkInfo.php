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

namespace Lemonade\Framework\Core;

use Composer\InstalledVersions;

/**
 * Immutable metadata accessor for the framework name, version, and powered-by header values.
 */
final class FrameworkInfo
{
    private const string NAME = 'Lemonade Framework';
    private const string PACKAGE_NAME = 'johnnyxlemonade/framework';
    private const string POWERED_BY_HEADER = 'X-Powered-Framework';

    /**
     * Returns the stable framework name.
     */
    public function name(): string
    {
        return self::NAME;
    }

    /**
     * Returns the framework version reported by Composer.
     */
    public function version(): string
    {
        return InstalledVersions::getPrettyVersion(self::PACKAGE_NAME) ?? 'dev-main';
    }

    /**
     * Returns the framework name and version in the "NAME / VERSION" format.
     */
    public function fullName(): string
    {
        return self::NAME . ' / ' . $this->version();
    }

    /**
     * Returns the HTTP header name used to identify the framework.
     */
    public function poweredByHeader(): string
    {
        return self::POWERED_BY_HEADER;
    }

    /**
     * Returns the value used for the powered-by header.
     *
     * It currently matches the full framework name and version string.
     */
    public function poweredByValue(): string
    {
        return $this->fullName();
    }
}

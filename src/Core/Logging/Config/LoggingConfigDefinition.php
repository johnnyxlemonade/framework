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

namespace Lemonade\Framework\Core\Logging\Config;

use Lemonade\Framework\Core\Config\Definition\AbstractConfigDefinition;

final class LoggingConfigDefinition extends AbstractConfigDefinition
{
    /**
     * Creates an empty logging definition for framework defaults or application policy.
     */
    public static function create(): self
    {
        return new self();
    }

    /**
     * Returns the YAML module name consumed by the typed logging resolver.
     */
    public static function moduleKey(): string
    {
        return 'logging';
    }

    /**
     * Sets the shared retention period used by every built-in file channel.
     */
    public function retentionDays(int $days): self
    {
        return $this->set('retention_days', $days);
    }

    /**
     * Enables or disables optional HTTP request file logging.
     */
    public function requestEnabled(bool $enabled = true): self
    {
        return $this->set('request.enabled', $enabled);
    }

    /**
     * Sets the lowest response status included in optional request logging.
     */
    public function requestMinStatus(int $statusCode): self
    {
        return $this->set('request.min_status', $statusCode);
    }
}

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

namespace Lemonade\Framework\Routing;

final class LocalizedRouteGroup extends RouteGroup
{
    private readonly RouteGroup $plainGroup;
    private readonly RouteGroup $localizedGroup;

    /**
     * @param array<int, Route> $plainRoutes
     * @param array<int, Route> $localizedRoutes
     */
    public function __construct(
        array $plainRoutes,
        array $localizedRoutes,
    ) {
        $this->plainGroup = new RouteGroup($plainRoutes);
        $this->localizedGroup = new RouteGroup($localizedRoutes);

        parent::__construct([
            ...$plainRoutes,
            ...$localizedRoutes,
        ]);
    }

    public function plain(): RouteGroup
    {
        return $this->plainGroup;
    }

    public function localized(): RouteGroup
    {
        return $this->localizedGroup;
    }
}

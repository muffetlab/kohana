<?php

namespace Kohana\Tests\Fixture;

use Kohana\Route;

/**
 * A holding class for route callback tests
 *
 * @group kohana
 *
 * @package    Unittest
 * @author     Kohana Team
 * @copyright  (c) 2008-2012 Kohana Team
 * @license    https://kohana.top/license
 */
class RouteHolder
{
    /**
     * Route callback for test route_filter_modify_params
     *
     * @param Route $route
     * @param array $params
     * @return array
     */
    public static function route_filter_modify_params_array(\Kohana\Route $route, array $params): array
    {
        $params['action'] = 'modified';

        return $params;
    }

    /**
     * Route callback for test route_filter_modify_params
     *
     * @return bool
     */
    public static function route_filter_modify_params_false(): bool
    {
        return false;
    }

}

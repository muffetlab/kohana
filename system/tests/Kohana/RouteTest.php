<?php

namespace Kohana\Tests;

/**
 * Description of RouteTest
 *
 * @group kohana
 * @group kohana.core
 * @group kohana.core.route
 *
 * @package    Kohana
 * @category   Tests
 * @author     Kohana Team
 * @author     BRMatt <matthew@sigswitch.com>
 * @copyright  (c) 2008-2012 Kohana Team
 * @license    https://kohana.top/license
 */

use Kohana\Exception;
use Kohana\Request;
use PHPUnit\Framework\MockObject\MockObject;
use ReflectionClass;
use ReflectionException;
use Kohana\Kohana;
use Kohana\Route;
use Kohana\Unittest\TestCase;

class RouteTest extends TestCase
{
    /**
     * Remove all caches
     *
     * @throws Exception
     * @throws ReflectionException
     */
    // @codingStandardsIgnoreStart
    public function setUp(): void
    // @codingStandardsIgnoreEnd
    {
        parent::setUp();

        Kohana::$config->load('url')->set('trusted_hosts', [
            'kohana\.top'
        ]);

        $this->cleanCacheDir();
    }

    /**
     * Removes cache files created during tests
     *
     * @throws Exception
     * @throws ReflectionException
     */
    // @codingStandardsIgnoreStart
    public function tearDown(): void
    // @codingStandardsIgnoreEnd
    {
        parent::tearDown();

        $this->cleanCacheDir();
    }

    /**
     * If \Kohana\Route::get() is asked for a route that does not exist then
     * it should throw a \Kohana\Exception
     *
     * @test
     * @covers \Kohana\Route::get
     */
    public function test_get_throws_exception_if_route_dnx()
    {
        $this->expectException(Exception::class);

        Route::get('HAHAHAHAHAHAHAHAHA');
    }

    /**
     * \Kohana\Route::all() should return the same routes as stored in \Kohana\Route::$_routes property.
     *
     * @test
     * @covers \Kohana\Route::all
     */
    public function test_all_returns_all_defined_routes()
    {
        $reflection = new ReflectionClass('Kohana\Route');
        $property = $reflection->getProperty('_routes');
        $property->setAccessible(true);

        $this->assertSame($property->getValue(), Route::all());
    }

    /**
     * \Kohana\Route::name() should fetch the name of a passed route
     * If route is not found then it should return false
     *
     * @TODO: This test needs to segregate the \Kohana\Route::$_routes singleton
     * @test
     * @covers \Kohana\Route::name
     */
    public function test_name_returns_routes_name_or_false_if_dnx()
    {
        $route = Route::set('flamingo_people', 'flamingo/dance');

        $this->assertSame('flamingo_people', Route::name($route));

        $route = new Route('dance/dance');

        $this->assertFalse(Route::name($route));
    }

    /**
     * If \Kohana\Route::cache() was able to restore routes from the cache then
     * it should return true and load the cached routes
     *
     * @test
     * @covers \Kohana\Route::cache
     * @throws Exception
     */
    public function test_cache_stores_route_objects()
    {
        $routes = Route::all();

        // First we create the cache
        Route::cache(true);

        // Now let's modify the "current" routes
        Route::set('nonsensical_route', 'flabbadaga/ding_dong');

        // Then try and load said cache
        $this->assertTrue(Route::cache());

        // Check the route cache flag
        $this->assertTrue(Route::$cache);

        // And if all went ok the nonsensical route should be gone...
        $this->assertEquals($routes, Route::all());
    }

    /**
     * Check appending cached routes.
     *
     * @test
     * @covers \Kohana\Route::cache
     * @throws Exception
     */
    public function test_cache_append_routes()
    {
        $cached = Route::all();

        // First we create the cache
        Route::cache(true);

        // Now let's modify the "current" routes
        Route::set('nonsensical_route', 'flabbadaga/ding_dong');

        $modified = Route::all();

        // Then try and load said cache
        $this->assertTrue(Route::cache(false, true));

        // Check the route cache flag
        $this->assertTrue(Route::$cache);

        // And if all went ok the nonsensical route should exist with the other routes...
        $this->assertEquals(Route::all(), $cached + $modified);
    }

    /**
     * \Kohana\Route::cache() should return false if cached routes could not be found
     *
     * The cache is cleared before and after each test in setUp tearDown
     * by cleanCacheDir()
     *
     * @test
     * @covers \Kohana\Route::cache
     * @throws Exception
     */
    public function test_cache_returns_false_if_cache_dnx()
    {
        $this->assertSame(false, Route::cache(), 'Route cache was not empty');

        // Check the route cache flag
        $this->assertFalse(Route::$cache);
    }

    /**
     * If the constructor is passed a null URI then it should assume it's
     * being loaded from the cache & therefore shouldn't override the cached attributes
     *
     * @test
     * @covers \Kohana\Route::__construct
     * @throws ReflectionException
     */
    public function test_constructor_returns_if_uri_is_null()
    {
        // We use a mock object to make sure that the route wasn't recompiled
        $route = $this->getMockBuilder('Kohana\Route')
            ->addMethods(['_compile'])
            ->getMock();

        $route->expects($this->never())
            ->method('_compile');

        $route->__construct();

        $reflection = new ReflectionClass($route);
        $uriProperty = $reflection->getProperty('_uri');
        $uriProperty->setAccessible(true);
        $regexProperty = $reflection->getProperty('_regex');
        $regexProperty->setAccessible(true);
        $defaultsProperty = $reflection->getProperty('_defaults');
        $defaultsProperty->setAccessible(true);
        $routeRegexProperty = $reflection->getProperty('_route_regex');
        $routeRegexProperty->setAccessible(true);

        $this->assertSame('', $uriProperty->getValue($route));
        $this->assertSame([], $regexProperty->getValue($route));
        $this->assertSame([
            'action' => 'index',
            'host' => false
        ], $defaultsProperty->getValue($route));
        $this->assertSame(null, $routeRegexProperty->getValue($route));
    }

    /**
     * Provider for test_constructor_only_changes_custom_regex_if_passed
     *
     * @return array
     */
    public function provider_constructor_only_changes_custom_regex_if_passed(): array
    {
        return [
            ['<controller>/<action>', '<controller>/<action>'],
        ];
    }

    /**
     * The constructor should only use custom regex if passed a non-empty array
     *
     * Technically we can't "test" this as the default regex is an empty array, this
     * is purely for improving test coverage
     *
     * @dataProvider provider_constructor_only_changes_custom_regex_if_passed
     *
     * @test
     * @covers \Kohana\Route::__construct
     */
    public function test_constructor_only_changes_custom_regex_if_passed($uri, $uri2)
    {
        $route = new Route($uri, []);

        $reflection = new ReflectionClass($route);
        $property = $reflection->getProperty('_regex');
        $property->setAccessible(true);
        $this->assertSame([], $property->getValue($route));

        $route = new Route($uri2, null);

        $reflection = new ReflectionClass($route);
        $property = $reflection->getProperty('_regex');
        $property->setAccessible(true);

        $this->assertSame([], $property->getValue($route));
    }

    /**
     * When we pass custom regex to the route's constructor it should it
     * in leu of the default. This does not apply to callback/lambda routes
     *
     * @test
     * @covers \Kohana\Route::__construct
     * @covers \Kohana\Route::compile
     */
    public function test_route_uses_custom_regex_passed_to_constructor()
    {
        $regex = ['id' => '[0-9]{1,2}'];

        $route = new Route('<controller>(/<action>(/<id>))', $regex);

        $reflection = new ReflectionClass($route);
        $property = $reflection->getProperty('_regex');
        $property->setAccessible(true);

        $this->assertSame($regex, $property->getValue($route));

        $reflection = new ReflectionClass($route);
        $property = $reflection->getProperty('_route_regex');
        $property->setAccessible(true);

        $this->assertStringContainsString($regex['id'], $property->getValue($route));
    }

    /**
     * Provider for test_matches_returns_false_on_failure
     *
     * @return array
     */
    public function provider_matches_returns_false_on_failure(): array
    {
        return [
            [
                'projects/(<project_id>/(<controller>(/<action>(/<id>))))',
                'apple/pie'
            ],
        ];
    }

    /**
     * \Kohana\Route::matches() should return false if the route doesn't match against a URI
     *
     * @dataProvider provider_matches_returns_false_on_failure
     *
     * @test
     * @covers \Kohana\Route::matches
     */
    public function test_matches_returns_false_on_failure($uri, $match)
    {
        $route = new Route($uri);

        // Mock a request class with the $match URI
        $stub = $this->get_request_mock($match);

        $this->assertSame(false, $route->matches($stub));
    }

    /**
     * Provider for test_matches_returns_array_of_parameters_on_successful_match
     *
     * @return array
     */
    public function provider_matches_returns_array_of_parameters_on_successful_match(): array
    {
        return [
            [
                '(<controller>(/<action>(/<id>)))',
                'welcome/index',
                'Welcome',
                'index',
            ],
        ];
    }

    /**
     * \Kohana\Route::matches() should return an array of parameters when a match is made
     * An parameters that are not matched should not be present in the array of matches
     *
     * @dataProvider provider_matches_returns_array_of_parameters_on_successful_match
     *
     * @test
     * @covers \Kohana\Route::matches
     */
    public function test_matches_returns_array_of_parameters_on_successful_match($uri, $m, $c, $a)
    {
        $route = new Route($uri);

        // Mock a request class with the $m URI
        $request = $this->get_request_mock($m);

        $matches = $route->matches($request);

        $this->assertIsArray($matches);
        $this->assertArrayHasKey('controller', $matches);
        $this->assertArrayHasKey('action', $matches);
        $this->assertArrayNotHasKey('id', $matches);
        // $this->assertSame(5, count($matches));
        $this->assertSame($c, $matches['controller']);
        $this->assertSame($a, $matches['action']);
    }

    /**
     * Provider for test_matches_returns_array_of_parameters_on_successful_match
     *
     * @return array
     */
    public function provider_defaults_are_used_if_params_arent_specified(): array
    {
        return [
            [
                '<controller>(/<action>(/<id>))',
                null,
                ['controller' => 'Welcome', 'action' => 'index'],
                'Welcome',
                'index',
                'unit/test/1',
                ['controller' => 'unit', 'action' => 'test', 'id' => '1'],
                'Welcome'
            ],
            [
                '(<controller>(/<action>(/<id>)))',
                null,
                ['controller' => 'welcome', 'action' => 'index'],
                'Welcome',
                'index',
                'unit/test/1',
                ['controller' => 'unit', 'action' => 'test', 'id' => '1'],
                ''
            ],
        ];
    }

    /**
     * Defaults specified with defaults() should be used if their values aren't
     * present in the URI
     *
     * @dataProvider provider_defaults_are_used_if_params_arent_specified
     *
     * @test
     * @covers       \Kohana\Route::matches
     * @throws Exception
     */
    public function test_defaults_are_used_if_params_arent_specified($uri, $regex, $defaults, $c, $a, $test_uri, $test_uri_array, $default_uri)
    {
        $route = new Route($uri, $regex);
        $route->defaults($defaults);

        $this->assertSame($defaults, $route->defaults());

        // Mock a request class
        $request = $this->get_request_mock($default_uri);

        $matches = $route->matches($request);

        $this->assertIsArray($matches);
        $this->assertArrayHasKey('controller', $matches);
        $this->assertArrayHasKey('action', $matches);
        $this->assertArrayNotHasKey('id', $matches);
        // $this->assertSame(4, count($matches));
        $this->assertSame($c, $matches['controller']);
        $this->assertSame($a, $matches['action']);
        $this->assertSame($test_uri, $route->uri($test_uri_array));
        $this->assertSame($default_uri, $route->uri());
    }

    /**
     * Provider for test_optional_groups_containing_specified_params
     *
     * @return array
     */
    public function provider_optional_groups_containing_specified_params(): array
    {
        return [
            /**
             * Specifying this should cause controller and action to show up
             * refs #4113
             */
            [
                '(<controller>(/<action>(/<id>)))',
                ['controller' => 'welcome', 'action' => 'index'],
                ['id' => '1'],
                'welcome/index/1'
            ],
            [
                '<controller>(/<action>(/<id>))',
                ['controller' => 'welcome', 'action' => 'index'],
                ['action' => 'foo'],
                'welcome/foo'
            ],
            [
                '<controller>(/<action>(/<id>))',
                ['controller' => 'welcome', 'action' => 'index'],
                ['action' => 'index'],
                'welcome'
            ],
            /**
             * refs #4630
             */
            [
                'api(/<version>)/const(/<id>)(/<custom>)',
                ['version' => 1],
                null,
                'api/const'
            ],
            [
                'api(/<version>)/const(/<id>)(/<custom>)',
                ['version' => 1],
                ['version' => 9],
                'api/9/const'
            ],
            [
                'api(/<version>)/const(/<id>)(/<custom>)',
                ['version' => 1],
                ['id' => 2],
                'api/const/2'
            ],
            [
                'api(/<version>)/const(/<id>)(/<custom>)',
                ['version' => 1],
                ['custom' => 'x'],
                'api/const/x'
            ],
            [
                '(<controller>(/<action>(/<id>)(/<type>)))',
                ['controller' => 'test', 'action' => 'index', 'type' => 'html'],
                ['type' => 'json'],
                'test/index/json'
            ],
            [
                '(<controller>(/<action>(/<id>)(/<type>)))',
                ['controller' => 'test', 'action' => 'index', 'type' => 'html'],
                ['id' => 123],
                'test/index/123'
            ],
            [
                '(<controller>(/<action>(/<id>)(/<type>)))',
                ['controller' => 'test', 'action' => 'index', 'type' => 'html'],
                ['id' => 123, 'type' => 'html'],
                'test/index/123'
            ],
            [
                '(<controller>(/<action>(/<id>)(/<type>)))',
                ['controller' => 'test', 'action' => 'index', 'type' => 'html'],
                ['id' => 123, 'type' => 'json'],
                'test/index/123/json'
            ],
        ];
    }

    /**
     * When an optional param is specified, the optional params leading up to it
     * must be in the URI.
     *
     * @dataProvider provider_optional_groups_containing_specified_params
     *
     * @ticket 4113
     * @ticket 4630
     * @throws Exception
     */
    public function test_optional_groups_containing_specified_params($uri, $defaults, $params, $expected)
    {
        $route = new Route($uri, null);
        $route->defaults($defaults);

        $this->assertSame($expected, $route->uri($params));
    }

    /**
     * Optional params should not be used if what is passed in is identical
     * to the default.
     *
     * refs #4116
     *
     * @test
     * @covers \Kohana\Route::uri
     * @throws Exception
     */
    public function test_defaults_are_not_used_if_param_is_identical()
    {
        $route = new Route('(<controller>(/<action>(/<id>)))');
        $route->defaults([
            'controller' => 'welcome',
            'action' => 'index'
        ]);

        $this->assertSame('', $route->uri(['controller' => 'welcome']));
        $this->assertSame('welcome2', $route->uri(['controller' => 'welcome2']));
    }

    /**
     * Provider for test_required_parameters_are_needed
     *
     * @return array
     */
    public function provider_required_parameters_are_needed(): array
    {
        return [
            [
                'admin(/<controller>(/<action>(/<id>)))',
                'admin',
                'admin/users/add'
            ],
        ];
    }

    /**
     * This tests that routes with required parameters will not match URIs without them present
     *
     * @dataProvider provider_required_parameters_are_needed
     *
     * @test
     * @covers \Kohana\Route::matches
     */
    public function test_required_parameters_are_needed($uri, $matches_route1, $matches_route2)
    {
        $route = new Route($uri);

        // Mock a request class that will return empty URI
        $request = $this->get_request_mock('');

        $this->assertFalse($route->matches($request));

        // Mock a request class that will return route1
        $request = $this->get_request_mock($matches_route1);

        $matches = $route->matches($request);

        $this->assertIsArray($matches);

        // Mock a request class that will return route2 URI
        $request = $this->get_request_mock($matches_route2);

        $matches = $route->matches($request);

        $this->assertIsArray($matches);
        // $this->assertSame(5, count($matches));
        $this->assertArrayHasKey('controller', $matches);
        $this->assertArrayHasKey('action', $matches);
    }

    /**
     * Provider for test_required_parameters_are_needed
     *
     * @return array
     */
    public function provider_reverse_routing_returns_routes_uri_if_route_is_static(): array
    {
        return [
            [
                'info/about_us',
                null,
                'info/about_us',
                ['some' => 'random', 'params' => 'to confuse']
            ],
        ];
    }

    /**
     * This tests the reverse routing returns the URI specified in the route
     * if it's a static route
     *
     * A static route is a route without any parameters
     *
     * @dataProvider provider_reverse_routing_returns_routes_uri_if_route_is_static
     *
     * @test
     * @covers       \Kohana\Route::uri
     * @throws Exception
     */
    public function test_reverse_routing_returns_routes_uri_if_route_is_static($uri, $regex, $target_uri, $uri_params)
    {
        $route = new Route($uri, $regex);

        $this->assertSame($target_uri, $route->uri($uri_params));
    }

    /**
     * Provider for test_uri_throws_exception_if_required_params_are_missing
     *
     * @return array
     */
    public function provider_uri_throws_exception_if_required_params_are_missing(): array
    {
        return [
            [
                '<controller>(/<action)',
                null,
                ['action' => 'awesome-action']
            ],
            /**
             * Optional params are required when they lead to a specified param
             * refs #4113
             */
            [
                '(<controller>(/<action>))',
                null,
                ['action' => 'awesome-action']
            ],
        ];
    }

    /**
     * When \Kohana\Route::uri is working on a URI that requires certain parameters to be present
     * (i.e. <controller> in '<controller(/<action)') then it should throw an exception
     * if the param was not provided
     *
     * @dataProvider provider_uri_throws_exception_if_required_params_are_missing
     *
     * @test
     * @covers \Kohana\Route::uri
     */
    public function test_uri_throws_exception_if_required_params_are_missing($uri, $regex, $uri_array)
    {
        $route = new Route($uri, $regex);

        $this->expectException('Kohana\Exception');
        $this->expectExceptionMessage('controller');
        $route->uri($uri_array);
    }

    /**
     * Provider for test_uri_fills_required_uri_segments_from_params
     *
     * @return array
     */
    public function provider_uri_fills_required_uri_segments_from_params(): array
    {
        return [
            [
                '<controller>/<action>(/<id>)',
                null,
                'users/edit',
                ['controller' => 'users', 'action' => 'edit'],
                'users/edit/god',
                ['controller' => 'users', 'action' => 'edit', 'id' => 'god']
            ],
        ];
    }

    /**
     * The logic for replacing required segments is separate (but similar) to that for
     * replacing optional segments.
     *
     * This test asserts that \Kohana\Route::uri will replace required segments with provided
     * params
     *
     * @dataProvider provider_uri_fills_required_uri_segments_from_params
     *
     * @test
     * @covers       \Kohana\Route::uri
     * @throws Exception
     */
    public function test_uri_fills_required_uri_segments_from_params($uri, $regex, $uri_string1, $uri_array1, $uri_string2, $uri_array2)
    {
        $route = new Route($uri, $regex);

        $this->assertSame(
            $uri_string1, $route->uri($uri_array1)
        );

        $this->assertSame(
            $uri_string2, $route->uri($uri_array2)
        );
    }

    /**
     * Provides test data for test_composing_url_from_route()
     * @return array
     */
    public function provider_composing_url_from_route(): array
    {
        return [
            [
                '/'
            ],
            [
                '/news/view/42',
                ['controller' => 'news', 'action' => 'view', 'id' => 42]
            ],
            [
                'https://kohana.top/news',
                ['controller' => 'news'],
                'https'
            ],
        ];
    }

    /**
     * Tests \Kohana\Route::url()
     *
     * Checks the URL composed from a specific route via \Kohana\Route::url() shortcut.
     *
     * @test
     * @dataProvider provider_composing_url_from_route
     * @param string $expected
     * @param array|null $params
     * @param mixed $protocol
     * @throws Exception
     * @throws ReflectionException
     */
    public function test_composing_url_from_route(string $expected, array $params = null, $protocol = null)
    {
        Route::set('foobar', '(<controller>(/<action>(/<id>)))')
            ->defaults(['controller' => 'welcome']);

        $this->setEnvironment([
            '_SERVER' => ['HTTP_HOST' => 'kohana.top'],
            'Kohana\Kohana::$base_url' => '/',
            'Kohana\Kohana::$index_file' => '',
        ]);

        $this->assertSame($expected, Route::url('foobar', $params, $protocol));
    }

    /**
     * Tests \Kohana\Route::compile()
     *
     * Makes sure that compile will use custom regex if specified
     *
     * @test
     * @covers \Kohana\Route::compile
     */
    public function test_compile_uses_custom_regex_if_specificed()
    {
        $compiled = Route::compile('<controller>(/<action>(/<id>))', [
                'controller' => '[a-z]+',
                'id' => '\d+',
        ]);

        $this->assertSame('#^(?P<controller>[a-z]+)(?:/(?P<action>[^/.,;?\n]++)(?:/(?P<id>\d+))?)?$#uD', $compiled);
    }

    /**
     * Tests \Kohana\Route::is_external(), ensuring the host can return
     * whether internal or external host
     *
     * @throws Exception
     */
    public function test_is_external_route_from_host()
    {
        // Setup local route
        Route::set('internal', 'local/test/route')
            ->defaults([
                'controller' => 'foo',
                'action' => 'bar'
        ]);

        // Setup external route
        Route::set('external', 'local/test/route')
            ->defaults([
                'controller' => 'foo',
                'action' => 'bar',
                'host' => 'https://kohana.top'
        ]);

        // Test internal route
        $this->assertFalse(Route::get('internal')->is_external());

        // Test external route
        $this->assertTrue(Route::get('external')->is_external());
    }

    /**
     * Provider for test_external_route_includes_params_in_uri
     *
     * @return array
     */
    public function provider_external_route_includes_params_in_uri(): array
    {
        return [
            [
                '<controller>/<action>',
                [
                    'controller' => 'foo',
                    'action' => 'bar',
                    'host' => 'kohana.top'
                ],
                'http://kohana.top/foo/bar'
            ],
            [
                '<controller>/<action>',
                [
                    'controller' => 'foo',
                    'action' => 'bar',
                    'host' => 'https://kohana.top'
                ],
                'https://kohana.top/foo/bar'
            ],
            [
                'foo/bar',
                [
                    'controller' => 'foo',
                    'host' => 'https://kohana.top'
                ],
                'https://kohana.top/foo/bar'
            ],
        ];
    }

    /**
     * Tests the external route include route parameters
     *
     * @dataProvider provider_external_route_includes_params_in_uri
     * @throws Exception
     */
    public function test_external_route_includes_params_in_uri($route, $defaults, $expected_uri)
    {
        Route::set('test', $route)
            ->defaults($defaults);

        $this->assertSame($expected_uri, Route::get('test')->uri());
    }

    /**
     * Provider for test_route_filter_modify_params
     *
     * @return array
     */
    public function provider_route_filter_modify_params(): array
    {
        return [
            [
                '<controller>/<action>',
                ['controller' => 'Test', 'action' => 'same'],
                ['Kohana\Tests\Fixture\RouteHolder', 'route_filter_modify_params_array'],
                'test/different',
                ['controller' => 'Test', 'action' => 'modified']
            ],
            [
                '<controller>/<action>',
                ['controller' => 'test', 'action' => 'same'],
                ['Kohana\Tests\Fixture\RouteHolder', 'route_filter_modify_params_false'],
                'test/fail',
                false
            ],
        ];
    }

    /**
     * Tests that route filters can modify parameters
     *
     * @covers       \Kohana\Route::filter
     * @dataProvider provider_route_filter_modify_params
     * @throws Exception
     */
    public function test_route_filter_modify_params($route, $defaults, $filter, $uri, $expected_params)
    {
        $route = new Route($route);

        // Mock a request class
        $request = $this->get_request_mock($uri);

        $params = $route->defaults($defaults)->filter($filter)->matches($request);

        $this->assertSame($expected_params, $params);
    }

    /**
     * Provides test data for test_route_uri_encode_parameters
     *
     * @return array
     */
    public function provider_route_uri_encode_parameters(): array
    {
        return [
            [
                'article',
                'blog/article/<article_name>',
                ['controller' => 'home', 'action' => 'index'],
                'article_name',
                'Article name with special chars \\ ##',
                'blog/article/Article%20name%20with%20special%20chars%20\\%20%23%23'
            ],
        ];
    }

    /**
     * http://dev.kohanaframework.org/issues/4079
     *
     * @test
     * @covers       \Kohana\Route::get
     * @ticket 4079
     * @dataProvider provider_route_uri_encode_parameters
     * @throws Exception
     */
    public function test_route_uri_encode_parameters($name, $uri_callback, $defaults, $uri_key, $uri_value, $expected)
    {
        Route::set($name, $uri_callback)->defaults($defaults);

        $get_route_uri = Route::get($name)->uri([$uri_key => $uri_value]);

        $this->assertSame($expected, $get_route_uri);
    }

    /**
     * Get a mock object of the Request class with a mocked `uri` method.
     *
     * We are also mocking `method` method as it conflicts with newer PHPUnit,
     * in order to avoid the fatal errors
     *
     * @param string $uri
     * @return Request&MockObject
     */
    public function get_request_mock(string $uri)
    {
        // Mock a request class with the $uri URI
        $request = $this->getMockBuilder('Kohana\Request')
            ->onlyMethods(['uri', 'method'])
            ->setConstructorArgs([$uri])
            ->getMock();

        // mock `uri` method
        $request->expects($this->any())
            ->method('uri')
            // \Kohana\Request::uri() called by \Kohana\Route::matches() in the tests will return $uri
            ->will($this->returnValue($uri));

        // also mock `method` method
        $request->expects($this->any())
            ->method('method')
            ->withAnyParameters();

        return $request;
    }

}

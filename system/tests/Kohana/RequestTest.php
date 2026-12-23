<?php

namespace Kohana\Tests;

use Kohana\Exception;
use Kohana\Request;
use Kohana\Request\Client;
use Kohana\Request\Exception as RequestException;
use ReflectionException;
use Kohana\Kohana;
use Kohana\Num;
use Kohana\Request\Client\External;
use Kohana\Request\Client\Internal;
use Kohana\Request\Client\Stream;
use Kohana\Route;
use Kohana\Tests\Request\HeaderSpyingRequestClientExternal;
use Kohana\Tests\Request\RequestTestDummy;
use Kohana\Unittest\TestCase;

/**
 * Unit tests for request class
 *
 * @group kohana
 * @group kohana.core
 * @group kohana.core.request
 *
 * @package    Kohana
 * @category   Tests
 * @author     Kohana Team
 * @author     BRMatt <matthew@sigswitch.com>
 * @copyright  (c) 2008-2012 Kohana Team
 * @license    https://kohana.top/license
 */
class RequestTest extends TestCase
{
    protected $_inital_request;

    /**
     * @throws Exception
     * @throws ReflectionException
     */
    // @codingStandardsIgnoreStart
    public function setUp(): void
    // @codingStandardsIgnoreEnd
    {
        parent::setUp();
        Kohana::$config->load('url')->set('trusted_hosts', ['localhost']);
        $this->_initial_request = Request::$initial;
        Request::$initial = new Request('/');
    }

    // @codingStandardsIgnoreStart
    public function tearDown(): void
    // @codingStandardsIgnoreEnd
    {
        Request::$initial = $this->_initial_request;
        parent::tearDown();
    }

    /**
     * @throws ReflectionException
     * @throws RequestException
     * @throws Exception
     */
    public function test_initial()
    {
        $this->setEnvironment([
            'Kohana\Request::$initial' => null,
            'Kohana\Request::$client_ip' => null,
            'Kohana\Request::$user_agent' => null,
            '_SERVER' => [
                'HTTPS' => null,
                'PATH_INFO' => '/',
                'HTTP_REFERER' => 'http://example.com/',
                'HTTP_USER_AGENT' => 'whatever (Mozilla 5.0/compatible)',
                'REMOTE_ADDR' => '127.0.0.1',
                'REQUEST_METHOD' => 'GET',
                'HTTP_X_REQUESTED_WITH' => 'ajax-or-something',
            ],
            '_GET' => [],
            '_POST' => [],
        ]);

        $request = Request::factory();

        $this->assertEquals(Request::$initial, $request);

        $this->assertEquals('127.0.0.1', Request::$client_ip);

        $this->assertEquals('whatever (Mozilla 5.0/compatible)', Request::$user_agent);

        $this->assertEquals('HTTP/1.1', $request->protocol());

        $this->assertEquals('http://example.com/', $request->referrer());

        $this->assertEquals('ajax-or-something', $request->requested_with());

        $this->assertEquals([], $request->query());

        $this->assertEquals([], $request->post());
    }

    /**
     * Provides malformed server-detected URIs for testDetectedUriIsInternal().
     *
     * @return array
     */
    public function providerDetectedUriIsInternal(): array
    {
        return [
            ['/http://evil.example/fetch', '/http/evil.example/fetch'],
            ['http://evil.example/fetch', 'http/evil.example/fetch'],
        ];
    }

    /**
     * A URI coming from the server environment is always internal, even when it retains a URL scheme, so front
     * controllers cannot become open proxies.
     *
     * @dataProvider providerDetectedUriIsInternal
     * @param string $pathInfo
     * @param string $expected
     * @return void
     * @throws Exception
     * @throws ReflectionException
     * @throws RequestException
     */
    public function testDetectedUriIsInternal(string $pathInfo, string $expected): void
    {
        $this->setEnvironment([
            'Kohana\Request::$initial' => null,
            '_SERVER' => ['PATH_INFO' => $pathInfo, 'REQUEST_METHOD' => 'GET'],
            '_GET' => [],
            '_POST' => [],
        ]);

        $this->assertSame($expected, Request::detect_uri());
        $this->assertFalse(Request::factory()->is_external());
    }

    /**
     * Provides the data for test_create()
     * @return  array
     */
    public function provider_create(): array
    {
        return [
            ['foo/bar', 'Kohana\Request\Client\Internal'],
            ['http://google.com', 'Kohana\Request\Client\External'],
        ];
    }

    /**
     * Ensures the created request is initialized with the correct client
     *
     * @test
     * @dataProvider provider_create
     * @throws Exception
     */
    public function test_create($uri, $client_class)
    {
        $request = Request::factory($uri);

        $this->assertInstanceOf($client_class, $request->client());
    }

    /**
     * Ensure that parameters can be read
     *
     * @test
     * @throws Exception
     * @throws ReflectionException
     */
    public function test_param()
    {
        // Resolve the dummy controller from the test namespace instead of App\Controller
        $this->setEnvironment(['Kohana\Request::$baseClass' => 'Kohana\\Tests\\Request']);

        $route = new Route('(<controller>(/<action>(/<id>)))');

        $uri = 'RequestTestDummy/foobar/some_id';
        $request = Request::factory($uri, [], [$route]);

        // We need to execute the request before it has matched a route
        $response = $request->execute();
        $controller = new RequestTestDummy($request, $response);

        $this->assertSame(200, $response->status());
        $this->assertSame($controller->get_expected_response(), $response->body());
        $this->assertArrayHasKey('id', $request->param());
        $this->assertArrayNotHasKey('foo', $request->param());
        $this->assertEquals($request->uri(), $uri);

        // Ensure the params do not contain contamination from controller, action, route, URI etc.
        $params = $request->param();

        // Test for illegal components
        $this->assertArrayNotHasKey('controller', $params);
        $this->assertArrayNotHasKey('action', $params);
        $this->assertArrayNotHasKey('directory', $params);
        $this->assertArrayNotHasKey('uri', $params);
        $this->assertArrayNotHasKey('route', $params);

        $route = new Route('(<uri>)', ['uri' => '.+']);
        $route->defaults([
            'controller' => 'RequestTestDummy',
            'action' => 'foobar'
        ]);
        $request = Request::factory('RequestTestDummy', [], [$route]);

        // We need to execute the request before it has matched a route
        $response = $request->execute();
        $controller = new RequestTestDummy($request, $response);

        $this->assertSame(200, $response->status());
        $this->assertSame($controller->get_expected_response(), $response->body());
        $this->assertSame('RequestTestDummy', $request->param('uri'));
    }

    /**
     * Tests \Kohana\Request::method()
     *
     * @test
     * @throws Exception
     */
    public function test_method()
    {
        $request = Request::factory('foo/bar');

        $this->assertEquals('GET', $request->method());
        $this->assertSame($request, $request->method('post'));
        $this->assertSame('POST', $request->method());
    }

    /**
     * Tests \Kohana\Request::route()
     *
     * @test
     * @throws Exception
     */
    public function test_route()
    {
        $request = Request::factory(); // This should always match something, no matter what changes people make
        // We need to execute the request before it has matched a route
        try {
            $request->execute();
        } catch (\Exception $e) {

        }

        $this->assertInstanceOf('Kohana\Route', $request->route());
    }

    /**
     * Tests \Kohana\Request::route()
     *
     * @test
     * @throws Exception
     */
    public function test_route_is_not_set_before_execute()
    {
        $request = Request::factory(); // This should always match something, no matter what changes people make
        // The route should be null since the request has not been executed yet
        $this->assertNull($request->route());
    }

    /**
     * Provides test data for \Kohana\Request::url()
     * @return array
     */
    public function provider_url(): array
    {
        return [
            ['foo/bar', 'http', 'http://localhost/kohana/foo/bar'],
            ['foo', 'http', 'http://localhost/kohana/foo'],
            ['http://www.google.com', 'http', 'http://www.google.com'],
            ['0', 'http', 'http://localhost/kohana/0'],
        ];
    }

    /**
     * Tests \Kohana\Request::url()
     *
     * @test
     * @dataProvider provider_url
     * @covers       Request::url
     * @param string $uri the URI to use
     * @param string $protocol the protocol to use
     * @param string $expected The string we expect
     * @throws Exception
     * @throws ReflectionException
     * @throws RequestException
     */
    public function test_url(string $uri, string $protocol, string $expected)
    {
        if (!isset($_SERVER['argc'])) {
            $_SERVER['argc'] = 1;
        }

        $this->setEnvironment([
            'Kohana\Kohana::$base_url' => '/kohana/',
            '_SERVER' => [
                'HTTP_HOST' => 'localhost',
                'argc' => $_SERVER['argc']
            ],
            'Kohana\Kohana::$index_file' => false,
        ]);

        // issue #3967: inject the route so that we don't conflict with the application's default route
        $route = new Route('(<controller>(/<action>))');
        $route->defaults([
            'controller' => 'welcome',
            'action' => 'index',
        ]);

        $this->assertEquals(Request::factory($uri, [], [$route])->url($protocol), $expected);
    }

    /**
     * Data provider for test_set_protocol() test
     *
     * @return array
     */
    public function provider_set_protocol(): array
    {
        return [
            ['http/1.1', 'HTTP/1.1'],
            ['ftp', 'FTP'],
            ['hTTp/1.0', 'HTTP/1.0'],
        ];
    }

    /**
     * Tests the protocol() method
     *
     * @dataProvider provider_set_protocol
     *
     * @param $protocol
     * @param $expected
     * @return void
     * @throws Exception
     * @throws RequestException
     */
    public function test_set_protocol($protocol, $expected)
    {
        $request = Request::factory();

        // Set the supplied protocol
        $result = $request->protocol($protocol);

        // Test the set value
        $this->assertSame($expected, $request->protocol());

        // Test the return value
        $this->assertTrue($request instanceof $result);
    }

    /**
     * Provides data for test_post_max_size_exceeded()
     *
     * @return  array
     * @throws Exception
     */
    public function provider_post_max_size_exceeded(): array
    {
        // Get the post max size
        $post_max_size = (int) Num::bytes(ini_get('post_max_size'));

        return [
            [$post_max_size + 200000, true],
            [$post_max_size - 20, false],
            [$post_max_size, false],
        ];
    }

    /**
     * Tests the post_max_size_exceeded() method
     *
     * @dataProvider provider_post_max_size_exceeded
     *
     * @param int $content_length content_length
     * @param bool $expected expected
     * @return  void
     * @throws Exception
     */
    public function test_post_max_size_exceeded(int $content_length, bool $expected)
    {
        // Ensure the request method is set to POST
        Request::$initial->method(\Kohana\HTTP\Request::POST);

        // Set the content length
        $_SERVER['CONTENT_LENGTH'] = $content_length;

        // Test the post_max_size_exceeded() method
        $this->assertSame(Request::post_max_size_exceeded(), $expected);
    }

    /**
     * Provides data for test_uri_only_trimed_on_internal()
     *
     * @return  array
     * @throws RequestException
     */
    public function provider_uri_only_trimed_on_internal(): array
    {
        // issue #3967: inject the route so that we don't conflict with the application's default route
        $route = new Route('(<controller>(/<action>))');
        $route->defaults([
            'controller' => 'welcome',
            'action' => 'index',
        ]);

        $old_request = Request::$initial;
        Request::$initial = new Request('', [], [$route]);

        $result = [
            [new Request('http://www.google.com'), 'http://www.google.com'],
            [new Request('http://www.google.com/'), 'http://www.google.com/'],
            [new Request('foo/bar/'), 'foo/bar'],
            [new Request('foo/bar'), 'foo/bar'],
            [new Request('/0'), '0'],
            [new Request('0'), '0'],
            [new Request('/'), '/'],
            [new Request(''), '/'],
        ];

        Request::$initial = $old_request;
        return $result;
    }

    /**
     * Tests that the URI supplied to Request is only trimed
     * for internal requests.
     *
     * @dataProvider provider_uri_only_trimed_on_internal
     *
     * @return void
     */
    public function test_uri_only_trimed_on_internal(Request $request, $expected)
    {
        $this->assertSame($request->uri(), $expected);
    }

    /**
     * Data provider for test_options_set_to_external_client()
     *
     * @return  array
     */
    public function provider_options_set_to_external_client(): array
    {
        return [
            [
                [
                    CURLOPT_PROXYPORT => 8080,
                    CURLOPT_PROXYTYPE => CURLPROXY_HTTP,
                    CURLOPT_VERBOSE => true
                ],
                [
                    CURLOPT_PROXYPORT => 8080,
                    CURLOPT_PROXYTYPE => CURLPROXY_HTTP,
                    CURLOPT_VERBOSE => true
                ]
            ],
        ];
    }

    /**
     * Test for \Kohana\Request\Client\External::options() to ensure options can be set to the external client (for
     * cURL).
     *
     * @dataProvider provider_options_set_to_external_client
     * @param array $settings settings
     * @param array $expected expected
     * @return void
     * @throws RequestException
     */
    public function test_options_set_to_external_client(array $settings, array $expected)
    {
        $request_client = External::factory([], 'Kohana\Request\Client\Curl');

        // Test for empty array
        $this->assertSame([], $request_client->options());

        // Test that set works as expected
        $this->assertSame($request_client->options($settings), $request_client);

        // Test that each setting is present and returned
        foreach ($expected as $key => $value) {
            $this->assertSame($request_client->options($key), $value);
        }
    }

    /**
     * Provides data for test_headers_get()
     *
     * @return  array
     * @throws RequestException
     */
    public function provider_headers_get(): array
    {
        $x_powered_by = 'Kohana Unit Test';
        $content_type = 'application/x-www-form-urlencoded';
        $request = new Request('foo/bar', [], []);

        return [
            [
                $request->headers([
                    'x-powered-by' => $x_powered_by,
                    'content-type' => $content_type
                ]),
                [
                    'x-powered-by' => $x_powered_by,
                    'content-type' => $content_type
                ]
            ],
        ];
    }

    /**
     * Tests getting headers from the Request object
     *
     * @dataProvider provider_headers_get
     *
     * @param Request $request request to test
     * @param array $headers headers to test against
     * @return  void
     */
    public function test_headers_get(Request $request, array $headers)
    {
        foreach ($headers as $key => $expected_value) {
            $this->assertSame((string) $request->headers($key), $expected_value);
        }
    }

    /**
     * Provides data for test_headers_set
     *
     * @return  array
     */
    public function provider_headers_set(): array
    {
        return [
            [
                [
                    'content-type' => 'application/x-www-form-urlencoded',
                    'x-test-header' => 'foo'
                ],
                "Content-Type: application/x-www-form-urlencoded\r\nX-Test-Header: foo\r\n\r\n"
            ],
            [
                [
                    'content-type' => 'application/json',
                    'x-powered-by' => 'kohana'
                ],
                "Content-Type: application/json\r\nX-Powered-By: kohana\r\n\r\n"
            ],
        ];
    }

    /**
     * Tests the setting of headers to the request object
     *
     * @dataProvider provider_headers_set
     *
     * @param array $headers header(s) to set to the request object
     * @param string $expected expected http header
     * @return  void
     */
    public function test_headers_set(array $headers, string $expected)
    {
        $request = new Request('');
        $request->headers($headers);
        $this->assertSame($expected, (string) $request->headers());
    }

    /**
     * Provides test data for test_query_parameter_parsing()
     *
     * @return  array
     */
    public function provider_query_parameter_parsing(): array
    {
        return [
            [
                'foo/bar',
                ['foo' => 'bar', 'sna' => 'fu'],
                [
                    'foo' => 'bar',
                    'sna' => 'fu'
                ]
            ],
            [
                'foo/bar?john=wayne&peggy=sue',
                ['foo' => 'bar', 'sna' => 'fu'],
                [
                    'john' => 'wayne',
                    'peggy' => 'sue',
                    'foo' => 'bar',
                    'sna' => 'fu'
                ]
            ],
            [
                'http://host.tld/foo/bar?john=wayne&peggy=sue',
                ['foo' => 'bar', 'sna' => 'fu'],
                [
                    'john' => 'wayne',
                    'peggy' => 'sue',
                    'foo' => 'bar',
                    'sna' => 'fu'
                ]
            ],
        ];
    }

    /**
     * Tests that query parameters are parsed correctly
     *
     * @dataProvider provider_query_parameter_parsing
     *
     * @param string $url URL
     * @param array $query query
     * @param array $expected expected
     * @return  void
     * @throws RequestException
     */
    public function test_query_parameter_parsing(string $url, array $query, array $expected)
    {
        Request::$initial = null;

        $request = new Request($url);

        foreach ($query as $key => $value) {
            $request->query($key, $value);
        }

        $this->assertSame($expected, $request->query());
    }

    /**
     * Tests that query parameters are parsed correctly
     *
     * @dataProvider provider_query_parameter_parsing
     *
     * @param string $url URL
     * @param array $query query
     * @param array $expected expected
     * @return  void
     * @throws RequestException
     */
    public function test_query_parameter_parsing_in_subrequest(string $url, array $query, array $expected)
    {
        Request::$initial = new Request('');

        $request = new Request($url);

        foreach ($query as $key => $value) {
            $request->query($key, $value);
        }

        $this->assertSame($expected, $request->query());
    }

    /**
     * Provides data for test_client
     *
     * @return  array
     */
    public function provider_client(): array
    {
        $internal_client = new Internal;
        $external_client = new Stream;

        return [
            [
                new Request('https://kohana.top'),
                $internal_client,
                $internal_client
            ],
            [
                new Request('foo/bar'),
                $external_client,
                $external_client
            ],
        ];
    }

    /**
     * Tests the getter/setter for request client
     *
     * @dataProvider provider_client
     *
     * @param   Request $request
     * @param   Client $client
     * @param   Client $expected
     * @return  void
     */
    public function test_client(Request $request, Client $client, Client $expected)
    {
        $request->client($client);
        $this->assertSame($expected, $request->client());
    }

    /**
     * Tests that the Request constructor passes client params on to the
     * \Kohana\Request\Client once created.
     *
     * @throws Exception
     */
    public function test_passes_client_params()
    {
        $request = Request::factory('http://example.com/', [
                'follow' => true,
                'strict_redirect' => false
        ]);

        $client = $request->client();

        $this->assertTrue($client->follow());
        $this->assertFalse($client->strict_redirect());
    }

    /**
     * Tests correctness request content-length header after calling render
     *
     * @throws Exception
     */
    public function test_content_length_after_render()
    {
        $request = Request::factory('https://example.org/post')
            ->client(new HeaderSpyingRequestClientExternal)
            ->method(Request::POST)
            ->post(['aaa' => 'bbb']);

        $request->render();

        $request->execute();

        $headers = $request->client()->get_received_request_headers();

        $this->assertEquals(strlen($request->body()), $headers['content-length']);
    }

    /**
     * Tests correctness request content-length header after calling render
     * and changing post
     *
     * @throws Exception
     */
    public function test_content_length_after_changing_post()
    {
        $request = Request::factory('https://example.org/post')
            ->client(new HeaderSpyingRequestClientExternal)
            ->method(Request::POST)
            ->post(['aaa' => 'bbb']);

        $request->render();

        $request->post(['one' => 'one', 'two' => 'two', 'three' => 'three']);

        $request->execute();

        $headers = $request->client()->get_received_request_headers();

        $this->assertEquals(strlen($request->body()), $headers['content-length']);
    }

}

// End RequestTest

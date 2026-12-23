<?php

namespace Kohana\Tests;

use Kohana\Exception;
use Kohana\HTTP;
use Kohana\HTTP\Exception\Redirect;
use Kohana\Kohana;
use Kohana\Request;
use Kohana\Unittest\TestCase;
use ReflectionException;

/**
 * Tests HTTP
 *
 * @group kohana
 * @group kohana.core
 * @group kohana.core.http
 *
 * @package    Kohana
 * @category   Tests
 * @author     Kohana Team
 * @copyright  (c) 2008-2012 Kohana Team
 * @license    https://kohana.top/license
 */
class HTTPTest extends TestCase
{
    protected $_inital_request;

    /**
     * Sets up the environment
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
            'www\.example\.com'
        ]);
        $this->_initial_request = Request::$initial;
        Request::$initial = new Request('/');
    }

    /**
     * Tears down whatever is set up
     *
     * @throws Exception
     * @throws ReflectionException
     */
    // @codingStandardsIgnoreStart
    public function tearDown(): void
    // @codingStandardsIgnoreEnd
    {
        Request::$initial = $this->_initial_request;
        parent::tearDown();
    }

    // @codingStandardsIgnoreStart
    /**
     * Defaults for this test
     * @var array
     */
    // @codingStandardsIgnoreStart
    protected $environmentDefault = [
        'Kohana\Kohana::$base_url' => '/kohana/',
        'Kohana\Kohana::$index_file' => 'index.php',
        'HTTP_HOST' => 'www.example.com',
    ];

    // @codingStandardsIgnoreEnd
    /**
     * Provides test data for test_attributes()
     *
     * @return array
     */
    public function provider_redirect(): array
    {
        return [
            [
                'http://www.example.org/',
                301,
                'Kohana\HTTP\Exception\Status301',
                'http://www.example.org/'
            ],
            [
                '/page_one',
                302,
                'Kohana\HTTP\Exception\Status302',
                'http://www.example.com/kohana/index.php/page_one'
            ],
            [
                'page_two',
                303,
                'Kohana\HTTP\Exception\Status303',
                'http://www.example.com/kohana/index.php/page_two'
            ],
        ];
    }

    /**
     * Tests \Kohana\HTTP::redirect()
     *
     * @test
     * @dataProvider provider_redirect
     * @param string $location Location to redirect to
     * @param int $code HTTP Code to use for the redirect
     * @param string $expected_exception Expected exception
     * @param string $expected_location Expected exception
     * @throws Exception
     */
    public function test_redirect(string $location, int $code, string $expected_exception, string $expected_location)
    {
        try {
            HTTP::redirect($location, $code);
        } catch (Redirect $e) {
            $response = $e->get_response();

            $this->assertInstanceOf($expected_exception, $e);
            $this->assertEquals($expected_location, $response->headers('Location'));

            return;
        }
    }

    /**
     * Provides test data for test_request_headers
     *
     * @return array
     */
    public function provider_request_headers(): array
    {
        return [
            [
                [
                    'CONTENT_TYPE' => 'text/html; charset=utf-8',
                    'CONTENT_LENGTH' => '3547',
                    'HTTP_ACCEPT' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
                    'HTTP_ACCEPT_ENCODING' => 'gzip, deflate, sdch',
                    'HTTP_ACCEPT_LANGUAGE' => 'en-US,en;q=0.8,fr;q=0.6,hy;q=0.4',
                ],
                [
                    'content-type' => 'text/html; charset=utf-8',
                    'content-length' => '3547',
                    'accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
                    'accept-encoding' => 'gzip, deflate, sdch',
                    'accept-language' => 'en-US,en;q=0.8,fr;q=0.6,hy;q=0.4',
                ]
            ],
            [
                [
                    'HTTP_WEIRD_HTTP_HEADER' => 'A weird value for a weird header',
                ],
                [
                    'weird-http-header' => 'A weird value for a weird header',
                ]
            ],
        ];
    }

    /**
     * Tests \Kohana\HTTP::request_headers()
     *
     * \Kohana\HTTP::request_headers relies on the $_SERVER superglobal if the function
     * `apache_request_headers` or the PECL `http` extension are not available.
     *
     * The test feeds the $_SERVER superglobal with the test cases' datasets
     * and then restores the $_SERVER superglobal so that it does not affect
     * other tests.
     *
     * @test
     * @dataProvider provider_request_headers
     * @param array  $server_globals      globals to feed $_SERVER
     * @param array  $expected_headers    Expected, cleaned HTTP headers
     */
    public function test_request_headers(array $server_globals, array $expected_headers)
    {
        // save the $_SERVER super-global into temporary local var
        $tmp_server = $_SERVER;

        $_SERVER = array_replace_recursive($_SERVER, $server_globals);
        $headers = HTTP::request_headers();

        $actual_headers = array_intersect_key($headers->getArrayCopy(), $expected_headers);

        $this->assertSame($expected_headers, $actual_headers);

        // revert the super-global to its previous state
        $_SERVER = $tmp_server;
    }

}

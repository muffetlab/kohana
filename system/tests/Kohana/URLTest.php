<?php

namespace Kohana\Tests;

use Kohana\Exception;
use Kohana\Request\Exception as RequestException;
use ReflectionException;
use Kohana\Kohana;
use Kohana\Request;
use Kohana\URL;
use Kohana\Unittest\TestCase;

/**
 * Tests URL
 *
 * @group kohana
 * @group kohana.core
 * @group kohana.core.url
 *
 * @package    Kohana
 * @category   Tests
 * @author     Kohana Team
 * @author     BRMatt <matthew@sigswitch.com>
 * @copyright  (c) 2008-2012 Kohana Team
 * @license    https://kohana.top/license
 */
class URLTest extends TestCase
{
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
            'example\.com',
            'example\.org'
        ]);
    }

    /**
     * Default values for the environment, see setEnvironment
     * @var array
     */
    // @codingStandardsIgnoreStart
    protected $environmentDefault = [
        'Kohana\Kohana::$base_url' => '/kohana/',
        'Kohana\Kohana::$index_file' => 'index.php',
        'HTTP_HOST' => 'example.com',
        '_GET' => [],
    ];

    // @codingStandardsIgnoreEnd

    /**
     * Provides test data for testBase().
     *
     * @return array
     * @throws Exception
     * @throws RequestException
     */
    public function provider_base(): array
    {
        return [
            // $protocol, $index, $expected, $environment
            // Test with different combinations of parameters for max code coverage
            [
                null,
                false,
                '/kohana/'
            ],
            [
                'http',
                false,
                'http://example.com/kohana/'
            ],
            [
                null,
                true,
                '/kohana/index.php/'
            ],
            [
                null,
                true,
                '/kohana/index.php/'
            ],
            [
                'http',
                true,
                'http://example.com/kohana/index.php/'
            ],
            [
                'https',
                true,
                'https://example.com/kohana/index.php/'
            ],
            [
                'ftp',
                true,
                'ftp://example.com/kohana/index.php/'
            ],
            // Test for automatic protocol detection, protocol = true
            [
                true,
                true,
                'cli://example.com/kohana/index.php/',
                [
                    'HTTPS' => false,
                    'Kohana\Request::$initial' => Request::factory('/')->protocol('cli')
                ]
            ],
            // Change base URL
            [
                'https',
                false,
                'https://example.com/kohana/',
                [
                    'Kohana\Kohana::$base_url' => 'omglol://example.com/kohana/'
                ]
            ],
            // Use port in base URL, issue #3307
            [
                'http',
                false,
                'http://example.com:8080/',
                [
                    'Kohana\Kohana::$base_url' => 'example.com:8080/'
                ]
            ],
            // Use protocol from base URL if none specified
            [
                null,
                false,
                'http://www.example.com/',
                [
                    'Kohana\Kohana::$base_url' => 'http://www.example.com/'
                ]
            ],
            // Use HTTP_HOST before SERVER_NAME
            [
                'http',
                false,
                'http://example.com/kohana/',
                [
                    'HTTP_HOST' => 'example.com',
                    'SERVER_NAME' => 'example.org'
                ]
            ],
            // Use SERVER_NAME if HTTP_HOST DNX
            [
                'http',
                false,
                'http://example.org/kohana/',
                [
                    'HTTP_HOST' => null,
                    'SERVER_NAME' => 'example.org'
                ]
            ],
        ];
    }

    /**
     * Tests \Kohana\URL::base()
     *
     * @test
     * @dataProvider provider_base
     * @param mixed $protocol Parameter for Url::base()
     * @param bool $index Parameter for Url::base()
     * @param string $expected Expected URL
     * @param array $environment Array of environment vars to change
     * @see URLTest::setEnvironment()
     * @throws Exception
     * @throws ReflectionException
     */
    public function testBase($protocol, bool $index, string $expected, array $environment = [])
    {
        $this->setEnvironment($environment);

        $this->assertSame(
            $expected, URL::base($protocol, $index)
        );
    }

    /**
     * Provides test data for testSite().
     *
     * @return array
     */
    public function provider_site(): array
    {
        return [
            [
                '',
                null,
                '/kohana/index.php/'
            ],
            [
                '',
                'http',
                'http://example.com/kohana/index.php/'
            ],
            [
                'my/site',
                null,
                '/kohana/index.php/my/site'
            ],
            [
                'my/site',
                'http',
                'http://example.com/kohana/index.php/my/site'
            ],
            // @ticket #3110
            [
                'my/site/page:5',
                null,
                '/kohana/index.php/my/site/page:5'
            ],
            [
                'my/site/page:5',
                'http',
                'http://example.com/kohana/index.php/my/site/page:5'
            ],
            [
                'my/site?var=asd&kohana=awesome',
                null,
                '/kohana/index.php/my/site?var=asd&kohana=awesome'
            ],
            [
                'my/site?var=asd&kohana=awesome',
                'http',
                'http://example.com/kohana/index.php/my/site?var=asd&kohana=awesome'
            ],
            [
                '?kohana=awesome&life=good',
                null,
                '/kohana/index.php/?kohana=awesome&life=good'
            ],
            [
                '?kohana=awesome&life=good',
                'http',
                'http://example.com/kohana/index.php/?kohana=awesome&life=good'
            ],
            [
                '?kohana=awesome&life=good#fact',
                null,
                '/kohana/index.php/?kohana=awesome&life=good#fact'
            ],
            [
                '?kohana=awesome&life=good#fact',
                'http',
                'http://example.com/kohana/index.php/?kohana=awesome&life=good#fact'
            ],
            [
                'some/long/route/goes/here?kohana=awesome&life=good#fact',
                null,
                '/kohana/index.php/some/long/route/goes/here?kohana=awesome&life=good#fact'
            ],
            [
                'some/long/route/goes/here?kohana=awesome&life=good#fact',
                'http',
                'http://example.com/kohana/index.php/some/long/route/goes/here?kohana=awesome&life=good#fact'
            ],
            [
                '/route/goes/here?kohana=awesome&life=good#fact',
                'https',
                'https://example.com/kohana/index.php/route/goes/here?kohana=awesome&life=good#fact'
            ],
            [
                '/route/goes/here?kohana=awesome&life=good#fact',
                'ftp',
                'ftp://example.com/kohana/index.php/route/goes/here?kohana=awesome&life=good#fact'
            ],
        ];
    }

    /**
     * Tests \Kohana\URL::site()
     *
     * @test
     * @dataProvider provider_site
     * @param string $uri URI to use
     * @param mixed $protocol Protocol to use
     * @param string $expected Expected result
     * @param array $environment Array of environment vars to set
     * @throws Exception
     * @throws ReflectionException
     */
    public function testSite(string $uri, $protocol, string $expected, array $environment = [])
    {
        $this->setEnvironment($environment);

        $this->assertSame(
            $expected, URL::site($uri, $protocol)
        );
    }

    /**
     * Provides test data for test_site_url_encode_uri()
     * See issue #2680
     *
     * @return array
     */
    public function provider_site_url_encode_uri(): array
    {
        $provider = [
            ['test', 'encode'],
            ['test', 'éñçø∂ë∂'],
            ['†éß†', 'encode'],
            ['†éß†', 'éñçø∂ë∂', 'µåñ¥'],
        ];

        foreach ($provider as $i => $params) {
            // Every non-ASCII character except for forward slash should be encoded...
            $expected = implode('/', array_map('rawurlencode', $params));

            // ... from a URI that is not encoded
            $uri = implode('/', $params);

            $provider[$i] = ["/kohana/index.php/$expected", $uri];
        }

        return $provider;
    }

    /**
     * Tests \Kohana\URL::site for proper URL encoding when working with non-ASCII characters.
     *
     * @test
     * @dataProvider provider_site_url_encode_uri
     * @throws Exception
     */
    public function test_site_url_encode_uri($expected, $uri)
    {
        $this->assertSame($expected, URL::site($uri, false));
    }

    /**
     * Provides test data for test_title()
     * @return array
     */
    public function provider_title(): array
    {
        return [
            // Tests that…
            // Title is converted to lowercase
            [
                'we-shall-not-be-moved',
                'WE SHALL NOT BE MOVED',
                '-'
            ],
            // Excessive white space is removed and replaced with 1 char
            [
                'this-is-it',
                'THIS         IS       IT  ',
                '-'
            ],
            // separator is either - (dash) or _ (underscore) & others are converted to underscores
            [
                'some-title',
                'some title',
                '-'
            ],
            [
                'some_title',
                'some title',
                '_'
            ],
            [
                'some!title',
                'some title',
                '!'
            ],
            [
                'some:title',
                'some title',
                ':'
            ],
            // Numbers are preserved
            [
                '99-ways-to-beat-apple',
                '99 Ways to beat apple',
                '-'
            ],
            // ... with lots of spaces & caps
            [
                '99_ways_to_beat_apple',
                '99    ways   TO beat      APPLE',
                '_'
            ],
            [
                '99-ways-to-beat-apple',
                '99    ways   TO beat      APPLE',
                '-'
            ],
            // Invalid characters are removed
            [
                'each-gbp-is-now-worth-32-usd',
                'Each GBP(£) is now worth 32 USD($)',
                '-'
            ],
            // ... inc. separator
            [
                'is-it-reusable-or-re-usable',
                'Is it reusable or re-usable?',
                '-'
            ],
            // Doing some crazy UTF8 tests
            [
                'espana-wins',
                'España-wins',
                '-',
                true
            ],
        ];
    }

    /**
     * Tests \Kohana\URL::title()
     *
     * @test
     * @dataProvider provider_title
     * @param string $title        Input to convert
     * @param string $separator    Separator to replace invalid characters with
     * @param string $expected     Expected result
     */
    public function test_title(string $expected, string $title, string $separator, $ascii_only = false)
    {
        $this->assertSame(
            $expected, URL::title($title, $separator, $ascii_only)
        );
    }

    /**
     * Provides test data for \Kohana\URL::query()
     * @return array
     */
    public function provider_query(): array
    {
        return [
            [
                [],
                '',
                null
            ],
            [
                ['_GET' => ['test' => 'data']],
                '?test=data',
                null
            ],
            [
                [],
                '?test=data',
                ['test' => 'data']
            ],
            [
                ['_GET' => ['more' => 'data']],
                '?more=data&test=data',
                ['test' => 'data']
            ],
            [
                ['_GET' => ['sort' => 'down']],
                '?test=data',
                ['test' => 'data'],
                false
            ],
            // http://dev.kohanaframework.org/issues/3362
            [
                [],
                '',
                ['key' => null]
            ],
            [
                [],
                '?key=0',
                ['key' => false]
            ],
            [
                [],
                '?key=1',
                ['key' => true]
            ],
            [
                ['_GET' => ['sort' => 'down']],
                '?sort=down&key=1',
                ['key' => true]
            ],
            [
                ['_GET' => ['sort' => 'down']],
                '?sort=down&key=0',
                ['key' => false]
            ],
            // @issue 4240
            [
                ['_GET' => ['foo' => ['a' => 100]]],
                '?foo%5Ba%5D=100&foo%5Bb%5D=bar',
                ['foo' => ['b' => 'bar']]
            ],
            [
                ['_GET' => ['a' => 'a']],
                '?a=b',
                ['a' => 'b']
            ],
        ];
    }

    /**
     * Tests \Kohana\URL::query()
     *
     * @test
     * @dataProvider provider_query
     * @param array $environment Set environment
     * @param string $expected Expected result
     * @param array|null $params Query string
     * @param bool $use_get Combine with GET parameters
     * @throws Exception
     * @throws ReflectionException
     */
    public function testQuery(array $environment, string $expected, ?array $params, bool $use_get = true)
    {
        $this->setEnvironment($environment);

        $this->assertSame(
            $expected, URL::query($params, $use_get)
        );
    }

    /**
     * Provides test data for \Kohana\URL::is_trusted_host()
     * @return array
     */
    public function provider_is_trusted_host(): array
    {
        return [
            // data set #0
            [
                'given-host',
                ['list-of-trusted-hosts'],
                false
            ],
            // data set #1
            [
                'given-host',
                ['given-host', 'example\.com'],
                true
            ],
            // data set #2
            [
                'www.kohanaframework.org',
                ['.*\.kohanaframework\.org'],
                true
            ],
            // data set #3
            [
                'kohanaframework.org',
                ['.*\.kohanaframework\.org'],
                false // because we are requesting a subdomain
            ],
        ];
    }

    /**
     * Tests \Kohana\URL::is_trusted_hosts()
     *
     * @test
     * @dataProvider provider_is_trusted_host
     * @param string $host the given host
     * @param array $trusted_hosts list of trusted hosts
     * @param bool $expected true if host is trusted, false otherwise
     * @throws Exception
     */
    public function test_is_trusted_host(string $host, array $trusted_hosts, bool $expected)
    {
        $this->assertSame(
            $expected, URL::is_trusted_host($host, $trusted_hosts)
        );
    }

    /**
     * Tests if invalid host throws "Invalid host" exception
     *
     * @test
     */
    public function test_if_invalid_host_throws_exception()
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Invalid host <invalid>');

        // set the global HTTP_HOST to <invalid>
        $_SERVER['HTTP_HOST'] = '<invalid>';
        // trigger exception
        URL::base('https');
    }

    /**
     * Tests if untrusted host throws "Untrusted host" exception
     *
     * @test
     */
    public function test_if_untrusted_host_throws_exception()
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Untrusted host untrusted.com');

        // set the global HTTP_HOST to a valid but untrusted host
        $_SERVER['HTTP_HOST'] = 'untrusted.com';
        // trigger exception
        URL::base('https');
    }

}

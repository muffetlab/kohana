<?php

namespace Kohana\Tests;

use Kohana\Exception;
use ReflectionException;

/**
 * Tests Kohana Core
 *
 * @group kohana
 * @group kohana.core
 * @group kohana.core.core
 *
 * @package    Kohana
 * @category   Tests
 * @author     Kohana Team
 * @author     Jeremy Bush <contractfrombelow@gmail.com>
 * @copyright  (c) 2008-2012 Kohana Team
 * @license    https://kohana.top/license
 */
class CoreTest extends \Kohana\Unittest\TestCase
{
    protected $old_modules = [];

    /**
     * Captures the module list as it was before this test
     *
     * @return void
     * @throws Exception
     */
    // @codingStandardsIgnoreStart
    public function setUp(): void
    // @codingStandardsIgnoreEnd
    {
        parent::setUp();
        $this->old_modules = \Kohana\Kohana::modules();
    }

    /**
     * Restores the module list
     *
     * @return void
     * @throws Exception
     */
    // @codingStandardsIgnoreStart
    public function tearDown(): void
    // @codingStandardsIgnoreEnd
    {
        \Kohana\Kohana::modules($this->old_modules);
    }

    /**
     * Provides test data for test_sanitize()
     *
     * @return array
     */
    public function provider_sanitize(): array
    {
        return [
            // $value, $result
            ['foo', 'foo'],
            ["foo\r\nbar", "foo\nbar"],
            ["foo\rbar", "foo\nbar"],
            ["Is your name O\'reilly?", "Is your name O'reilly?"],
        ];
    }

    /**
     * Tests \Kohana\Kohana::sanitize()
     *
     * @test
     * @dataProvider provider_sanitize
     * @covers       \Kohana\Kohana::sanitize
     * @param string $value Input for \Kohana\Kohana::sanitize
     * @param string $result Output for \Kohana\Kohana::sanitize
     * @throws Exception
     * @throws ReflectionException
     */
    public function test_sanitize(string $value, string $result)
    {
        $this->setEnvironment(['Kohana\Kohana::$magic_quotes' => true]);

        $this->assertSame($result, \Kohana\Kohana::sanitize($value));
    }

    /**
     * Passing false for the file extension should prevent appending any extension.
     * See issue #3214
     *
     * @test
     * @covers  \Kohana\Kohana::find_file
     */
    public function test_find_file_no_extension()
    {
        // ".php" is manually appended to the _file name_, not passed as the extension
        $path = \Kohana\Kohana::find_file('views', $file = 'kohana/error.php', false);

        $this->assertIsString($path);

        $this->assertStringEndsWith($file, $path);
    }

    /**
     * If a file can't be found then find_file() should return false if
     * only a single file was requested, or an empty array if multiple files
     * (i.e. configuration files) were requested
     *
     * @test
     * @covers \Kohana\Kohana::find_file
     */
    public function test_find_file_returns_false_or_array_on_failure()
    {
        $this->assertFalse(\Kohana\Kohana::find_file('configy', 'zebra'));

        $this->assertSame([], \Kohana\Kohana::find_file('configy', 'zebra', null, true));
    }

    /**
     * \Kohana\Kohana::list_files() should return an array on success and an empty array on failure
     *
     * @test
     * @covers \Kohana\Kohana::list_files
     */
    public function test_list_files_returns_array_on_success_and_failure()
    {
        $files = \Kohana\Kohana::list_files('config');

        $this->assertIsArray($files);
        $this->assertGreaterThan(3, count($files));

        $this->assertSame([], \Kohana\Kohana::list_files('geshmuck'));
    }

    /**
     * Tests \Kohana\Kohana::globals()
     *
     * @test
     * @covers \Kohana\Kohana::globals
     */
    public function test_globals_removes_user_def_globals()
    {
        $GLOBALS['hackers'] = 'foobar';
        $GLOBALS['name'] = ['', '', ''];
        $GLOBALS['_POST'] = [];

        \Kohana\Kohana::globals();

        $this->assertFalse(isset($GLOBALS['hackers']));
        $this->assertFalse(isset($GLOBALS['name']));
        $this->assertTrue(isset($GLOBALS['_POST']));
    }

    /**
     * Provides test data for testCache()
     *
     * @return array
     */
    public function provider_cache(): array
    {
        return [
            // $value, $result
            ['foo', 'hello, world', 10],
            ['bar', null, 10],
            ['bar', null, -10],
        ];
    }

    /**
     * Tests \Kohana\Kohana::cache()
     *
     * @test
     * @dataProvider provider_cache
     * @covers       \Kohana\Kohana::cache
     * @param string $key Key to cache/get for \Kohana\Kohana::cache
     * @param mixed $value Output from \Kohana\Kohana::cache
     * @param int $lifetime Lifetime for \Kohana\Kohana::cache
     */
    public function test_cache(string $key, $value, int $lifetime)
    {
        \Kohana\Kohana::cache($key, $value, $lifetime);
        $this->assertEquals($value, \Kohana\Kohana::cache($key));
    }

    /**
     * Provides test data for test_message()
     *
     * @return array
     */
    public function provider_message(): array
    {
        return [
            [
                'no_message_file',
                'anything',
                'default',
                'default'
            ],
            [
                'no_message_file',
                null,
                'anything',
                []
            ],
            [
                'kohana_core_message_tests',
                'bottom_only',
                'anything',
                'inherited bottom message'
            ],
            [
                'kohana_core_message_tests',
                'cfs_replaced',
                'anything',
                'overriding cfs_replaced message'
            ],
            [
                'kohana_core_message_tests',
                'top_only',
                'anything',
                'top only message'
            ],
            [
                'kohana_core_message_tests',
                'missing',
                'default',
                'default'
            ],
            [
                'kohana_core_message_tests',
                null,
                'anything',
                [
                    'bottom_only' => 'inherited bottom message',
                    'cfs_replaced' => 'overriding cfs_replaced message',
                    'top_only' => 'top only message'
                ]
            ],
        ];
    }

    /**
     * Tests \Kohana\Kohana::message()
     *
     * @test
     * @dataProvider provider_message
     * @covers       \Kohana\Kohana::message
     * @param string $file to pass to \Kohana\Kohana::message
     * @param string|null $key to pass to \Kohana\Kohana::message
     * @param string $default to pass to \Kohana\Kohana::message
     * @param mixed $expected Output for \Kohana\Kohana::message
     * @throws Exception
     */
    public function test_message(string $file, ?string $key, string $default, $expected)
    {
        $test_path = realpath(__DIR__ . '/../test_data/message_tests');
        \Kohana\Kohana::modules([
            'top' => "$test_path/top_module",
            'bottom' => "$test_path/bottom_module"
        ]);

        $this->assertEquals($expected, \Kohana\Kohana::message($file, $key, $default));
    }

    /**
     * Provides test data for test_error_handler()
     *
     * @return array
     */
    public function provider_error_handler(): array
    {
        return [
            [1, 'Foobar', 'foobar.php', __LINE__],
        ];
    }

    /**
     * Tests \Kohana\Kohana::error_handler()
     *
     * @test
     * @dataProvider provider_error_handler
     * @covers \Kohana\Kohana::error_handler
     * @param int $code The Exception code.
     * @param string $error The Exception message to throw.
     * @param string $file The filename where the exception is thrown.
     * @param int $line The line number where the exception is thrown.
     */
    public function test_error_handler(int $code, string $error, string $file, int $line)
    {
        $error_level = error_reporting();
        error_reporting(E_ALL);
        try {
            \Kohana\Kohana::error_handler($code, $error, $file, $line);
        } catch (\Exception $e) {
            $this->assertEquals($code, $e->getCode());
            $this->assertEquals($error, $e->getMessage());
        }
        error_reporting($error_level);
    }

    /**
     * Provides test data for test_modules_sets_and_returns_valid_modules()
     *
     * @return array
     */
    public function provider_modules_detects_invalid_modules(): array
    {
        return [
            [
                [
                    'unittest' => MODPATH . 'fo0bar'
                ]
            ],
            [
                [
                    'unittest' => MODPATH . 'unittest',
                    'fo0bar' => MODPATH . 'fo0bar'
                ]
            ],
        ];
    }

    /**
     * Tests \Kohana\Kohana::modules()
     *
     * @test
     * @dataProvider provider_modules_detects_invalid_modules
     * @param array $source Input for \Kohana\Kohana::modules
     * @throws Exception
     */
    public function test_modules_detects_invalid_modules(array $source)
    {
        $this->expectException(\Kohana\Exception::class);

        $modules = \Kohana\Kohana::modules();

        \Kohana\Kohana::modules($source);

        // Restore modules
        \Kohana\Kohana::modules($modules);
    }

    /**
     * Provides test data for test_modules_sets_and_returns_valid_modules()
     *
     * @return array
     */
    public function provider_modules_sets_and_returns_valid_modules(): array
    {
        return [
            [
                [],
                []
            ],
            [
                ['module' => __DIR__],
                ['module' => $this->dirSeparator(__DIR__ . '/')]
            ],
        ];
    }

    /**
     * Tests \Kohana\Kohana::modules()
     *
     * @test
     * @dataProvider provider_modules_sets_and_returns_valid_modules
     * @param array $source Input for \Kohana\Kohana::modules
     * @param array $expected Output for \Kohana\Kohana::modules
     * @throws Exception
     */
    public function test_modules_sets_and_returns_valid_modules(array $source, array $expected)
    {
        $modules = \Kohana\Kohana::modules();

        try {
            $this->assertEquals($expected, \Kohana\Kohana::modules($source));
        } catch (\Exception $e) {
            \Kohana\Kohana::modules($modules);

            throw $e;
        }

        \Kohana\Kohana::modules($modules);
    }

    /**
     * To make the tests as portable as possible this just tests that
     * you get an array of modules when you can \Kohana\Kohana::modules() and that
     * said array contains unittest
     *
     * @test
     * @covers \Kohana\Kohana::modules
     */
    public function test_modules_returns_array_of_modules()
    {
        $modules = \Kohana\Kohana::modules();

        $this->assertIsArray($modules);

        $this->assertArrayHasKey('unittest', $modules);
    }

    /**
     * Tests \Kohana\Kohana::include_paths()
     *
     * The include paths must contain the apppath and syspath
     * @test
     * @covers \Kohana\Kohana::include_paths
     */
    public function test_include_paths()
    {
        $include_paths = \Kohana\Kohana::include_paths();
        $modules = \Kohana\Kohana::modules();

        $this->assertIsArray($include_paths);

        // We must have at least 2 items in include paths (APP / SYS)
        $this->assertGreaterThan(2, count($include_paths));
        // Make sure said paths are in the include paths
        // And make sure they're in the correct positions
        $this->assertSame(APPPATH, reset($include_paths));
        $this->assertSame(SYSPATH, end($include_paths));

        foreach ($modules as $module) {
            $this->assertContains($module, $include_paths);
        }
    }

}

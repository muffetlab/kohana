<?php

namespace Kohana\Tests;

use Kohana\Config;
use Kohana\Exception;
use Kohana\Unittest\TestCase;
use ReflectionClass;

/**
 * Tests the Config lib that's shipped with kohana
 *
 * @group kohana
 * @group kohana.core
 * @group kohana.core.config
 *
 * @package    Kohana
 * @category   Tests
 * @author     Kohana Team
 * @author     Jeremy Bush <contractfrombelow@gmail.com>
 * @author     Matt Button <matthew@sigswitch.com>
 * @copyright  (c) 2008-2012 Kohana Team
 * @license    https://kohana.top/license
 */
class ConfigTest extends TestCase
{
    /**
     * When a config object is initially created there should be
     * no readers attached
     *
     * @test
     * @covers \Kohana\Config
     */
    public function test_initially_there_are_no_sources()
    {
        $this->expectException('Kohana\Exception');
        $this->expectExceptionMessage('No configuration sources attached');

        $config = new Config;
        $config->load('');
    }

    /**
     * Test that calling attach() on a kohana config object
     * adds the specified reader to the config object
     *
     * @test
     * @covers \Kohana\Config::attach
     */
    public function test_attach_adds_reader_and_returns_this()
    {
        $config = new Config;
        $reader = $this->createMock('Kohana\Config\Reader');

        $this->assertSame($config, $config->attach($reader));

        $reflection = new ReflectionClass($config);
        $property = $reflection->getProperty('_sources');
        $property->setAccessible(true);

        $this->assertContains($reader, $property->getValue($config));
    }

    /**
     * By default, or by passing `true` as the second parameter, the config object
     * should add the reader to the front of the queue of readers.
     *
     * @test
     * @covers \Kohana\Config::attach
     */
    public function test_attach_adds_reader_to_front_of_queue()
    {
        $config = new Config;

        $reader1 = $this->createMock('Kohana\Config\Reader');
        $reader2 = $this->createMock('Kohana\Config\Reader');

        $config->attach($reader1);
        $config->attach($reader2);

        // Rather than do two assertContains we'll do an assertSame to assert
        // the order of the readers
        $reflection = new ReflectionClass($config);
        $property = $reflection->getProperty('_sources');
        $property->setAccessible(true);

        $this->assertSame([$reader2, $reader1], $property->getValue($config));
    }

    /**
     * Tests that attaching a new reader with false as the second parameter appends the reader to the end of the queue
     * rather than prepending it.
     *
     * @test
     * @covers \Kohana\Config::attach
     */
    public function test_attach_can_add_reader_to_end_of_queue()
    {
        $config = new Config;
        $reader1 = $this->createMock('Kohana\Config\Reader');
        $reader2 = $this->createMock('Kohana\Config\Reader');

        $config->attach($reader1);
        $config->attach($reader2, false);

        $reflection = new ReflectionClass($config);
        $property = $reflection->getProperty('_sources');
        $property->setAccessible(true);

        $this->assertSame([$reader1, $reader2], $property->getValue($config));
    }

    /**
     * Calling detach() on a config object should remove it from the queue of readers
     *
     * @test
     * @covers \Kohana\Config::detach
     */
    public function test_detach_removes_reader_and_returns_this()
    {
        $config = new Config;

        // Due to the way the PHPUnit mock generator works, if you try to mock a class that has already been used, it
        // reuses the name of the first mock.
        // To get around this, we have to specify a unique name for the second mock object.
        $reader1 = $this->createMock('Kohana\Config\Reader');
        $reader2 = $this->getMockBuilder('Kohana\Config\Reader')
            ->setMockClassName('MY_AWESOME_READER')
            ->getMock();

        $config->attach($reader1);
        $config->attach($reader2);

        $this->assertSame($config, $config->detach($reader1));

        $reflection = new ReflectionClass($config);
        $property = $reflection->getProperty('_sources');
        $property->setAccessible(true);

        $this->assertNotContains($reader1, $property->getValue($config));
        $this->assertContains($reader2, $property->getValue($config));

        $this->assertSame($config, $config->detach($reader2));

        $this->assertNotContains($reader2, $property->getValue($config));
    }

    /**
     * detach() should return $this even if the specified reader does not exist
     *
     * @test
     * @covers \Kohana\Config::detach
     */
    public function test_detach_returns_this_even_when_reader_dnx()
    {
        $config = new Config;
        $reader = $this->createMock('Kohana\Config\Reader');

        $this->assertSame($config, $config->detach($reader));
    }

    /**
     * If we request a config variable with a dot path then
     * \Kohana\Config::load() should load the group and return the requested variable
     *
     * @test
     * @covers \Kohana\Config::load
     * @throws Exception
     */
    public function test_load_can_get_var_from_dot_path()
    {
        $config = new Config;

        $reader = $this->getMockBuilder('Kohana\Config\Reader')
            ->onlyMethods(['load'])
            ->getMock();

        $reader
            ->expects($this->once())
            ->method('load')
            ->with('beer')
            ->will($this->returnValue(['stout' => 'Guinness']));

        $config->attach($reader);

        $this->assertSame('Guinness', $config->load('beer.stout'));
    }

    /**
     * If we've already loaded a config group then the correct variable
     * should be returned if we use the dot path notation to request
     * a var
     *
     * @test
     * @covers \Kohana\Config::load
     * @throws Exception
     */
    public function test_load_can_get_var_from_dot_path_for_loaded_group()
    {
        $config = new Config;

        $reader = $this->getMockBuilder('Kohana\Config\Reader')
            ->onlyMethods(['load'])
            ->getMock();

        $reader->expects($this->once())
            ->method('load')
            ->with('beer')
            ->will($this->returnValue(['stout' => 'Guinness']));

        $config->attach($reader);

        $config->load('beer');

        $this->assertSame('Guinness', $config->load('beer.stout'));
    }

    /**
     * If load() is called and there are no readers present then it should throw
     * a kohana exception
     *
     * @test
     * @covers \Kohana\Config::load
     */
    public function test_load_throws_exception_if_there_are_no_sources()
    {
        $this->expectException(Exception::class);

        // The following code should throw an exception and PHPUnit will catch / handle it
        $config = new Config;

        $config->load('random');
    }

    /**
     * If an empty group name is specified then an exception should be thrown.
     *
     * @test
     * @covers \Kohana\Config::load
     */
    public function test_load_throws_exception_if_empty_group()
    {
        $this->expectException(Exception::class);

        $config = new Config;

        $reader = $this->createMock('Kohana\Config\Reader');

        $config->attach($reader);

        $config->load('');
    }

    /**
     * Make sure that _write_config() passes the changed configuration to all
     * writers in the queue
     *
     * @test
     * @covers \Kohana\Config
     */
    public function test_write_config_passes_changed_config_to_all_writers()
    {
        $config = new Config;

        $reader1 = $this->createMock('Kohana\Config\Reader');
        $writer1 = $this->getMockBuilder('Kohana\Config\Writer')
            ->onlyMethods(['write'])
            ->getMock();
        $writer2 = $this->getMockBuilder('Kohana\Config\Writer')
            ->onlyMethods(['write'])
            ->getMock();

        $writer1->expects($this->once())
            ->method('write')
            ->with('some_group', 'key', 'value');

        $writer2->expects($this->once())
            ->method('write')
            ->with('some_group', 'key', 'value');

        $config->attach($reader1)->attach($writer1)->attach($writer2);

        $config->_write_config('some_group', 'key', 'value');
    }

    /**
     * Config sources are stored in a stack, make sure that config at the bottom
     * of the stack is overridden by config at the top
     *
     * @test
     * @covers \Kohana\Config::load
     * @throws Exception
     */
    public function test_config_is_loaded_from_top_to_bottom_of_stack()
    {
        $group_name = 'columns';

        $reader1 = $this->getMockBuilder('Kohana\Config\Reader')
            ->onlyMethods(['load'])
            ->setMockClassName('Unittest_Config_Reader_1')
            ->getMock();
        $reader2 = $this->getMockBuilder('Kohana\Config\Reader')
            ->onlyMethods(['load'])
            ->setMockClassName('Unittest_Config_Reader_2')
            ->getMock();

        $reader1->expects($this->once())
            ->method('load')
            ->with($group_name)
            ->will($this->returnValue([
                    'foo' => 'bar',
                    'kohana' => 'awesome',
                    'life' => ['normal', 'fated']
        ]));

        $reader2->expects($this->once())
            ->method('load')
            ->with($group_name)
            ->will($this->returnValue([
                    'kohana' => 'sweet',
                    'music' => 'tasteful',
                    'life' => ['extraordinary', 'destined']
        ]));

        $config = new Config;

        // Attach $reader1 at the "top" and reader2 at the "bottom"
        $config->attach($reader1)->attach($reader2, false);

        $this->assertSame([
            'kohana' => 'awesome',
            'music' => 'tasteful',
            'life' => ['extraordinary', 'destined', 'normal', 'fated'],
            'foo' => 'bar',
            ], $config->load($group_name)->as_array());
    }

    /**
     * load() should keep a record of what config groups have been requested and if
     * a group is requested more than once the first instance should be returned
     *
     * @test
     * @covers \Kohana\Config::load
     * @throws Exception
     */
    public function test_load_reuses_config_groups()
    {
        $reader = $this->getMockBuilder('Kohana\Config\Reader')
            ->onlyMethods(['load'])
            ->getMock();

        $reader->expects($this->once())
            ->method('load')
            ->with('something')
            ->will($this->returnValue([]));

        $config = new Config;

        $config->attach($reader);

        $group = $config->load('something');

        $this->assertSame($group, $config->load('something'));
    }

    /**
     * When we call copy() we expect it to copy the merged config to all writers
     *
     * @test
     * @covers \Kohana\Config::copy
     * @throws Exception
     */
    public function test_copy_copies_merged_config_to_all_writers()
    {
        $config = new Config;

        $reader1 = $this->getMockBuilder('Kohana\Config\Reader')
            ->onlyMethods(['load'])
            ->getMock();
        $reader2 = $this->getMockBuilder('Kohana\Config\Reader')
            ->onlyMethods(['load'])
            ->getMock();

        $reader1->expects($this->once())
            ->method('load')
            ->with('something')
            ->will($this->returnValue([
                    'pie' => 'good',
                    'kohana' => 'awesome'
        ]));

        $reader2->expects($this->once())
            ->method('load')
            ->with('something')
            ->will($this->returnValue(['kohana' => 'good']));

        // Record each write() call so we can assert the exact merged key/value pairs without depending on the order in
        // which they are written.
        $writes = ['writer1' => [], 'writer2' => []];
        $record = function (string $name) use (&$writes): callable {
            return function (string $group, string $key, $value) use (&$writes, $name): bool {
                $writes[$name][] = [$group, $key, $value];
                return true;
            };
        };

        $writer1 = $this->getMockBuilder('Kohana\Config\Writer')
            ->onlyMethods(['write'])
            ->getMock();
        $writer1->expects($this->exactly(2))
            ->method('write')
            ->willReturnCallback($record('writer1'));

        $writer2 = $this->getMockBuilder('Kohana\Config\Writer')
            ->onlyMethods(['write'])
            ->getMock();
        $writer2->expects($this->exactly(2))
            ->method('write')
            ->willReturnCallback($record('writer2'));

        $config
            ->attach($reader1)->attach($reader2, false)
            ->attach($writer1)->attach($writer2);

        $config->copy('something');

        // reader1 overrides reader2's "kohana" value; both keys reach both writers.
        $expected = [
            ['something', 'kohana', 'awesome'],
            ['something', 'pie', 'good'],
        ];

        $this->assertEqualsCanonicalizing($expected, $writes['writer1']);
        $this->assertEqualsCanonicalizing($expected, $writes['writer2']);
    }

}

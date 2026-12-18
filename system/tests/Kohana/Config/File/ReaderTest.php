<?php

namespace Kohana\Tests\Config\File;

/**
 * Tests the Config file reader that's shipped with kohana
 *
 * @group kohana
 * @group kohana.config
 *
 * @package    Unittest
 * @author     Kohana Team
 * @author     Jeremy Bush <contractfrombelow@gmail.com>
 * @author     Matt Button <matthew@sigswitch.com>
 * @copyright  (c) 2008-2014 Kohana Team
 * @license    https://kohana.top/license
 */
class ReaderTest extends \Kohana\Unittest\TestCase
{
    /**
     * If we don't pass a directory to the reader then it should assume
     * that we want to search the dir 'config' by default
     *
     * @test
     * @covers \Kohana\Config\File\Reader
     */
    public function test_default_search_dir_is_config()
    {
        $reader = new \Kohana\Config\File\Reader;

        $reflection = new \ReflectionClass($reader);
        $property = $reflection->getProperty('_directory');
        $property->setAccessible(true);

        $this->assertSame('config', $property->getValue($reader));
    }

    /**
     * If we pass a directory to the constructor of the file reader it
     * should change the search directory
     *
     * @test
     * @covers \Kohana\Config\File\Reader
     */
    public function test_constructor_sets_search_dir_from_param()
    {
        $reader = new \Kohana\Config\File\Reader('gafloog');

        $reflection = new \ReflectionClass($reader);
        $property = $reflection->getProperty('_directory');
        $property->setAccessible(true);

        $this->assertSame('gafloog', $property->getValue($reader));
    }

    /**
     * If the config dir does not exist then the function should just
     * return an empty array
     *
     * @test
     * @covers \Kohana\Config\File\Reader::load
     */
    public function test_load_returns_empty_array_if_conf_dir_dnx()
    {
        $config = new \Kohana\Config\File\Reader('gafloogle');

        $this->assertSame([], $config->load('values'));
    }

    /**
     * If the requested config group does not exist then the reader
     * should return an empty array
     *
     * @test
     * @covers \Kohana\Config\File\Reader::load
     */
    public function test_load_returns_empty_array_if_conf_dnx()
    {
        $config = new \Kohana\Config\File\Reader;

        $this->assertSame([], $config->load('gafloogle'));
    }

    /**
     * Test that the load() function is actually loading the
     * configuration from the files.
     *
     * @test
     * @covers \Kohana\Config\File\Reader::load
     */
    public function test_loads_config_from_files()
    {
        $config = new \Kohana\Config\File\Reader;

        $values = $config->load('inflector');

        // Due to the way the cascading filesystem works there could be
        // any number of modifications to the system config in the
        // actual output. Therefore, to increase compatability we just
        // check that we've got an array and that it's not empty
        $this->assertNotSame([], $values);
        $this->assertIsArray($values);
    }

}

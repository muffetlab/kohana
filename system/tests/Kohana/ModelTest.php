<?php

namespace Kohana\Tests;

use Kohana\Exception;
use Kohana\Tests\Fixture\ModelFoobar;
use Kohana\Model;
use Kohana\Unittest\TestCase;

/**
 * This test only really exists for code coverage.
 *
 * @group kohana
 * @group kohana.core
 * @group kohana.core.model
 *
 * @package    Kohana
 * @category   Tests
 * @author     Kohana Team
 * @author     BRMatt <matthew@sigswitch.com>
 * @copyright  (c) 2008-2012 Kohana Team
 * @license    https://kohana.top/license
 */
class ModelTest extends TestCase
{
    /**
     * Test that the fixture inherits from the framework model base class.
     */
    public function testFixtureInheritance()
    {
        $fixture = new ModelFoobar();

        $this->assertSame(Model::class, get_parent_class($fixture));
    }

    /**
     * Test the model's factory.
     *
     * @test
     * @covers \Kohana\Model::factory
     * @throws Exception
     */
    public function test_create()
    {
        // Alias the fixture to satisfy the transitional factory convention.
        if (!class_exists('App\\Model\\Foobar', false)) {
            class_alias(ModelFoobar::class, 'App\\Model\\Foobar');
        }

        $foobar = Model::factory('Foobar');

        $this->assertInstanceOf(ModelFoobar::class, $foobar);
    }

}

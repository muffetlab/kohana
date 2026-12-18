<?php

namespace Kohana\Tests;

use Kohana\Tests\Fixture\ModelFoobar;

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
class ModelTest extends \Kohana\Unittest\TestCase
{
    /**
     * Test that the fixture inherits from the framework model base class.
     */
    public function testFixtureInheritance()
    {
        $fixture = new ModelFoobar();

        $this->assertSame(\Kohana\Model::class, get_parent_class($fixture));
    }

    /**
     * Test the model's factory.
     *
     * @test
     * @covers \Kohana\Model::factory
     */
    public function test_create()
    {
        // Alias the fixture to satisfy the transitional factory convention.
        if (!class_exists('App\\Model\\Foobar', false)) {
            class_alias(ModelFoobar::class, 'App\\Model\\Foobar');
        }

        $foobar = \Kohana\Model::factory('Foobar');

        $this->assertInstanceOf(ModelFoobar::class, $foobar);
    }

}

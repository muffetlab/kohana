<?php

namespace Kohana\Tests\image;

use Kohana\Exception;

/**
 * @package    Kohana/Image
 * @group      kohana
 * @group      kohana.image
 * @category   Test
 * @author     Kohana Team
 * @copyright  (c) 2009-2012 Kohana Team
 * @license    http://https://kohana.top/license
 */
class ImageTest extends \PHPUnit\Framework\TestCase
{
    protected function setUp(): void
    {
        if (!extension_loaded('gd')) {
            $this->markTestSkipped('The GD extension is not available.');
        }
    }

    /**
     * Tests the \Kohana\Image::save() method for files that don't have extensions
     *
     * @return  void
     * @throws Exception
     */
    public function test_save_without_extension()
    {
        $image = \Kohana\Image::factory(MODPATH . 'image/tests/test_data/test_image');
        $this->assertTrue($image->save(\Kohana\Kohana::$cache_dir . '/test_image'));

        unlink(\Kohana\Kohana::$cache_dir . '/test_image');
    }

}

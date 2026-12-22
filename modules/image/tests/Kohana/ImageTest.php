<?php

namespace Kohana\Tests\Image;

use Kohana\Exception;
use Kohana\Image;
use Kohana\Kohana;
use PHPUnit\Framework\TestCase;

/**
 * @package    Kohana/Image
 * @group      kohana
 * @group      kohana.image
 * @category   Test
 * @author     Kohana Team
 * @copyright  (c) 2009-2012 Kohana Team
 * @license    http://https://kohana.top/license
 */
class ImageTest extends TestCase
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
        $image = Image::factory(MODPATH . 'image/tests/test_data/test_image');
        $this->assertTrue($image->save(Kohana::$cache_dir . '/test_image'));

        unlink(Kohana::$cache_dir . '/test_image');
    }

    /**
     * Data provider for resize master equivalence.
     *
     * @return array
     */
    public function providerResizeMasterEquivalence(): array
    {
        // test_image is 150x150, so proportional scaling keeps width == height.
        return [
            'width master (WIDTH)' => [100, 50, Image::WIDTH, 100, 100],
            'width master (null)' => [100, null, Image::AUTO, 100, 100],
            'height master (HEIGHT)' => [50, 100, Image::HEIGHT, 100, 100],
            'height master (null)' => [null, 100, Image::AUTO, 100, 100],
        ];
    }

    /**
     * Passing the WIDTH or HEIGHT constants as the third argument must produce the same dimensions as leaving the
     * derived dimension null, which selects that master implicitly.
     *
     * @dataProvider providerResizeMasterEquivalence
     * @param int|null $width
     * @param int|null $height
     * @param int $master
     * @param int $expectedWidth
     * @param int $expectedHeight
     * @return void
     * @throws Exception
     */
    public function testResizeMasterEquivalence(?int $width, ?int $height, int $master, int $expectedWidth, int $expectedHeight): void
    {
        $image = Image::factory(MODPATH . 'image/tests/test_data/test_image');
        $image->resize($width, $height, $master);

        $this->assertSame($expectedWidth, $image->width);
        $this->assertSame($expectedHeight, $image->height);
    }
}

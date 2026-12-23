<?php

namespace Kohana\Tests;

use Kohana\Exception;
use Kohana\File;
use Kohana\Kohana;
use Kohana\Unittest\TestCase;

/**
 * Tests Kohana File helper
 *
 * @group kohana
 * @group kohana.core
 * @group kohana.core.file
 *
 * @package    Kohana
 * @category   Tests
 * @author     Kohana Team
 * @author     Jeremy Bush <contractfrombelow@gmail.com>
 * @copyright  (c) 2008-2012 Kohana Team
 * @license    https://kohana.top/license
 */
class FileTest extends TestCase
{
    /**
     * Provides test data for test_sanitize()
     *
     * @return array
     */
    public function provider_mime(): array
    {
        return [
            // $value, $result
            [
                Kohana::find_file('tests', 'test_data/github', 'png'),
                'image/png'
            ],
        ];
    }

    /**
     * Tests \Kohana\File::mime()
     *
     * @test
     * @dataProvider provider_mime
     * @param mixed $input Input for \Kohana\File::mime
     * @param string $expected Output for \Kohana\File::mime
     * @throws Exception
     */
    public function test_mime($input, string $expected)
    {
        //@todo: \Kohana\File::mime coverage needs significant improvement or to be dropped for a composer package - it's a "horribly unreliable" method with very little testing
        $this->assertSame($expected, File::mime($input));
    }

    /**
     * Provides test data for test_split_join()
     *
     * @return array
     */
    public function provider_split_join(): array
    {
        return [
            // $input, $pieces, $expected
            [Kohana::find_file('tests', 'test_data/github', 'png'), 1, 1],
        ];
    }

    /**
     * Tests \Kohana\File::split() and \Kohana\File::join().
     *
     * @test
     * @dataProvider provider_split_join
     * @param array|string $input Input for \Kohana\File::split
     * @param int $pieces Input for \Kohana\File::split
     * @param int $expected Output for \Kohana\File::split
     */
    public function test_split_join($input, int $pieces, int $expected)
    {
        $this->assertSame($expected, File::split($input, $pieces));
        $this->assertSame($expected, File::join($input));

        foreach (glob(Kohana::find_file('tests', 'test_data/github', 'png') . '.*') as $file) {
            unlink($file);
        }
    }

}

<?php

namespace Kohana\Tests;

use Kohana\Exception;
use Kohana\Security;
use Kohana\Session;
use Kohana\Unittest\TestCase;

/**
 * Tests \Kohana\Security
 *
 * @group kohana
 * @group kohana.core
 * @group kohana.core.security
 *
 * @package    Kohana
 * @category   Tests
 */
class SecurityTest extends TestCase
{
    /**
     * Provides test data for test_encode_php_tags()
     *
     * @return array Test data sets
     */
    public function provider_encode_php_tags(): array
    {
        return [
            ["&lt;?php echo 'helloo'; ?&gt;", "<?php echo 'helloo'; ?>"],
        ];
    }

    /**
     * Tests \Kohana\Security::encode_php_tags()
     *
     * @test
     * @dataProvider provider_encode_php_tags
     * @covers \Kohana\Security::encode_php_tags
     */
    public function test_encode_php_tags($expected, $input)
    {
        $this->assertSame($expected, Security::encode_php_tags($input));
    }

    /**
     * Provides test data for \Kohana\Security::token()
     *
     * @return array Test data sets
     * @throws Exception
     */
    public function provider_csrf_token(): array
    {
        $array = [];
        for ($i = 0; $i <= 4; $i++) {
            Security::$token_name = 'token_' . $i;
            $array[] = [
                Security::token(true),
                Security::check(Security::token()), $i
            ];
        }
        return $array;
    }

    /**
     * Tests \Kohana\Security::token()
     *
     * @test
     * @dataProvider provider_csrf_token
     * @covers       \Kohana\Security::token
     * @throws Exception
     */
    public function test_csrf_token($expected, $input, $iteration)
    {
        //@todo: the \Kohana\Security::token tests need to be reviewed to check how much of the logic they're actually covering
        Security::$token_name = 'token_' . $iteration;
        $this->assertSame(true, $input);
        $this->assertSame($expected, Security::token());
        Session::instance()->delete(Security::$token_name);
    }

}

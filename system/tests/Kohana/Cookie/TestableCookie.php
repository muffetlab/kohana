<?php

namespace Kohana\Tests\Cookie;

use Kohana\Cookie;
use Kohana\Tests\CookieTest;

/**
 * Class TestableCookie wraps the cookie class to mock out the actual setcookie and time calls for
 * unit testing.
 */
class TestableCookie extends Cookie
{
    /**
     * @var array setcookie calls that were made
     */
    public static $_mock_cookies_set = [];

    /**
     * {@inheritdoc}
     */
    protected static function set_cookie(string $name, ?string $value, int $expire, string $path, string $domain, bool $secure, bool $httponly): bool
    {
        self::$_mock_cookies_set[] = [
            'name' => $name,
            'value' => $value,
            'expire' => $expire,
            'path' => $path,
            'domain' => $domain,
            'secure' => $secure,
            'httponly' => $httponly
        ];

        return true;
    }

    /**
     * @return int
     */
    protected static function _time(): int
    {
        return CookieTest::UNIX_TIMESTAMP;
    }

}

<?php

namespace Kohana\HTTP\Exception;

use Kohana\HTTP\Exception;

class Status407 extends Exception
{
    /**
     * @var int HTTP 407 Proxy Authentication Required
     */
    protected $_code = 407;

}

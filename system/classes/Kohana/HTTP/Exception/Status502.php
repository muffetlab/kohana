<?php

namespace Kohana\HTTP\Exception;

use Kohana\HTTP\Exception;

class Status502 extends Exception
{
    /**
     * @var int HTTP 502 Bad Gateway
     */
    protected $_code = 502;

}

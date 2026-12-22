<?php

namespace Kohana\HTTP\Exception;

use Kohana\HTTP\Exception;

class Status400 extends Exception
{
    /**
     * @var int HTTP 400 Bad Request
     */
    protected $_code = 400;

}

<?php

namespace Kohana\HTTP\Exception;

use Kohana\HTTP\Exception;

class Status408 extends Exception
{
    /**
     * @var int HTTP 408 Request Timeout
     */
    protected $_code = 408;

}

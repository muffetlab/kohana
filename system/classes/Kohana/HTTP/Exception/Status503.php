<?php

namespace Kohana\HTTP\Exception;

use Kohana\HTTP\Exception;

class Status503 extends Exception
{
    /**
     * @var int HTTP 503 Service Unavailable
     */
    protected $_code = 503;

}

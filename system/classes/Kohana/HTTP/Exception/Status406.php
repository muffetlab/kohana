<?php

namespace Kohana\HTTP\Exception;

use Kohana\HTTP\Exception;

class Status406 extends Exception
{
    /**
     * @var int HTTP 406 Not Acceptable
     */
    protected $_code = 406;

}

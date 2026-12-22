<?php

namespace Kohana\HTTP\Exception;

use Kohana\HTTP\Exception;

class Status404 extends Exception
{
    /**
     * @var int HTTP 404 Not Found
     */
    protected $_code = 404;

}

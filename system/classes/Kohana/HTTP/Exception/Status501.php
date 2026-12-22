<?php

namespace Kohana\HTTP\Exception;

use Kohana\HTTP\Exception;

class Status501 extends Exception
{
    /**
     * @var int HTTP 501 Not Implemented
     */
    protected $_code = 501;

}

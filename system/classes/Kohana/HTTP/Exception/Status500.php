<?php

namespace Kohana\HTTP\Exception;

use Kohana\HTTP\Exception;

class Status500 extends Exception
{
    /**
     * @var int HTTP 500 Internal Server Error
     */
    protected $_code = 500;

}

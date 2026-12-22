<?php

namespace Kohana\HTTP\Exception;

use Kohana\HTTP\Exception;

class Status415 extends Exception
{
    /**
     * @var int HTTP 415 Unsupported Media Type
     */
    protected $_code = 415;

}

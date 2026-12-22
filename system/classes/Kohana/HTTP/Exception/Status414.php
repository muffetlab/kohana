<?php

namespace Kohana\HTTP\Exception;

use Kohana\HTTP\Exception;

class Status414 extends Exception
{
    /**
     * @var int HTTP 414 Request-URI Too Long
     */
    protected $_code = 414;

}

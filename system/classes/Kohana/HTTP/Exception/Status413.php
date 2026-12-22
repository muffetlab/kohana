<?php

namespace Kohana\HTTP\Exception;

use Kohana\HTTP\Exception;

class Status413 extends Exception
{
    /**
     * @var int HTTP 413 Request Entity Too Large
     */
    protected $_code = 413;

}

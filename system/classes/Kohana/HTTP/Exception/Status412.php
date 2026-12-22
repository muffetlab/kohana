<?php

namespace Kohana\HTTP\Exception;

use Kohana\HTTP\Exception;

class Status412 extends Exception
{
    /**
     * @var int HTTP 412 Precondition Failed
     */
    protected $_code = 412;

}

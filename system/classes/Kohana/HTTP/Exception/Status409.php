<?php

namespace Kohana\HTTP\Exception;

use Kohana\HTTP\Exception;

class Status409 extends Exception
{
    /**
     * @var int HTTP 409 Conflict
     */
    protected $_code = 409;

}

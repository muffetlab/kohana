<?php

namespace Kohana\HTTP\Exception;

use Kohana\HTTP\Exception;

class Status403 extends Exception
{
    /**
     * @var int HTTP 403 Forbidden
     */
    protected $_code = 403;

}

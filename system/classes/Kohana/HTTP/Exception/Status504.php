<?php

namespace Kohana\HTTP\Exception;

use Kohana\HTTP\Exception;

class Status504 extends Exception
{
    /**
     * @var int HTTP 504 Gateway Timeout
     */
    protected $_code = 504;

}

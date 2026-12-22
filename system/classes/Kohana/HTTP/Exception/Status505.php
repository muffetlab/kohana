<?php

namespace Kohana\HTTP\Exception;

use Kohana\HTTP\Exception;

class Status505 extends Exception
{
    /**
     * @var int HTTP 505 HTTP Version Not Supported
     */
    protected $_code = 505;

}

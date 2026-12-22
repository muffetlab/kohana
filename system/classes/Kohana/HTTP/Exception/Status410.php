<?php

namespace Kohana\HTTP\Exception;

use Kohana\HTTP\Exception;

class Status410 extends Exception
{
    /**
     * @var int HTTP 410 Gone
     */
    protected $_code = 410;

}

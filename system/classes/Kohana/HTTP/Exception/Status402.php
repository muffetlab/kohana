<?php

namespace Kohana\HTTP\Exception;

use Kohana\HTTP\Exception;

class Status402 extends Exception
{
    /**
     * @var int HTTP 402 Payment Required
     */
    protected $_code = 402;

}

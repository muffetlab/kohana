<?php

namespace Kohana\HTTP\Exception;

use Kohana\HTTP\Exception;

class Status417 extends Exception
{
    /**
     * @var int HTTP 417 Expectation Failed
     */
    protected $_code = 417;

}

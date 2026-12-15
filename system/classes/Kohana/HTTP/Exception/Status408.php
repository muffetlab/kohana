<?php

namespace Kohana\HTTP\Exception;

class Status408 extends \Kohana\HTTP\Exception
{
    /**
     * @var int HTTP 408 Request Timeout
     */
    protected $_code = 408;

}

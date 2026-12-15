<?php

namespace Kohana\HTTP\Exception;

class Status407 extends \Kohana\HTTP\Exception
{
    /**
     * @var int HTTP 407 Proxy Authentication Required
     */
    protected $_code = 407;

}

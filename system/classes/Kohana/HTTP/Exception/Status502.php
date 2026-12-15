<?php

namespace Kohana\HTTP\Exception;

class Status502 extends \Kohana\HTTP\Exception
{
    /**
     * @var int HTTP 502 Bad Gateway
     */
    protected $_code = 502;

}

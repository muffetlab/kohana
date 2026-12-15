<?php

namespace Kohana\HTTP\Exception;

class Status503 extends \Kohana\HTTP\Exception
{
    /**
     * @var int HTTP 503 Service Unavailable
     */
    protected $_code = 503;

}

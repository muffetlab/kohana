<?php

namespace Kohana\HTTP\Exception;

class Status404 extends \Kohana\HTTP\Exception
{
    /**
     * @var int HTTP 404 Not Found
     */
    protected $_code = 404;

}

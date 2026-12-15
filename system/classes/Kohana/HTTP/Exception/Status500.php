<?php

namespace Kohana\HTTP\Exception;

class Status500 extends \Kohana\HTTP\Exception
{
    /**
     * @var int HTTP 500 Internal Server Error
     */
    protected $_code = 500;

}

<?php

namespace Kohana\HTTP\Exception;

class Status415 extends \Kohana\HTTP\Exception
{
    /**
     * @var int HTTP 415 Unsupported Media Type
     */
    protected $_code = 415;

}

<?php

namespace Kohana\HTTP\Exception;

use Kohana\HTTP\Exception;

class Status416 extends Exception
{
    /**
     * @var int HTTP 416 Request Range Not Satisfiable
     */
    protected $_code = 416;

}

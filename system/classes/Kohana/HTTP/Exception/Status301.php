<?php

namespace Kohana\HTTP\Exception;

class Status301 extends Redirect
{
    /**
     * @var int HTTP 301 Moved Permanently
     */
    protected $_code = 301;

}

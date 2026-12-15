<?php

namespace Kohana\HTTP\Exception;

class Status303 extends Redirect
{
    /**
     * @var int HTTP 303 See Other
     */
    protected $_code = 303;

}

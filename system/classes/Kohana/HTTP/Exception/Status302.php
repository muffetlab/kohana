<?php

namespace Kohana\HTTP\Exception;

class Status302 extends Redirect
{
    /**
     * @var int HTTP 302 Found
     */
    protected $_code = 302;

}

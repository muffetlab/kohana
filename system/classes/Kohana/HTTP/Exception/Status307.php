<?php

namespace Kohana\HTTP\Exception;

class Status307 extends Redirect
{
    /**
     * @var int HTTP 307 Temporary Redirect
     */
    protected $_code = 307;

}

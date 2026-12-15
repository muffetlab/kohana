<?php

namespace Kohana\HTTP\Exception;

class Status403 extends \Kohana\HTTP\Exception
{
    /**
     * @var int HTTP 403 Forbidden
     */
    protected $_code = 403;

}

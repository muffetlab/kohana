<?php

namespace Kohana\HTTP\Exception;

class Status504 extends \Kohana\HTTP\Exception
{
    /**
     * @var int HTTP 504 Gateway Timeout
     */
    protected $_code = 504;

}

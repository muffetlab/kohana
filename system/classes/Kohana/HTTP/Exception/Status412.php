<?php

namespace Kohana\HTTP\Exception;

class Status412 extends \Kohana\HTTP\Exception
{
    /**
     * @var int HTTP 412 Precondition Failed
     */
    protected $_code = 412;

}

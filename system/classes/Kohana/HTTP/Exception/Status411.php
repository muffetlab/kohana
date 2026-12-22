<?php

namespace Kohana\HTTP\Exception;

use Kohana\HTTP\Exception;

class Status411 extends Exception
{
    /**
     * @var int HTTP 411 Length Required
     */
    protected $_code = 411;

}

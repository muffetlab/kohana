<?php

namespace Kohana\HTTP\Exception;

class Status411 extends \Kohana\HTTP\Exception
{
    /**
     * @var int HTTP 411 Length Required
     */
    protected $_code = 411;

}

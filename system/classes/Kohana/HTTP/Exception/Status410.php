<?php

namespace Kohana\HTTP\Exception;

class Status410 extends \Kohana\HTTP\Exception
{
    /**
     * @var int HTTP 410 Gone
     */
    protected $_code = 410;

}

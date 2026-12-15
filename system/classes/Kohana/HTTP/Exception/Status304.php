<?php

namespace Kohana\HTTP\Exception;

class Status304 extends Expected
{
    /**
     * @var int HTTP 304 Not Modified
     */
    protected $_code = 304;

}

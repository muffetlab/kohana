<?php

namespace Kohana\HTTP\Exception;

class Status417 extends \Kohana\HTTP\Exception
{
    /**
     * @var int HTTP 417 Expectation Failed
     */
    protected $_code = 417;

}

<?php

namespace Kohana\HTTP\Exception;

class Status300 extends Redirect
{
    /**
     * @var int HTTP 300 Multiple Choices
     */
    protected $_code = 300;

}

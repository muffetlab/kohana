<?php

namespace Kohana\HTTP\Exception;

use Kohana\Exception;

class Status405 extends Expected
{
    /**
     * @var int HTTP 405 Method Not Allowed
     */
    protected $_code = 405;

    /**
     * Specifies the list of allowed HTTP methods
     *
     * @param array|string $methods List of allowed methods
     */
    public function allowed($methods): Status405
    {
        if (is_array($methods)) {
            $methods = implode(',', $methods);
        }

        $this->headers('allow', $methods);

        return $this;
    }

    /**
     * Validate this exception contains everything needed to continue.
     *
     * @throws Exception
     * @return bool
     */
    public function check(): bool
    {
        if ($this->headers('allow') === null)
            throw new \Kohana\Exception('A list of allowed methods must be specified');

        return true;
    }

}

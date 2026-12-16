<?php

namespace Kohana\HTTP;

use Exception as PhpException;
use Kohana\Exception as KohanaException;
use Kohana\Request;
use Kohana\Response;

abstract class Exception extends \Kohana\Exception
{
    /**
     * Creates an \Kohana\HTTP\Exception of the specified type.
     *
     * @param int $code the http status code
     * @param string $message Status message, custom content to display with error
     * @param array|null $variables translation variables
     * @param PhpException|null $previous
     * @return  Exception
     */
    public static function factory(int $code, string $message = '', array $variables = null, \Exception $previous = null): Exception
    {
        $class = 'Kohana\HTTP\Exception\Status' . $code;

        return new $class($message, $variables, $previous);
    }

    /**
     * @var  int        http status code
     */
    protected $_code = 0;

    /**
     * @var  Request    Request instance that triggered this exception.
     */
    protected $_request;

    /**
     * Creates a new translated exception.
     *
     *     throw new \Kohana\Exception('Something went terrible wrong, :user', [':user' => $user]);
     *
     * @param string $message status message, custom content to display with error
     * @param array|null $variables translation variables
     * @param PhpException|null $previous
     */
    public function __construct(string $message = '', array $variables = null, \Exception $previous = null)
    {
        parent::__construct($message, $variables, $this->_code, $previous);
    }

    /**
     * Store the Request that triggered this exception.
     *
     * @param Request|null $request Request object that triggered this exception.
     * @return  Exception|Request
     */
    public function request(\Kohana\Request $request = null)
    {
        if ($request === null)
            return $this->_request;

        $this->_request = $request;

        return $this;
    }

    /**
     * Generate a Response for the current Exception
     *
     * @return Response
     * @throws KohanaException
     * @uses   KohanaException::response()
     */
    public function get_response(): \Kohana\Response
    {
        return \Kohana\Exception::response($this);
    }

}

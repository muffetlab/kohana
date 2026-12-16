<?php

namespace Kohana\HTTP\Exception;

use Exception;
use Kohana\Exception as KohanaException;
use Kohana\Response;

/**
 * "Expected" HTTP exception class. Used for all [Kohana/HTTP/Exception]'s where a standard
 * Kohana error page should never be shown.
 *
 * E.g. [Kohana/HTTP/Exception/Status301], [Kohana/HTTP/Exception/Status302].
 *
 * @package    Kohana
 * @category   Exceptions
 * @author     Kohana Team
 * @copyright  (c) 2008-2012 Kohana Team
 * @license    https://kohana.top/license
 */
abstract class Expected extends \Kohana\HTTP\Exception
{
    /**
     * @var  Response   Response Object
     */
    protected $_response;

    /**
     * Creates a new translated exception.
     *
     *     throw new \Kohana\Exception('Something went terrible wrong, :user', [
     *         ':user' => $user
     *     ]);
     *
     * @param string $message Status message, custom content to display with error
     * @param array|null $variables translation variables
     * @param Exception|null $previous
     * @throws KohanaException
     */
    public function __construct(string $message = '', array $variables = null, \Exception $previous = null)
    {
        parent::__construct($message, $variables, $previous);

        // Prepare our response object and set the correct status code.
        $this->_response = \Kohana\Response::factory()
            ->status($this->_code);
    }

    /**
     * Gets and sets headers to the [Kohana/Response].
     *
     * @param   mixed   $key
     * @param   string|null $value
     * @return  mixed
     * @see     Response::headers
     */
    public function headers($key = null, string $value = null)
    {
        $result = $this->_response->headers($key, $value);

        if (!$result instanceof \Kohana\Response)
            return $result;

        return $this;
    }

    /**
     * Validate this exception contains everything needed to continue.
     *
     * @return bool
     */
    public function check(): bool
    {
        return true;
    }

    /**
     * Generate a Response for the current Exception
     *
     * @return Response
     * @uses   KohanaException::response()
     */
    public function get_response(): \Kohana\Response
    {
        $this->check();

        return $this->_response;
    }

}

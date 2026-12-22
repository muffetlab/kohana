<?php

namespace Kohana\Request\Client;

use HTTPEncodingException;
use HTTPRequest;
use HTTPRequestException;
use Kohana\Exception;
use Kohana\Request;
use Kohana\Request\Exception as RequestException;
use Kohana\Response;

/**
 * [Kohana/Request/Client/External] HTTP driver performs external requests using the
 * php-http extension. To use this driver, ensure the following is completed
 * before executing an external request—ideally in the application bootstrap.
 *
 * @example
 *
 *       // In application bootstrap
 *       \Kohana\Request\Client\External::$client = '\Kohana\Request\Client\HTTP';
 *
 * @package    Kohana
 * @category   Base
 * @author     Kohana Team
 * @copyright  (c) 2008-2012 Kohana Team
 * @license    https://kohana.top/license
 * @uses       [PECL HTTP](https://wiki.php.net/rfc/pecl_http)
 */
class HTTP extends External
{
    /**
     * Creates a new `\Kohana\Request\Client` object,
     * allows for dependency injection.
     *
     * @param   array    $params Params
     * @throws  RequestException
     */
    public function __construct(array $params = [])
    {
        // Check that PECL HTTP supports requests
        if (!http_support(HTTP_SUPPORT_REQUESTS)) {
            throw new \Kohana\Request\Exception('Need HTTP request support!');
        }

        // Carry on
        parent::__construct($params);
    }

    /**
     * @var     array     curl options
     * @link    https://www.php.net/function.curl-setopt
     */
    protected $_options = [];

    /**
     * Sends the HTTP message [Kohana/Request] to a remote server and processes
     * the response.
     *
     * @param Request $request response to send
     * @param Response $response
     * @return  Response
     * @throws Exception
     * @throws RequestException
     */
    public function _send_message(\Kohana\Request $request, \Kohana\Response $response): \Kohana\Response
    {
        $http_method_mapping = [
            \Kohana\HTTP\Request::GET => HTTPRequest::METH_GET,
            \Kohana\HTTP\Request::HEAD => HTTPRequest::METH_HEAD,
            \Kohana\HTTP\Request::POST => HTTPRequest::METH_POST,
            \Kohana\HTTP\Request::PUT => HTTPRequest::METH_PUT,
            \Kohana\HTTP\Request::DELETE => HTTPRequest::METH_DELETE,
            \Kohana\HTTP\Request::OPTIONS => HTTPRequest::METH_OPTIONS,
            \Kohana\HTTP\Request::TRACE => HTTPRequest::METH_TRACE,
            \Kohana\HTTP\Request::CONNECT => HTTPRequest::METH_CONNECT,
        ];

        // Create an http request object
        $http_request = new HTTPRequest($request->uri(), $http_method_mapping[$request->method()]);

        if ($this->_options) {
            // Set custom options
            $http_request->setOptions($this->_options);
        }

        // Set headers
        $http_request->setHeaders($request->headers()->getArrayCopy());

        // Set cookies
        $http_request->setCookies($request->cookie());

        // Set query data (?foo=bar&bar=foo)
        $http_request->setQueryData($request->query());

        // Set the body
        if ($request->method() === \Kohana\HTTP\Request::PUT) {
            $http_request->addPutData($request->body());
        } else {
            $http_request->setBody($request->body());
        }

        try {
            $http_request->send();
        } catch (HTTPRequestException $e) {
            throw new \Kohana\Request\Exception($e->getMessage());
        } catch (\HTTPMalformedHeaderException $e) {
            throw new \Kohana\Request\Exception($e->getMessage());
        } catch (HTTPEncodingException $e) {
            throw new \Kohana\Request\Exception($e->getMessage());
        }

        // Build the response
        $response->status($http_request->getResponseCode())
            ->headers($http_request->getResponseHeader())
            ->cookie($http_request->getResponseCookies())
            ->body($http_request->getResponseBody());

        return $response;
    }

}

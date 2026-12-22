<?php

namespace Kohana\Request\Client;

use Kohana\Kohana;
use Kohana\Profiler;
use Kohana\Request;
use Kohana\Request\Exception;
use Kohana\Response;
use Kohana\Arr;
use Kohana\Request\Client;

/**
 * [Kohana/Request/Client/External] provides a wrapper for all external request
 * processing. This class should be extended by all drivers handling external
 * requests.
 *
 * Supported out of the box:
 *  - Curl (default)
 *  - PECL HTTP
 *  - Streams
 *
 * To select a specific external driver to use as the default driver, set the
 * following property within the Application bootstrap. Alternatively, the
 * client can be injected into the request object.
 *
 * @example
 *
 *       // In application bootstrap
 *       \Kohana\Request\Client\External::$client = '\Kohana\Request\Client\Stream';
 *
 *       // Add client to request
 *       $request = \Kohana\Request::factory('http://some.host.tld/foo/bar')
 *           ->client(\Kohana\Request\Client\External::factory('\Kohana\Request\Client\HTTP'));
 *
 * @package    Kohana
 * @category   Base
 * @author     Kohana Team
 * @copyright  (c) 2008-2012 Kohana Team
 * @license    https://kohana.top/license
 * @uses       [PECL HTTP](https://wiki.php.net/rfc/pecl_http)
 */
abstract class External extends Client
{
    /**
     * Use:
     *  - \Kohana\Request\Client\Curl (default)
     *  - \Kohana\Request\Client\HTTP
     *  - \Kohana\Request\Client\Stream
     *
     * @var     string    defines the external client to use by default
     */
    public static $client = 'Kohana\Request\Client\Curl';

    /**
     * Factory method to create a new \Kohana\Request\Client\External object based on
     * the client name passed, or defaulting to \Kohana\Request\Client\External::$client
     * by default.
     *
     * \Kohana\Request\Client\External::$client can be set in the application bootstrap.
     *
     * @param   array   $params parameters to pass to the client
     * @param string|null $client External client to use
     * @return  External
     * @throws  Exception
     */
    public static function factory(array $params = [], ?string $client = null): External
    {
        if ($client === null) {
            $client = External::$client;
        }

        $client = new $client($params);

        if (!$client instanceof External) {
            throw new \Kohana\Request\Exception('Selected client is not a Kohana\Request\Client\External object.');
        }

        return $client;
    }

    /**
     * @var     array     curl options
     * @link    https://www.php.net/manual/en/function.curl-setopt
     */
    protected $_options = [];

    /**
     * Processes the request, executing the controller action that handles this
     * request, determined by the [Kohana/Route].
     *
     * 1. Before the controller action is called, the [Kohana/Controller::before] method
     * will be called.
     * 2. Next the controller action will be called.
     * 3. After the controller action is called, the [Kohana/Controller::after] method
     * will be called.
     *
     * By default, the output from the controller is captured and returned, and
     * no headers are sent.
     *
     *     $request->execute();
     *
     * @param   Request   $request   A request object
     * @param   Response  $response  A response object
     * @return  Response
     * @uses    Kohana::$profiling
     * @uses    Profiler
     */
    public function execute_request(\Kohana\Request $request, \Kohana\Response $response): \Kohana\Response
    {
        if (\Kohana\Kohana::$profiling) {
            // Set the benchmark name
            $benchmark = '"' . $request->uri() . '"';

            if ($request !== \Kohana\Request::$initial && \Kohana\Request::$current) {
                // Add the parent request URI
                $benchmark .= ' « "' . \Kohana\Request::$current->uri() . '"';
            }

            // Start benchmarking
            $benchmark = \Kohana\Profiler::start('Requests', $benchmark);
        }

        // Store the current active request and replace current with new request
        $previous = \Kohana\Request::$current;
        \Kohana\Request::$current = $request;

        // Resolve the POST fields
        if ($post = $request->post()) {
            $request->body(http_build_query($post, null, '&'))
                ->headers('content-type', 'application/x-www-form-urlencoded; charset=' . \Kohana\Kohana::$charset);
        }

        $request->headers('content-length', (string) $request->content_length());

        // If Kohana expose, set the user-agent
        if (\Kohana\Kohana::$expose) {
            $request->headers('user-agent', \Kohana\Kohana::version());
        }

        try {
            $response = $this->_send_message($request, $response);
        } catch (\Exception $e) {
            // Restore the previous request
            \Kohana\Request::$current = $previous;

            if (isset($benchmark)) {
                // Delete the benchmark, it is invalid
                \Kohana\Profiler::delete($benchmark);
            }

            // Re-throw the exception
            throw $e;
        }

        // Restore the previous request
        \Kohana\Request::$current = $previous;

        if (isset($benchmark)) {
            // Stop the benchmark
            \Kohana\Profiler::stop($benchmark);
        }

        // Return the response
        return $response;
    }

    /**
     * Set and get options for this request.
     *
     * @param   mixed    $key    Option name, or array of options
     * @param   mixed    $value  Option value
     * @return  mixed|array|External
     */
    public function options($key = null, $value = null)
    {
        if ($key === null)
            return $this->_options;

        if (is_array($key)) {
            $this->_options = $key;
        } elseif ($value === null) {
            return Arr::get($this->_options, $key);
        } else {
            $this->_options[$key] = $value;
        }

        return $this;
    }

    /**
     * Sends the HTTP message [Kohana/Request] to a remote server and processes
     * the response.
     *
     * @param   Request   $request    Request to send
     * @param   Response  $response   Response to send
     * @return  Response
     */
    abstract protected function _send_message(\Kohana\Request $request, \Kohana\Response $response): \Kohana\Response;
}

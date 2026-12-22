<?php

namespace Kohana\Request\Client;

use Kohana\Exception;
use Kohana\Kohana;
use Kohana\Profiler;
use Kohana\Request;
use Kohana\Response;
use Kohana\Request\Client;
use ReflectionClass;

/**
 * Request Client for internal execution
 *
 * @package    Kohana
 * @category   Base
 * @author     Kohana Team
 * @copyright  (c) 2008-2012 Kohana Team
 * @license    https://kohana.top/license
 * @since      3.1.0
 */
class Internal extends Client
{
    /**
     * @var    array
     */
    protected $_previous_environment;

    /**
     * Processes the request, executing the controller action that handles this
     * request, determined by the [Kohana/Route].
     *
     *     $request->execute();
     *
     * @param Request $request
     * @param Response $response
     * @return  Response
     * @throws Exception
     * @uses    Kohana::$profiling
     * @uses    Profiler
     */
    public function execute_request(\Kohana\Request $request, \Kohana\Response $response): \Kohana\Response
    {
        // Build the namespace-relative controller name
        $segments = [];

        if ($directory = $request->directory()) {
            foreach (explode('/', str_replace('\\', '/', trim($directory, '/'))) as $segment) {
                $segments[] = ucfirst($segment);
            }
        }

        $segments[] = ucfirst($request->controller());
        $name = implode('\\', $segments);

        // Resolve the controller through the App -> Kohana fallback chain
        $class = \Kohana\Kohana::resolveClass($name, [\Kohana\Request::$baseClass, 'Kohana\\Controller']);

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

        // Store the currently active request
        $previous = \Kohana\Request::$current;

        // Change the current request to this request
        \Kohana\Request::$current = $request;

        try {
            if ($class === null) {
                throw \Kohana\HTTP\Exception::factory(404, 'The requested URL :uri was not found on this server.', [':uri' => $request->uri()])->request($request);
            }

            // Load the controller using reflection
            $reflection = new ReflectionClass($class);

            if ($reflection->isAbstract()) {
                throw new \Kohana\Exception('Cannot create instances of abstract :controller', [':controller' => $class]);
            }

            // Create a new instance of the controller
            $controller = $reflection->newInstance($request, $response);

            // Run the controller's execute() method
            $response = $reflection->getMethod('execute')->invoke($controller);

            if (!$response instanceof \Kohana\Response) {
                // Controller failed to return a Response.
                throw new \Kohana\Exception('Controller failed to return a Response');
            }
        } catch (\Kohana\HTTP\Exception $e) {
            // Store the request context in the Exception
            if ($e->request() === null) {
                $e->request($request);
            }

            // Get the response via the Exception
            $response = $e->get_response();
        } catch (\Exception $e) {
            // Generate an appropriate Response object
            $response = \Kohana\Exception::_handler($e);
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

}

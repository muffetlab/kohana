<?php

namespace Kohana\HTTP;

use Kohana\Cache as KohanaCache;
use Kohana\Cache\Exception;
use Kohana\Exception as KohanaException;
use Kohana\Request;
use Kohana\Request\Client;
use Kohana\Response;
use Kohana\Arr;
use Kohana\Cache\Arithmetic;

/**
 * HTTP Caching adaptor class that provides caching services to the
 * [Kohana/Request/Client] class, using HTTP cache control logic as defined in
 * RFC 2616.
 *
 * @package    Kohana
 * @category   Base
 * @author     Kohana Team
 * @copyright  (c) 2008-2012 Kohana Team
 * @license    https://kohana.top/license
 * @since      3.2.0
 */
class Cache
{
    const CACHE_STATUS_KEY = 'x-cache-status';
    const CACHE_STATUS_SAVED = 'SAVED';
    const CACHE_STATUS_HIT = 'HIT';
    const CACHE_STATUS_MISS = 'MISS';
    const CACHE_HIT_KEY = 'x-cache-hits';

    /**
     * Factory method for \Kohana\HTTP\Cache that provides a convenient dependency
     * injector for the Cache library.
     *
     *      // Create \Kohana\HTTP\Cache with named cache engine
     *      $http_cache = \Kohana\HTTP\Cache::factory('memcached', ['allow_private_cache' => false]);
     *
     *      // Create \Kohana\HTTP\Cache with supplied cache engine
     *      $http_cache = \Kohana\HTTP\Cache::factory(\Kohana\Cache::instance('memcached'), ['allow_private_cache' => false]);
     *
     * @param mixed $cache cache engine to use
     * @param array $options options to set to this class
     * @return  Cache
     * @throws Exception
     * @throws KohanaException
     * @uses    KohanaCache
     */
    public static function factory($cache, array $options = []): Cache
    {
        if (!$cache instanceof \Kohana\Cache) {
            $cache = \Kohana\Cache::instance($cache);
        }

        $options['cache'] = $cache;

        return new Cache($options);
    }

    /**
     * Basic cache key generator that hashes the entire request and returns
     * it. This is fine for static content, or dynamic content where user
     * specific information is encoded into the request.
     *
     *      // Generate cache key
     *      $cache_key = \Kohana\HTTP\Cache::basic_cache_key_generator($request);
     *
     * @param   Request $request
     * @return  string
     */
    public static function basic_cache_key_generator(\Kohana\Request $request): string
    {
        $uri = $request->uri();
        $query = $request->query();
        $headers = $request->headers()->getArrayCopy();
        $body = $request->body();

        return sha1($uri . '?' . http_build_query($query, null, '&') . '~' . implode('~', $headers) . '~' . $body);
    }

    /**
     * @var     KohanaCache    cache driver to use for HTTP caching
     */
    protected $_cache;

    /**
     * @var    callback  Cache key generator callback
     */
    protected $_cache_key_callback;

    /**
     * @var    bool Defines whether this client should cache `private` cache directives
     * @link   https://www.rfc-editor.org/rfc/rfc9111#name-private
     */
    protected $_allow_private_cache = false;

    /**
     * @var    int       The timestamp of the request
     */
    protected $_request_time;

    /**
     * @var    int       The timestamp of the response
     */
    protected $_response_time;

    /**
     * Constructor method for this class. Allows dependency injection of the
     * required components such as `Cache` and the cache key generator.
     *
     * @param array $options
     * @throws KohanaException
     */
    public function __construct(array $options = [])
    {
        foreach ($options as $key => $value) {
            if (method_exists($this, $key)) {
                $this->$key($value);
            }
        }

        if ($this->_cache_key_callback === null) {
            $this->cache_key_callback('Kohana\HTTP\Cache::basic_cache_key_generator');
        }
    }

    /**
     * Executes the supplied [Kohana/Request] with the supplied [Kohana/Request/Client].
     * Before execution, the \Kohana\HTTP\Cache adapter checks the request type,
     * destructive requests such as `POST`, `PUT` and `DELETE` will bypass
     * cache completely and ensure the response is not cached. All other
     * Request methods will allow caching, if the rules are met.
     *
     * @param Client $client client to execute with Cache-Control
     * @param Request $request request to execute with client
     * @param Response $response A response object
     * @return false|Header|mixed|Response
     * @throws Exception
     */
    public function execute(\Kohana\Request\Client $client, \Kohana\Request $request, \Kohana\Response $response)
    {
        if (!$this->_cache instanceof \Kohana\Cache)
            return $client->execute_request($request, $response);

        // If this is a destructive request, by-pass cache completely
        if (in_array($request->method(), [
                \Kohana\HTTP\Request::POST,
                \Kohana\HTTP\Request::PUT,
                \Kohana\HTTP\Request::DELETE
            ])) {
            // Kill existing caches for this request
            $this->invalidate_cache($request);

            $response = $client->execute_request($request, $response);

            $cache_control = \Kohana\HTTP\Header::create_cache_control([
                    'no-cache',
                    'must-revalidate'
            ]);

            // Ensure client respects destructive action
            return $response->headers('cache-control', $cache_control);
        }

        // Create the cache key
        $cache_key = $this->create_cache_key($request, $this->_cache_key_callback);

        // Try and return cached version
        if (($cached_response = $this->cache_response($cache_key, $request)) instanceof \Kohana\Response)
            return $cached_response;

        // Start request time
        $this->_request_time = time();

        // Execute the request with the Request client
        $response = $client->execute_request($request, $response);

        // Stop response time
        $this->_response_time = time() - $this->_request_time;

        // Cache the response
        $this->cache_response($cache_key, $request, $response);

        $response->headers(Cache::CACHE_STATUS_KEY, Cache::CACHE_STATUS_MISS);

        return $response;
    }

    /**
     * Invalidate a cached response for the [Kohana/Request] supplied.
     * This has the effect of deleting the response from the
     * [Kohana/Cache] entry.
     *
     * @param   Request  $request Response to remove from cache
     * @return  void
     */
    public function invalidate_cache(\Kohana\Request $request)
    {
        if (($cache = $this->cache()) instanceof \Kohana\Cache) {
            $cache->delete($this->create_cache_key($request, $this->_cache_key_callback));
        }
    }

    /**
     * Getter and setter for the internal caching engine,
     * used to cache responses if available and valid.
     *
     * @param KohanaCache|null $cache engine to use for caching
     * @return KohanaCache|Cache
     */
    public function cache(\Kohana\Cache $cache = null)
    {
        if ($cache === null)
            return $this->_cache;

        $this->_cache = $cache;
        return $this;
    }

    /**
     * Gets or sets the [Kohana/Request/Client::allow_private_cache] setting.
     * If set to `true`, the client will also cache cache-control directives
     * that have the `private` setting.
     *
     * @link    https://www.rfc-editor.org/rfc/rfc9111#name-private
     * @param bool|null $setting Allow caching of privately marked responses
     * @return bool|Cache
     */
    public function allow_private_cache(bool $setting = null)
    {
        if ($setting === null)
            return $this->_allow_private_cache;

        $this->_allow_private_cache = $setting;
        return $this;
    }

    /**
     * Sets or gets the cache key generator callback for this caching
     * class. The cache key generator provides a unique hash based on the
     * `Request` object passed to it.
     *
     * The default generator is [Kohana/HTTP/Cache::basic_cache_key_generator()], which
     * serializes the entire `\Kohana\HTTP\Request` into a unique sha1 hash. This will
     * provide basic caching for static and simple dynamic pages. More complex
     * algorithms can be defined and then passed into `\Kohana\HTTP\Cache` using this
     * method.
     *
     *      // Get the cache key callback
     *      $callback = $http_cache->cache_key_callback();
     *
     *      // Set the cache key callback
     *      $http_cache->cache_key_callback('Foo::cache_key');
     *
     *      // Alternatively, in PHP 5.3 use a closure
     *      $http_cache->cache_key_callback(function (Request $request) {
     *            return sha1($request->render());
     *      });
     *
     * @param callable|null $callback
     * @return callable|Cache
     * @throws KohanaException
     */
    public function cache_key_callback(callable $callback = null)
    {
        if ($callback === null)
            return $this->_cache_key_callback;

        if (!is_callable($callback))
            throw new \Kohana\Exception('cache_key_callback must be callable!');

        $this->_cache_key_callback = $callback;
        return $this;
    }

    /**
     * Creates a cache key for the request to use for caching
     * [Kohana/Response] returned by [Kohana/Request::execute].
     *
     * This is the default cache key generating logic, but can be overridden
     * by setting [Kohana/HTTP/Cache::cache_key_callback()].
     *
     * @param   Request     $request    request to create key for
     * @param   callable    $callback   optional callback to use instead of built-in method
     * @return  string
     */
    public function create_cache_key(\Kohana\Request $request, $callback = false): string
    {
        if (is_callable($callback))
            return call_user_func($callback, $request);
        else
            return Cache::basic_cache_key_generator($request);
    }

    /**
     * Controls whether the response can be cached. Uses HTTP
     * protocol to determine whether the response can be cached.
     *
     * @link    https://www.rfc-editor.org/rfc/rfc9111#name-storing-responses-in-caches RFC 9111
     * @param   Response  $response The Response
     * @return  bool
     */
    public function set_cache(\Kohana\Response $response): bool
    {
        $headers = $response->headers()->getArrayCopy();

        if ($cache_control = Arr::get($headers, 'cache-control')) {
            // Parse the cache control
            $cache_control = \Kohana\HTTP\Header::parse_cache_control($cache_control);

            // If the no-cache or no-store directive is set, return
            if (array_intersect($cache_control, ['no-cache', 'no-store']))
                return false;

            // Check for private cache and get out of here if invalid
            if (!$this->_allow_private_cache && in_array('private', $cache_control)) {
                if (!isset($cache_control['s-maxage']))
                    return false;

                // If there is an s-maxage directive we can use that
                $cache_control['max-age'] = $cache_control['s-maxage'];
            }

            // Check that max-age has been set and if it is valid for caching
            if (isset($cache_control['max-age']) && $cache_control['max-age'] < 1)
                return false;
        }

        if (($expires = Arr::get($headers, 'expires')) && !isset($cache_control['max-age'])) {
            // Can't cache things that have expired already
            if (strtotime($expires) <= time())
                return false;
        }

        return true;
    }

    /**
     * Caches a [Kohana/Response] using the supplied [Kohana/Cache]
     * and the key generated by [Kohana/Request/Client::_create_cache_key].
     *
     * If not response is supplied, the cache will be checked for an existing
     * one that is available.
     *
     * @param string $key the cache key to use
     * @param Request $request the HTTP Request
     * @param Response|null $response the HTTP Response
     * @return bool|Response
     * @throws Exception
     */
    public function cache_response(string $key, \Kohana\Request $request, \Kohana\Response $response = null)
    {
        if (!$this->_cache instanceof \Kohana\Cache)
            return false;

        // Check for Pragma: no-cache
        if ($pragma = $request->headers('pragma')) {
            if ($pragma === 'no-cache')
                return false;
            elseif (is_array($pragma) && in_array('no-cache', $pragma))
                return false;
        }

        // If there is no response, lookup an existing cached response
        if ($response === null) {
            $response = $this->_cache->get($key);

            if (!$response instanceof \Kohana\Response)
                return false;

            // Do cache hit arithmetic, using fast arithmetic if available
            if ($this->_cache instanceof Arithmetic) {
                $hit_count = $this->_cache->increment(Cache::CACHE_HIT_KEY . $key);
            } else {
                $hit_count = $this->_cache->get(Cache::CACHE_HIT_KEY . $key);
                $this->_cache->set(Cache::CACHE_HIT_KEY . $key, ++$hit_count);
            }

            // Update the header to have correct HIT status and count
            $response->headers(Cache::CACHE_STATUS_KEY, Cache::CACHE_STATUS_HIT)
                ->headers(Cache::CACHE_HIT_KEY, $hit_count);

            return $response;
        } else {
            if (($ttl = $this->cache_lifetime($response)) === false)
                return false;

            $response->headers(Cache::CACHE_STATUS_KEY, Cache::CACHE_STATUS_SAVED);

            // Set the hit count to zero
            $this->_cache->set(Cache::CACHE_HIT_KEY . $key, 0);

            return $this->_cache->set($key, $response, $ttl);
        }
    }

    /**
     * Calculates the total Time To Live based on the specification
     * RFC 2616 cache lifetime rules.
     *
     * @param   Response  $response  Response to evaluate
     * @return  mixed  TTL value or false if the response should not be cached
     */
    public function cache_lifetime(\Kohana\Response $response)
    {
        // Get out of here if this cannot be cached
        if (!$this->set_cache($response))
            return false;

        // Calculate apparent age
        if ($date = $response->headers('date')) {
            $apparent_age = max(0, $this->_response_time - strtotime($date));
        } else {
            $apparent_age = max(0, $this->_response_time);
        }

        // Calculate corrected received age
        if ($age = $response->headers('age')) {
            $corrected_received_age = max($apparent_age, intval($age));
        } else {
            $corrected_received_age = $apparent_age;
        }

        // Corrected initial age
        $corrected_initial_age = $corrected_received_age + $this->request_execution_time();

        // Resident time
        $resident_time = time() - $this->_response_time;

        // Current age
        $current_age = $corrected_initial_age + $resident_time;

        // Prepare the cache freshness lifetime
        $ttl = null;

        // Cache control overrides
        if ($cache_control = $response->headers('cache-control')) {
            // Parse the cache control header
            $cache_control = \Kohana\HTTP\Header::parse_cache_control($cache_control);

            if (isset($cache_control['max-age'])) {
                $ttl = $cache_control['max-age'];
            }

            if (isset($cache_control['s-maxage']) && isset($cache_control['private']) && $this->_allow_private_cache) {
                $ttl = $cache_control['s-maxage'];
            }

            if (isset($cache_control['max-stale']) && !isset($cache_control['must-revalidate'])) {
                $ttl = $current_age + $cache_control['max-stale'];
            }
        }

        // If we have a TTL at this point, return
        if ($ttl !== null)
            return $ttl;

        if ($expires = $response->headers('expires'))
            return strtotime($expires) - $current_age;

        return false;
    }

    /**
     * Returns the duration of the last request execution.
     * Either returns the time of completed requests or
     * `false` if the request hasn't finished executing, or
     * is yet to be run.
     *
     * @return false|int
     */
    public function request_execution_time()
    {
        if ($this->_request_time === null || $this->_response_time === null)
            return false;

        return $this->_response_time - $this->_request_time;
    }

}

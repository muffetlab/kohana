# Custom Error Pages

Custom error pages allow you to display a friendly error message to users, rather than the standard Kohana stack trace.

## Prerequisites

1. You will need `'errors' => true` passed to [Kohana/Kohana::init]. This will convert PHP-errors into exceptions which are easier to handle (The default value is `true`).
2. Custom error pages will only be used to handle thrown [Kohana/HTTP/Exception]'s. If you simply set a status of, for example, 404 via [Kohana/Response::status] the custom page will not be used.
3. Register `application/classes/Kohana/` for the `Kohana\` prefix in your project's root `composer.json` and run `composer dump-autoload`, so application classes take precedence over framework classes. See [Overriding Framework Classes](extension) for details.

## Overriding the \Kohana\HTTP\Exception classes

Handling [Kohana/HTTP/Exception]'s in Kohana has become easier with the changes introduced in 3.3.

For each [Kohana/HTTP/Exception] class we can individually override the generation of the [Kohana/Response] instance. Under Composer's PSR-4 loader, a replacement declares the **same FQCN** under `application/classes/Kohana/` and is a complete class — the framework file is never loaded, so a class must never extend itself, and there is no implicit parent to inherit from. Keep any properties or methods from the original class that you still need.

[!!] Note: We can also use HMVC to issue a sub-request to another page rather than generating the [Kohana/Response] in the [Kohana/HTTP/Exception] itself.

For example, to handle 404 pages we can replace `\Kohana\HTTP\Exception\Status404` in `application/classes/Kohana/HTTP/Exception/Status404.php`:

    <?php

    namespace Kohana\HTTP\Exception;

    use Kohana\HTTP\Exception;
    use Kohana\Response;
    use Kohana\View;

    class Status404 extends Exception
    {
        /**
         * @var int HTTP 404 Not Found
         */
        protected $_code = 404;

        /**
         * Generate a Response for the 404 Exception.
         *
         * The user should be shown a nice 404 page.
         *
         * @return Response
         */
        public function get_response(): Response
        {
            $view = View::factory('errors/404');

            // Remembering that `$this` is an instance of \Kohana\HTTP\Exception\Status404
            $view->message = $this->getMessage();

            return Response::factory()
                ->status(404)
                ->body($view->render());
        }
    }

Another example, this time to handle 401 Unauthorized errors (aka "Not Logged In") we can replace `\Kohana\HTTP\Exception\Status401` in `application/classes/Kohana/HTTP/Exception/Status401.php`:

    <?php

    namespace Kohana\HTTP\Exception;

    use Kohana\Response;
    use Kohana\URL;

    class Status401 extends Expected
    {
        /**
         * @var int HTTP 401 Unauthorized
         */
        protected $_code = 401;

        /**
         * Generate a Response for the 401 Exception.
         *
         * The user should be redirect to a login page.
         *
         * @return Response
         */
        public function get_response(): Response
        {
            return Response::factory()
                ->status(401)
                ->headers('Location', URL::site('account/login'));
        }
    }

Finally, to override the default [Kohana/Response] for all [Kohana/HTTP/Exception]'s without a more specific override we can replace `\Kohana\HTTP\Exception` in `application/classes/Kohana/HTTP/Exception.php`. Because this is a full replacement of the base class, it extends `\Kohana\Exception` (not itself) and calls `\Kohana\Exception::response($this)` where the original called `parent::get_response()`:

    <?php

    namespace Kohana\HTTP;

    use Exception as PhpException;
    use Kohana\Exception as KohanaException;
    use Kohana\Kohana;
    use Kohana\Request;
    use Kohana\Response;
    use Kohana\View;

    abstract class Exception extends KohanaException
    {
        /**
         * Creates a \Kohana\HTTP\Exception of the specified type.
         *
         * @param int $code the http status code
         * @param string $message Status message, custom content to display with error
         * @param array|null $variables translation variables
         * @param PhpException|null $previous
         * @return Exception
         */
        public static function factory(int $code, string $message = '', array $variables = null, PhpException $previous = null): Exception
        {
            $class = 'Kohana\HTTP\Exception\Status' . $code;

            return new $class($message, $variables, $previous);
        }

        /**
         * @var int http status code
         */
        protected $_code = 0;

        /**
         * @var Request|null Request instance that triggered this exception.
         */
        protected $_request;

        /**
         * Creates a new translated exception.
         */
        public function __construct(string $message = '', array $variables = null, PhpException $previous = null)
        {
            parent::__construct($message, $variables, $this->_code, $previous);
        }

        /**
         * Store the Request that triggered this exception.
         *
         * @return Exception|Request
         */
        public function request(Request $request = null)
        {
            if ($request === null)
                return $this->_request;

            $this->_request = $request;

            return $this;
        }

        /**
         * Generate a Response for all exceptions without a more specific override.
         *
         * The user should see a nice error page, however, if we are in development
         * mode we should show the normal Kohana error page.
         *
         * @return Response
         */
        public function get_response(): Response
        {
            // Let's log the exception, just in case it's important!
            KohanaException::log($this);

            if (Kohana::$environment >= Kohana::DEVELOPMENT) {
                // Show the normal Kohana error page.
                return KohanaException::response($this);
            } else {
                // Generate a nicer looking "Oops" page.
                $view = View::factory('errors/default');

                return Response::factory()
                    ->status($this->getCode())
                    ->body($view->render());
            }
        }
    }

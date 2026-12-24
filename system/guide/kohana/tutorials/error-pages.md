# Custom Error Pages

Custom error pages allow you to display a friendly error message to users, rather than the standard Kohana stack trace.

## Prerequisites

1. You will need `'errors' => true` passed to [Kohana/Kohana::init]. This will convert PHP-errors into exceptions which are easier to handle (The default value is `true`).
2. Custom error pages will only be used to handle throw [Kohana/HTTP/Exception]'s. If you simply set a status of, for example, 404 via [Kohana/Response::status] the custom page will not be used.

## Extending the \Kohana\HTTP\Exception classes

Handling [Kohana/HTTP/Exception]'s in Kohana has become easier with the changes introduced in 3.3.

For each [Kohana/HTTP/Exception] class we can individually override the generation of the [Kohana/Response] instance.

[!!] Note: We can also use HMVC to issue a sub-request to another page rather than generating the [Kohana/Response] in the [Kohana/HTTP/Exception] itself.

For example, to handle 404 pages we can do this in APPPATH/classes/HTTP/Exception/404.php:

    class \Kohana\HTTP\Exception\404 extends \Kohana\HTTP\Exception\Status404
    {
        /**
         * Generate a Response for the 404 Exception.
         *
         * The user should be shown a nice 404 page.
         *
         * @return Kohana\Response
         */
        public function get_response()
        {
            $view = \Kohana\View::factory('errors/404');

            // Remembering that `$this` is an instance of \Kohana\HTTP\Exception\404
            $view->message = $this->getMessage();

            $response = \Kohana\Response::factory()
                ->status(404)
                ->body($view->render());

            return $response;
        }
    }

Another example, this time to handle 401 Unauthorized errors (aka "Not Logged In") we can do this in APPPATH/classes/HTTP/Exception/401.php:

    class \Kohana\HTTP\Exception\401 extends \Kohana\HTTP\Exception\Status401
    {
        /**
         * Generate a Response for the 401 Exception.
         *
         * The user should be redirect to a login page.
         *
         * @return Kohana\Response
         */
        public function get_response()
        {
            $response = \Kohana\Response::factory()
                ->status(401)
                ->headers('Location', \Kohana\URL::site('account/login'));

            return $response;
        }
    }

Finally, to override the default [Kohana/Response] for all [Kohana/HTTP/Exception]'s without a more specific override we can do this in APPPATH/classes/HTTP/Exception.php:

    class \Kohana\HTTP\Exception extends \Kohana\HTTP\Exception
    {
        /**
         * Generate a Response for all exceptions without a more specific override.
         *
         * The user should see a nice error page, however, if we are in development
         * mode we should show the normal Kohana error page.
         *
         * @return Kohana\Response
         */
        public function get_response()
        {
            // Let's log the exception, just in case it's important!
            \Kohana\Exception::log($this);

            if (\Kohana\Kohana::$environment >= \Kohana\Kohana::DEVELOPMENT) {
                // Show the normal Kohana error page.
                return parent::get_response();
            } else {
                // Generate a nicer looking "Oops" page.
                $view = \Kohana\View::factory('errors/default');

                $response = \Kohana\Response::factory()
                    ->status($this->getCode())
                    ->body($view->render());

                return $response;
            }
        }
    }
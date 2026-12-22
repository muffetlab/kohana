<?php

namespace Kohana\HTTP\Exception;

use Kohana\Exception;
use Kohana\Kohana;
use Kohana\URL;

/**
 * Redirect HTTP exception class. Used for all [Kohana/HTTP/Exception]'s where the status
 * code indicates a redirect.
 *
 * E.g. [Kohana/HTTP/Exception/Status301], [Kohana/HTTP/Exception/Status302] and most of the other 30x's
 *
 * @package    Kohana
 * @category   Exceptions
 * @author     Kohana Team
 * @copyright  (c) 2008-2012 Kohana Team
 * @license    https://kohana.top/license
 */
abstract class Redirect extends Expected
{
    /**
     * Specifies the URI to redirect to.
     *
     * @param string|null $uri URI of the proxy
     * @throws Exception
     */
    public function location(string $uri = null)
    {
        if ($uri === null)
            return $this->headers('Location');

        if (strpos($uri, '://') === false) {
            // Make the URI into a URL
            $uri = URL::site($uri, true, !empty(Kohana::$index_file));
        }

        $this->headers('Location', $uri);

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
        if ($this->headers('location') === null)
            throw new \Kohana\Exception('A \'location\' must be specified for a redirect');

        return true;
    }

}

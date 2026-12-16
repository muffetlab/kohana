<?php

namespace Kohana\HTTP;

/**
 * An HTTP Response specific interface that adds the methods required
 * by HTTP responses. Over and above [Kohana/HTTP/Message], this
 * interface provides status.
 *
 * @package    Kohana
 * @category   HTTP
 * @author     Kohana Team
 * @since      3.1.0
 * @copyright  (c) 2008-2014 Kohana Team
 * @license    https://kohana.top/license
 */
interface Response extends Message
{
    /**
     * Sets or gets the HTTP status from this response.
     *
     *      // Set the HTTP status to 404 Not Found
     *      $response = \Kohana\Response::factory()
     *              ->status(404);
     *
     *      // Get the current status
     *      $status = $response->status();
     *
     * @param int|null $code Status to set to this response
     * @return  mixed
     */
    public function status(int $code = null);
}

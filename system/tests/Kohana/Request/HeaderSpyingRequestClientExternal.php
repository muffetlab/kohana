<?php

namespace Kohana\Tests\Request;

use Kohana\Request;
use Kohana\Request\Client\External;
use Kohana\Response;

/**
 * A dummy \Kohana\Request\Client\External implementation, that spies on the headers of the request.
 */
class HeaderSpyingRequestClientExternal extends External
{
    private $headers;

    protected function _send_message(Request $request, Response $response): Response
    {
        $this->headers = $request->headers();

        return $response;
    }

    public function get_received_request_headers()
    {
        return $this->headers;
    }
}

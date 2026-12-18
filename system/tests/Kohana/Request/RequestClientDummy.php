<?php

namespace Kohana\Tests\Request;

use Kohana\Arr;
use Kohana\Controller;
use Kohana\Exception;

/**
 * Dummy controller class that acts as a shunt - passing back request information in the response to allow inspection.
 */
class RequestClientDummy extends Controller
{
    /**
     * Takes an urlencoded 'data' parameter from the route and uses it to craft a response. Redirect chains can be
     * tested by passing another encoded URI as a location header with an appropriate status code.
     *
     * @throws Exception
     */
    public function action_fake()
    {
        parse_str(urldecode($this->request->param('data')), $data);
        $this->response->status(Arr::get($data, 'status', 200));
        $this->response->headers(Arr::get($data, 'header', []));
        $this->response->body(json_encode([
            'body' => Arr::get($data, 'body', 'ok'),
            'rq_headers' => $this->request->headers(),
            'rq_body' => $this->request->body(),
            'rq_method' => $this->request->method(),
        ]));
    }
}

<?php

namespace Kohana\Tests\request;

use Kohana\Controller;

class RequestTestDummy extends Controller
{
    /**
     * Hard coded dummy response
     */
    protected $dummy_response = 'this is a dummy response';

    public function action_foobar()
    {
        $this->response->body($this->dummy_response);
    }

    public function get_expected_response()
    {
        return $this->dummy_response;
    }
}

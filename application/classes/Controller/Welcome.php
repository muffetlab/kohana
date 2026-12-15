<?php

class Controller_Welcome extends \Kohana\Controller
{
    public function action_index()
    {
        $this->response->body('hello, world!');
    }

}

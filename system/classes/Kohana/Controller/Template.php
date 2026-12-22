<?php

namespace Kohana\Controller;

use Kohana\View;
use Kohana\Controller;

/**
 * Abstract controller class for automatic templating.
 *
 * @package    Kohana
 * @category   Controller
 * @author     Kohana Team
 * @copyright  (c) 2008-2012 Kohana Team
 * @license    https://kohana.top/license
 */
abstract class Template extends Controller
{
    /**
     * @var  View  page template
     */
    public $template = 'template';

    /**
     * @var bool auto render template
     * */
    public $auto_render = true;

    /**
     * Loads the template [Kohana/View] object.
     */
    public function before()
    {
        parent::before();

        if ($this->auto_render === true) {
            // Load the template
            $this->template = \Kohana\View::factory($this->template);
        }
    }

    /**
     * Assigns the template [Kohana/View] as the request response.
     */
    public function after()
    {
        if ($this->auto_render === true) {
            $this->response->body($this->template->render());
        }

        parent::after();
    }

}

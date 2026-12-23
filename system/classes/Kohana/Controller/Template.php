<?php

namespace Kohana\Controller;

use Kohana\View;
use Kohana\Controller;
use Kohana\View\Exception;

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
     *
     * @throws Exception
     */
    public function before()
    {
        parent::before();

        if ($this->auto_render === true) {
            // Load the template
            $this->template = View::factory($this->template);
        }
    }

    /**
     * Assigns the template [Kohana/View] as the request response.
     *
     * @throws Exception
     */
    public function after()
    {
        if ($this->auto_render === true) {
            $this->response->body($this->template->render());
        }

        parent::after();
    }

}

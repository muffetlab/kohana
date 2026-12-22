<?php

namespace Kohana\Task;

use Kohana\Minion\Task;
use Kohana\View;

/**
 * Help task to display general instructions and list all tasks
 *
 * @package    Kohana
 * @category   Helpers
 * @author     Kohana Team
 * @copyright  (c) 2009-2011 Kohana Team
 * @license    https://kohana.top/license
 */
class Help extends Task
{
    /**
     * Generates a help list for all tasks
     *
     * @return void
     */
    protected function _execute(array $params)
    {
        $tasks = $this->_compile_task_list();

        $view = new View('minion/help/list');

        $view->set('tasks', $tasks);

        echo $view;
    }

}

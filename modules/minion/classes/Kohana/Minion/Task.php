<?php

namespace Kohana\Minion;

use Kohana\Minion\Exception\InvalidTask;
use Kohana\Validation;
use Kohana\View\Exception as ViewException;
use ReflectionClass;
use ReflectionException;
use Kohana\Arr;
use Kohana\Kohana;
use Kohana\View;

/**
 * Interface that all minion tasks must implement
 *
 * @package    Kohana
 * @category   Minion
 * @author     Kohana Team
 * @copyright  (c) 2009-2011 Kohana Team
 * @license    https://kohana.top/license
 */
abstract class Task
{
    /**
     * The separator used to separate different levels of tasks
     * @var string
     */
    public static $task_separator = ':';

    /**
     * Namespace root for application tasks
     * @var string
     */
    public static $taskNamespace = 'App\\Task';

    /**
     * Converts a task (e.g. db:migrate to a namespace-relative class name)
     *
     * @param string $task Task name
     * @return string Class name
     */
    public static function convert_task_to_class_name(string $task): string
    {
        $task = trim($task);

        if (empty($task))
            return '';

        return implode('\\', array_map('ucfirst', explode(Task::$task_separator, $task)));
    }

    /**
     * Gets the task name of a task class / task object
     *
     * @param string|Task $class The task class / object
     * @return string             The task name
     */
    public static function convert_class_to_task($class): string
    {
        if (is_object($class)) {
            $class = get_class($class);
        }

        foreach ([Task::$taskNamespace . '\\', 'Kohana\\Task\\'] as $prefix) {
            if (strpos($class, $prefix) === 0) {
                $class = substr($class, strlen($prefix));
                break;
            }
        }

        return strtolower(str_replace('\\', Task::$task_separator, $class));
    }

    /**
     * Factory for loading minion tasks
     *
     * @param array $options An array of command line options. It should contain the 'task' key
     * @return Task The Minion task
     * @throws InvalidTask
     */
    public static function factory(array $options): Task
    {
        if (($task = Arr::get($options, 'task')) !== null) {
            unset($options['task']);
        } else if (($task = Arr::get($options, 0)) !== null) {
            // The first positional argument (aka 0) may be the task name
            unset($options[0]);
        } else {
            // If we didn't get a valid task, generate the help
            $task = 'help';
        }

        $name = Task::convert_task_to_class_name($task);
        $class = Kohana::resolveClass($name, [Task::$taskNamespace, 'Kohana\\Task']);

        if ($class === null) {
            throw new Exception\InvalidTask("Task ':task' is not a valid minion task", [':task' => $name]);
        }

        $instance = new $class;

        if (!$instance instanceof Task) {
            throw new Exception\InvalidTask("Task ':task' is not a valid minion task", [':task' => $class]);
        }

        $instance->set_options($options);

        // Show the help page for this task if requested
        if (array_key_exists('help', $options)) {
            $instance->_method = '_help';
        }

        return $instance;
    }

    /**
     * The list of options this task accepts and their default values.
     *
     *     protected $_options = [
     *         'limit' => 4,
     *         'table' => null,
     *     ];
     *
     * @var array
     */
    protected $_options = [];

    /**
     * Populated with the accepted options for this task.
     * This array is automatically populated based on $_options.
     *
     * @var array
     */
    protected $_accepted_options = [];
    protected $_method = '_execute';

    protected function __construct()
    {
        // Populate $_accepted_options based on keys from $_options
        $this->_accepted_options = array_keys($this->_options);
    }

    /**
     * The file passed to \Kohana\Validation::errors() when validation fails
     * @var string|null
     */
    protected $_errors_file = 'validation';

    /**
     * Gets the task name for the task
     *
     * @return string
     */
    public function __toString()
    {
        static $task_name = null;

        if ($task_name === null) {
            $task_name = Task::convert_class_to_task($this);
        }

        return $task_name;
    }

    /**
     * Sets options for this task
     *
     * @param array $options The array of options to set
     * @return Task
     */
    public function set_options(array $options): Task
    {
        foreach ($options as $key => $value) {
            $this->_options[$key] = $value;
        }

        return $this;
    }

    /**
     * Get the options that were passed into this task with their defaults
     *
     * @return array
     */
    public function get_options(): array
    {
        return $this->_options;
    }

    /**
     * Get a set of options that this task can accept
     *
     * @return array
     */
    public function get_accepted_options(): array
    {
        return $this->_accepted_options;
    }

    /**
     * Adds any validation rules/labels for validating _options
     *
     *     public function build_validation(Validation $validation)
     *     {
     *         return parent::build_validation($validation)
     *             ->rule('paramname', 'not_empty'); // Require this param
     *     }
     *
     * @param Validation $validation the validation object to add rules to
     *
     * @return Validation
     */
    public function build_validation(\Kohana\Validation $validation): \Kohana\Validation
    {
        // Add a rule to each key making sure it's in the task
        foreach ($validation->data() as $key => $value) {
            $validation->rule($key, [$this, 'valid_option'], [':validation', ':field']);
        }

        return $validation;
    }

    /**
     * Returns $_errors_file
     *
     * @return string
     */
    public function get_errors_file(): ?string
    {
        return $this->_errors_file;
    }

    /**
     * Execute the task with the specified set of options
     *
     * @return void
     * @throws ReflectionException
     * @throws ViewException
     */
    public function execute()
    {
        $options = $this->get_options();

        // Validate $options
        $validation = \Kohana\Validation::factory($options);
        $validation = $this->build_validation($validation);

        if ($this->_method !== '_help' && !$validation->check()) {
            echo View::factory('minion/error/validation')
                ->set('task', Task::convert_class_to_task($this))
                ->set('errors', $validation->errors($this->get_errors_file()));
        } else {
            // Finally, run the task
            $method = $this->_method;
            echo $this->{$method}($options);
        }
    }

    abstract protected function _execute(array $params);

    /**
     * Outputs help for this task
     *
     * @return void
     * @throws ViewException
     */
    protected function _help(array $params)
    {
        $this->_compile_task_list();

        $inspector = new ReflectionClass($this);

        list($description, $tags) = $this->_parse_doccomment($inspector->getDocComment());

        $view = View::factory('minion/help/task')
            ->set('description', $description)
            ->set('tags', (array) $tags)
            ->set('task', Task::convert_class_to_task($this));

        echo $view;
    }

    public function valid_option(\Kohana\Validation $validation, $option)
    {
        if (!in_array($option, $this->_accepted_options)) {
            $validation->error($option, 'minion_option');
        }
    }

    /**
     * Parses a doc comment, extracting both the comment and any tags associated
     *
     * Based on the code in \Kohana\Kodoc::parse()
     *
     * @param string $comment The comment to parse
     * @return array First element is the comment, second is an array of tags
     */
    protected function _parse_doccomment(string $comment): array
    {
        // Normalize all new lines to \n
        $comment = str_replace(["\r\n", "\n"], "\n", $comment);

        // Remove the phpdoc open/close tags and split
        $comment = array_slice(explode("\n", $comment), 1, -1);

        // Tag content
        $tags = [];

        foreach ($comment as $i => $line) {
            // Remove all leading whitespace
            $line = preg_replace('/^\s*\* ?/m', '', $line);

            // Search this line for a tag
            if (preg_match('/^@(\S+)(?:\s*(.+))?$/', $line, $matches)) {
                // This is a tag line
                unset($comment[$i]);

                $name = $matches[1];
                $text = $matches[2] ?? '';

                $tags[$name] = $text;
            } else {
                $comment[$i] = (string) $line;
            }
        }

        $comment = trim(implode("\n", $comment));

        return [$comment, $tags];
    }

    /**
     * Compiles a list of available tasks from the registered PSR-4 roots
     *
     * @param array|null $classes Optional [class => file] map, defaults to the Task/ directories
     * @return array Compiled tasks
     */
    protected function _compile_task_list(array $classes = null): array
    {
        if ($classes === null) {
            $classes = Kohana::psr4Files('Task');
        }

        $output = [];

        foreach ($classes as $class => $file) {
            $output[] = Task::convert_class_to_task($class);
        }

        $output = array_unique($output);
        sort($output);

        return $output;
    }

}

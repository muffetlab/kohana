<?php

namespace Kohana;

use Kohana\View\Exception as ViewException;
use Traversable;

/**
 * Acts as an object wrapper for HTML pages with embedded PHP, called "views".
 * Variables can be assigned with the view object and referenced locally within
 * the view.
 *
 * @package    Kohana
 * @category   Base
 * @author     Kohana Team
 * @copyright  (c) 2008-2012 Kohana Team
 * @license    https://kohana.top/license
 */
class View
{
    // Array of global variables
    protected static $_global_data = [];

    /**
     * Returns a new \Kohana\View object. If you do not define the "file" parameter,
     * you must call [Kohana/View::set_filename].
     *
     *     $view = \Kohana\View::factory($file);
     *
     * @param string|null $file view filename
     * @param array|null $data array of values
     * @return  View
     * @throws ViewException
     */
    public static function factory(string $file = null, array $data = null): View
    {
        return new View($file, $data);
    }

    /**
     * Captures the output that is generated when a view is included.
     * The view data will be extracted to make local variables. This method
     * is static to prevent object scope resolution.
     *
     *     $output = \Kohana\View::capture($file, $data);
     *
     * @param string $kohana_view_filename Filename
     * @param   array   $kohana_view_data       variables
     * @return  string
     * @throws  Exception
     */
    protected static function capture(string $kohana_view_filename, array $kohana_view_data): string
    {
        // Import the view variables to local namespace
        extract($kohana_view_data, EXTR_SKIP);

        if (View::$_global_data) {
            // Import the global view variables to local namespace
            extract(View::$_global_data, EXTR_SKIP | EXTR_REFS);
        }

        // Capture the view output
        ob_start();

        try {
            // Load the view within the current scope
            include $kohana_view_filename;
        } catch (\Exception $e) {
            // Delete the output buffer
            ob_end_clean();

            // Re-throw the exception
            throw $e;
        }

        // Get the captured output and close the buffer
        return ob_get_clean();
    }

    /**
     * Sets a global variable, similar to [Kohana/View::set], except that the
     * variable will be accessible to all views.
     *
     *     \Kohana\View::set_global($name, $value);
     *
     * You can also use an array or Traversable object to set several values at once:
     *
     *     // Create the values $food and $beverage in the view
     *     \Kohana\View::set_global(['food' => 'bread', 'beverage' => 'water']);
     *
     * [!!] Note: When setting with using Traversable object we're not attaching the whole object to the view,
     * i.e. the object's standard properties will not be available in the view context.
     *
     * @param   string|array|Traversable  $key    variable name or an array of variables
     * @param   mixed                     $value  value
     * @return  void
     */
    public static function set_global($key, $value = null)
    {
        if (is_array($key) || $key instanceof \Traversable) {
            foreach ($key as $name => $value) {
                View::$_global_data[$name] = $value;
            }
        } else {
            View::$_global_data[$key] = $value;
        }
    }

    /**
     * Assigns a global variable by reference, similar to [Kohana/View::bind], except
     * that the variable will be accessible to all views.
     *
     *     \Kohana\View::bind_global($key, $value);
     *
     * @param string $key Variable name
     * @param   mixed   $value  referenced variable
     * @return  void
     */
    public static function bind_global(string $key, &$value)
    {
        View::$_global_data[$key] = &$value;
    }

    // View filename
    protected $_file;
    // Array of local variables
    protected $_data = [];

    /**
     * Sets the initial view filename and local data. Views should almost
     * always only be created using [Kohana/View::factory].
     *
     *     $view = new \Kohana\View($file);
     *
     * @param string|null $file view filename
     * @param array|null $data array of values
     * @throws ViewException
     * @uses    View::set_filename
     */
    public function __construct(string $file = null, array $data = null)
    {
        if ($file !== null) {
            $this->set_filename($file);
        }

        if ($data !== null) {
            // Add the values to the current data
            $this->_data = $data + $this->_data;
        }
    }

    /**
     * Magic method, searches for the given variable and returns its value.
     * Local variables will be returned before global variables.
     *
     *     $value = $view->foo;
     *
     * [!!] If the variable has not yet been set, an exception will be thrown.
     *
     * @param string $key Variable name
     * @return  mixed
     * @throws  Exception
     */
    public function & __get(string $key)
    {
        if (array_key_exists($key, $this->_data)) {
            return $this->_data[$key];
        } elseif (array_key_exists($key, View::$_global_data)) {
            return View::$_global_data[$key];
        } else {
            throw new Exception('View variable is not set: :var', [':var' => $key]);
        }
    }

    /**
     * Magic method, calls [Kohana/View::set] with the same parameters.
     *
     *     $view->foo = 'something';
     *
     * @param string $key Variable name
     * @param   mixed   $value  value
     * @return  void
     */
    public function __set(string $key, $value)
    {
        $this->set($key, $value);
    }

    /**
     * Magic method, determines if a variable is set.
     *
     *     isset($view->foo);
     *
     * [!!] `NULL` variables are not considered to be set by [isset](https://www.php.net/isset).
     *
     * @param string $key Variable name
     * @return  bool
     */
    public function __isset(string $key)
    {
        return isset($this->_data[$key]) || isset(View::$_global_data[$key]);
    }

    /**
     * Magic method, unsets a given variable.
     *
     *     unset($view->foo);
     *
     * @param string $key Variable name
     * @return  void
     */
    public function __unset(string $key)
    {
        unset($this->_data[$key], View::$_global_data[$key]);
    }

    /**
     * Magic method, returns the output of [Kohana/View::render].
     *
     * @return  string
     * @uses    View::render
     */
    public function __toString()
    {
        try {
            return $this->render();
        } catch (\Exception $e) {
            /**
             * Display the exception message.
             *
             * We use this method here because it's impossible to throw an
             * exception from __toString().
             */
            $error_response = Exception::_handler($e);

            return $error_response->body();
        }
    }

    /**
     * Sets the view filename.
     *
     *     $view->set_filename($file);
     *
     * @param string $file View filename
     * @return  View
     * @throws  ViewException
     */
    public function set_filename(string $file): View
    {
        if (!$path = Kohana::find_file('views', $file)) {
            throw new View\Exception('The requested view :file could not be found', [':file' => $file]);
        }

        // Store the file path locally
        $this->_file = $path;

        return $this;
    }

    /**
     * Assigns a variable by name. Assigned values will be available as a
     * variable within the view file:
     *
     *     // This value can be accessed as $foo within the view
     *     $view->set('foo', 'my value');
     *
     * You can also use an array or Traversable object to set several values at once:
     *
     *     // Create the values $food and $beverage in the view
     *     $view->set(['food' => 'bread', 'beverage' => 'water']);
     *
     * [!!] Note: When setting with using Traversable object we're not attaching the whole object to the view,
     * i.e. the object's standard properties will not be available in the view context.
     *
     * @param   string|array|Traversable  $key    variable name or an array of variables
     * @param   mixed                     $value  value
     * @return  $this
     */
    public function set($key, $value = null): View
    {
        if (is_array($key) || $key instanceof \Traversable) {
            foreach ($key as $name => $value) {
                $this->_data[$name] = $value;
            }
        } else {
            $this->_data[$key] = $value;
        }

        return $this;
    }

    /**
     * Assigns a value by reference. The benefit of binding is that values can
     * be altered without re-setting them. It is also possible to bind variables
     * before they have values. Assigned values will be available as a
     * variable within the view file:
     *
     *     // This reference can be accessed as $ref within the view
     *     $view->bind('ref', $bar);
     *
     * @param string $key Variable name
     * @param   mixed   $value  referenced variable
     * @return  $this
     */
    public function bind(string $key, &$value): View
    {
        $this->_data[$key] = &$value;

        return $this;
    }

    /**
     * Renders the view object to a string. Global and local data are merged
     * and extracted to create local variables within the view file.
     *
     *     $output = $view->render();
     *
     * [!!] Global variables with the same key name as local variables will be
     * overwritten by the local variable.
     *
     * @param string|null $file View filename
     * @return  string
     * @throws  ViewException
     * @uses    View::capture
     */
    public function render(string $file = null): string
    {
        if ($file !== null) {
            $this->set_filename($file);
        }

        if (empty($this->_file)) {
            throw new View\Exception('You must set the file to use within your view before rendering');
        }

        // Combine local and global data and capture the output
        return View::capture($this->_file, $this->_data);
    }

}

<?php

namespace Kohana\Model;

use Kohana\Exception;
use Kohana\Model;

/**
 * Database Model base class.
 *
 * @package    Kohana/Database
 * @category   Models
 * @author     Kohana Team
 * @copyright  (c) 2008-2012 Kohana Team
 * @license    https://kohana.top/license
 */
abstract class Database extends \Kohana\Model
{
    /**
     * Create a new model instance. A [Kohana/Database] instance or configuration
     * group name can be passed to the model. If no database is defined, the
     * "default" database group will be used.
     *
     *     $model = \Kohana\Model::factory($name);
     *
     * @param string $name Model name
     * @param   mixed    $db    Database instance object or string
     * @return  Model
     */
    public static function factory(string $name, $db = null): \Kohana\Model
    {
        // Add the model prefix
        $class = 'Model_' . $name;

        return new $class($db);
    }

    // Database instance
    protected $_db;

    /**
     * Loads the database.
     *
     *     $model = new Foo_Model($db);
     *
     * @param mixed $db Database instance object or string
     * @return  void
     * @throws Exception
     */
    public function __construct($db = null)
    {
        if ($db) {
            // Set the instance or name
            $this->_db = $db;
        } elseif (!$this->_db) {
            // Use the default name
            $this->_db = \Kohana\Database::$default;
        }

        if (is_string($this->_db)) {
            // Load the database
            $this->_db = \Kohana\Database::instance($this->_db);
        }
    }

}

<?php

namespace Kohana;

use Kohana\Database\Exception;
use Kohana\Database\Result;

/**
 * Database connection wrapper/helper.
 *
 * You may get a database instance using `\Kohana\Database::instance('name')` where
 * name is the [config](database/config) group.
 *
 * This class provides connection instance management via Database Drivers, as
 * well as quoting, escaping and other related functions. Queries are done using
 * [Kohana/Database/Query] and [Kohana/Database/Query/Builder] objects, which can be easily
 * created using the [Kohana/DB] helper class.
 *
 * @package    Kohana/Database
 * @category   Base
 * @author     Kohana Team
 * @copyright  (c) 2008-2012 Kohana Team
 * @license    https://kohana.top/license
 */
abstract class Database
{
    // Query types
    const SELECT = 1;
    const INSERT = 2;
    const UPDATE = 3;
    const DELETE = 4;

    /**
     * @var array Driver name (lowercase) => driver class FQCN
     */
    protected static $drivers = [
        'mysqli' => Database\MySQLi::class,
        'pdo' => Database\PDO::class,
    ];

    /**
     * @var  string  default instance name
     */
    public static $default = 'default';

    /**
     * @var  array  Database instances
     */
    public static $instances = [];

    /**
     * Get a singleton Database instance. If configuration is not specified,
     * it will be loaded from the database configuration file using the same
     * group as the name.
     *
     *     // Load the default database
     *     $db = \Kohana\Database::instance();
     *
     *     // Create a custom configured instance
     *     $db = \Kohana\Database::instance('custom', $config);
     *
     * @param string|null $name instance name
     * @param array|null $config configuration parameters
     * @return Database
     * @throws \Kohana\Exception
     */
    public static function instance(string $name = null, array $config = null): Database
    {
        if ($name === null) {
            // Use the default instance name
            $name = Database::$default;
        }

        if (!isset(Database::$instances[$name])) {
            if ($config === null) {
                // Load the configuration for this database
                $config = Kohana::$config->load('database')->$name;
            }

            if (!isset($config['type'])) {
                throw new \Kohana\Exception('Database type not defined in :name configuration', [':name' => $name]);
            }

            // Set the driver class name (explicit map, no ucfirst fallback)
            $type = strtolower($config['type']);
            if (!isset(Database::$drivers[$type])) {
                throw new \Kohana\Exception('Unknown database driver ":driver" for :class; registered drivers: :drivers', [
                    ':driver' => $config['type'],
                    ':class' => Database::class,
                    ':drivers' => implode(', ', array_keys(Database::$drivers))
                ]);
            }
            $driver = Database::$drivers[$type];

            // Create the database connection instance
            $driver = new $driver($name, $config);

            // Store the database instance
            Database::$instances[$name] = $driver;
        }

        return Database::$instances[$name];
    }

    /**
     * @var  string  the last query executed
     */
    public $last_query;
    // Character that is used to quote identifiers
    protected $_identifier = '"';
    // Instance name
    protected $_instance;
    // Raw server connection
    protected $_connection;
    // Configuration array
    protected $_config;

    /**
     * Stores the database configuration locally and name the instance.
     *
     * [!!] This method cannot be accessed directly, you must use [Kohana/Database::instance].
     *
     * @return  void
     */
    public function __construct($name, array $config)
    {
        // Set the instance name
        $this->_instance = $name;

        // Store the config locally
        $this->_config = $config;

        if (empty($this->_config['table_prefix'])) {
            $this->_config['table_prefix'] = '';
        }
    }

    /**
     * Disconnect from the database when the object is destroyed.
     *
     *     // Destroy the database instance
     *     unset(\Kohana\Database::instances[(string) $db], $db);
     *
     * [!!] Calling `unset($db)` is not enough to destroy the database, as it
     * will still be stored in `\Kohana\Database::$instances`.
     *
     * @return  void
     */
    public function __destruct()
    {
        $this->disconnect();
    }

    /**
     * Returns the database instance name.
     *
     *     echo (string) $db;
     *
     * @return  string
     */
    public function __toString()
    {
        return $this->_instance;
    }

    /**
     * Connect to the database. This is called automatically when the first
     * query is executed.
     *
     *     $db->connect();
     *
     * @throws  Exception
     * @return  void
     */
    abstract public function connect();
    /**
     * Disconnect from the database. This is called automatically by [Kohana/Database::__destruct].
     * Clears the database instance from [Kohana/Database::$instances].
     *
     *     $db->disconnect();
     *
     * @return bool
     */
    public function disconnect(): bool
    {
        unset(Database::$instances[$this->_instance]);

        return true;
    }

    /**
     * Set the connection character set. This is called automatically by [Kohana/Database::connect].
     *
     *     $db->set_charset('utf8');
     *
     * @param   string   $charset  character set name
     * @return  void
     * @throws  Exception
     */
    abstract public function set_charset(string $charset);

    /**
     * Perform an SQL query of the given type.
     *
     *     // Make a SELECT query and use objects for results
     *     $db->query(\Kohana\Database::SELECT, 'SELECT * FROM groups', true);
     *
     *     // Make a SELECT query and use "\Kohana\Model\User" for the results
     *     $db->query(\Kohana\Database::SELECT, 'SELECT * FROM users LIMIT 1', '\Kohana\Model\User');
     *
     * @param int $type \Kohana\Database::SELECT, \Kohana\Database::INSERT, etc.
     * @param string $sql SQL query
     * @param mixed $as_object result object class string, true for stdClass, false for assoc array
     * @param array|null $params object construct parameters for result class
     * @return Result|array|int \Kohana\Database\Result for SELECT queries, list (insert ID, row count) for INSERT queries, or number of affected rows for all other queries
     * @throws Exception
     */
    abstract public function query(int $type, string $sql, $as_object = false, array $params = null);
    /**
     * Start a SQL transaction
     *
     *     // Start the transactions
     *     $db->begin();
     *
     *     try {
     *          \Kohana\DB::insert('users')->values($user1)...
     *          \Kohana\DB::insert('users')->values($user2)...
     *          // Insert successful commit the changes
     *          $db->commit();
     *     }
     *     catch (\Kohana\Database\Exception $e)
     *     {
     *          // Insert failed. Rolling back changes...
     *          $db->rollback();
     *      }
     *
     * @param string|null $mode Transaction mode
     * @return bool
     */
    abstract public function begin(string $mode = null): bool;
    /**
     * Commit the current transaction
     *
     *     // Commit the database changes
     *     $db->commit();
     *
     * @return bool
     */
    abstract public function commit(): bool;
    /**
     * Abort the current transaction
     *
     *     // Undo the changes
     *     $db->rollback();
     *
     * @return bool
     */
    abstract public function rollback(): bool;

    /**
     * Count the number of records in a table.
     *
     *     // Get the total number of records in the "users" table
     *     $count = $db->count_records('users');
     *
     * @param mixed $table table name string or [query, alias]
     * @return int
     * @throws \Kohana\Exception
     */
    public function count_records($table): int
    {
        // Quote the table name
        $table = $this->quote_table($table);

        return $this->query(Database::SELECT, 'SELECT COUNT(*) AS total_row_count FROM ' . $table)
                ->get('total_row_count');
    }

    /**
     * Returns a normalized array describing the SQL data type
     *
     *     $db->datatype('char');
     *
     * @param string $type SQL data type
     * @return  array
     */
    public function datatype(string $type): array
    {
        static $types = [
            // SQL-92
            'bit' => ['type' => 'string', 'exact' => true],
            'bit varying' => ['type' => 'string'],
            'char' => ['type' => 'string', 'exact' => true],
            'char varying' => ['type' => 'string'],
            'character' => ['type' => 'string', 'exact' => true],
            'character varying' => ['type' => 'string'],
            'date' => ['type' => 'string'],
            'dec' => ['type' => 'float', 'exact' => true],
            'decimal' => ['type' => 'float', 'exact' => true],
            'double precision' => ['type' => 'float'],
            'float' => ['type' => 'float'],
            'int' => ['type' => 'int', 'min' => '-2147483648', 'max' => '2147483647'],
            'integer' => ['type' => 'int', 'min' => '-2147483648', 'max' => '2147483647'],
            'interval' => ['type' => 'string'],
            'national char' => ['type' => 'string', 'exact' => true],
            'national char varying' => ['type' => 'string'],
            'national character' => ['type' => 'string', 'exact' => true],
            'national character varying' => ['type' => 'string'],
            'nchar' => ['type' => 'string', 'exact' => true],
            'nchar varying' => ['type' => 'string'],
            'numeric' => ['type' => 'float', 'exact' => true],
            'real' => ['type' => 'float'],
            'smallint' => ['type' => 'int', 'min' => '-32768', 'max' => '32767'],
            'time' => ['type' => 'string'],
            'time with time zone' => ['type' => 'string'],
            'timestamp' => ['type' => 'string'],
            'timestamp with time zone' => ['type' => 'string'],
            'varchar' => ['type' => 'string'],
            // SQL:1999
            'binary large object' => ['type' => 'string', 'binary' => true],
            'blob' => ['type' => 'string', 'binary' => true],
            'boolean' => ['type' => 'bool'],
            'char large object' => ['type' => 'string'],
            'character large object' => ['type' => 'string'],
            'clob' => ['type' => 'string'],
            'national character large object' => ['type' => 'string'],
            'nchar large object' => ['type' => 'string'],
            'nclob' => ['type' => 'string'],
            'time without time zone' => ['type' => 'string'],
            'timestamp without time zone' => ['type' => 'string'],
            // SQL:2003
            'bigint' => ['type' => 'int', 'min' => '-9223372036854775808', 'max' => '9223372036854775807'],
            // SQL:2008
            'binary' => ['type' => 'string', 'binary' => true, 'exact' => true],
            'binary varying' => ['type' => 'string', 'binary' => true],
            'varbinary' => ['type' => 'string', 'binary' => true],
        ];

        if (isset($types[$type]))
            return $types[$type];

        return [];
    }

    /**
     * List all the tables in the database. Optionally, a LIKE string can
     * be used to search for specific tables.
     *
     *     // Get all tables in the current database
     *     $tables = $db->list_tables();
     *
     *     // Get all user-related tables
     *     $tables = $db->list_tables('user%');
     *
     * @param string|null $like Table to search for
     * @return  array
     */
    abstract public function list_tables(string $like = null): array;
    /**
     * Lists all the columns in a table. Optionally, a LIKE string can be
     * used to search for specific fields.
     *
     *     // Get all columns from the "users" table
     *     $columns = $db->list_columns('users');
     *
     *     // Get all name-related columns
     *     $columns = $db->list_columns('users', '%name%');
     *
     *     // Get the columns from a table that doesn't use the table prefix
     *     $columns = $db->list_columns('users', null, false);
     *
     * @param string $table Table to get columns from
     * @param string|null $like Column to search for
     * @param bool $add_prefix Whether to add the table prefix automatically or not
     * @return  array
     */
    abstract public function list_columns(string $table, string $like = null, bool $add_prefix = true): array;
    /**
     * Extracts the text between parentheses, if any.
     *
     *     // Returns: ['CHAR', '6']
     *     list($type, $length) = $db->_parse_type('CHAR(6)');
     *
     * @param string $type
     * @return  array   list containing the type and length, if any
     */
    protected function _parse_type(string $type): array
    {
        if (($open = strpos($type, '(')) === false) {
            // No length specified
            return [$type, null];
        }

        // Closing parenthesis
        $close = strrpos($type, ')', $open);

        // Length without parentheses
        $length = substr($type, $open + 1, $close - 1 - $open);

        // Type without the length
        $type = substr($type, 0, $open) . substr($type, $close + 1);

        return [$type, $length];
    }

    /**
     * Return the table prefix defined in the current configuration.
     *
     *     $prefix = $db->table_prefix();
     *
     * @return  string
     */
    public function table_prefix(): string
    {
        return $this->_config['table_prefix'];
    }

    /**
     * Quote a value for an SQL query.
     *
     *     $db->quote(null);   // 'NULL'
     *     $db->quote(10);     // 10
     *     $db->quote('fred'); // 'fred'
     *
     * Objects passed to this function will be converted to strings.
     * [Kohana/Database/Expression] objects will be compiled.
     * [Kohana/Database/Query] objects will be compiled and converted to a sub-query.
     * All other objects will be converted using the `__toString` method.
     *
     * @param mixed $value any value to quote
     * @return string
     * @throws \Kohana\Exception
     * @uses Database::escape
     */
    public function quote($value)
    {
        if ($value === null) {
            return 'NULL';
        } elseif ($value === true) {
            return "'1'";
        } elseif ($value === false) {
            return "'0'";
        } elseif (is_object($value)) {
            if ($value instanceof Database\Query) {
                // Create a sub-query
                return '(' . $value->compile($this) . ')';
            } elseif ($value instanceof Database\Expression) {
                // Compile the expression
                return $value->compile($this);
            } else {
                // Convert the object to a string
                return $this->quote((string) $value);
            }
        } elseif (is_array($value)) {
            return '(' . implode(', ', array_map([$this, __FUNCTION__], $value)) . ')';
        } elseif (is_int($value)) {
            return (int) $value;
        } elseif (is_float($value)) {
            // Convert to non-locale aware float to prevent possible commas
            return sprintf('%F', $value);
        }

        return $this->escape($value);
    }

    /**
     * Quote a database column name and add the table prefix if needed.
     *
     *     $column = $db->quote_column($column);
     *
     * You can also use SQL methods within identifiers.
     *
     *     $column = $db->quote_column(\Kohana\DB::expr('COUNT(`column`)'));
     *
     * Objects passed to this function will be converted to strings.
     * [Kohana/Database/Expression] objects will be compiled.
     * [Kohana/Database/Query] objects will be compiled and converted to a sub-query.
     * All other objects will be converted using the `__toString` method.
     *
     * @param mixed $column column name or [column, alias]
     * @return string
     * @throws \Kohana\Exception
     * @uses Database::table_prefix
     * @uses Database::quote_identifier
     */
    public function quote_column($column): string
    {
        // Identifiers are escaped by repeating them
        $escaped_identifier = $this->_identifier . $this->_identifier;

        if (is_array($column)) {
            list($column, $alias) = $column;
            $alias = str_replace($this->_identifier, $escaped_identifier, $alias);
        }

        if ($column instanceof Database\Query) {
            // Create a sub-query
            $column = '(' . $column->compile($this) . ')';
        } elseif ($column instanceof Database\Expression) {
            // Compile the expression
            $column = $column->compile($this);
        } else {
            // Convert to a string
            $column = (string) $column;

            $column = str_replace($this->_identifier, $escaped_identifier, $column);

            if ($column === '*') {
                return $column;
            } elseif (strpos($column, '.') !== false) {
                $parts = explode('.', $column);

                if ($prefix = $this->table_prefix()) {
                    // Get the offset of the table name, 2nd-to-last part
                    $offset = count($parts) - 2;

                    // Add the table prefix to the table name
                    $parts[$offset] = $prefix . $parts[$offset];
                }

                foreach ($parts as &$part) {
                    if ($part !== '*') {
                        // Quote each of the parts
                        $part = $this->_identifier . $part . $this->_identifier;
                    }
                }

                $column = implode('.', $parts);
            } else {
                $column = $this->_identifier . $column . $this->_identifier;
            }
        }

        if (isset($alias)) {
            $column .= ' AS ' . $this->_identifier . $alias . $this->_identifier;
        }

        return $column;
    }

    /**
     * Quote a database table name and adds the table prefix if needed.
     *
     *     $table = $db->quote_table($table);
     *
     * Objects passed to this function will be converted to strings.
     * [Kohana/Database/Expression] objects will be compiled.
     * [Kohana/Database/Query] objects will be compiled and converted to a sub-query.
     * All other objects will be converted using the `__toString` method.
     *
     * @param mixed $table table name or [table, alias]
     * @return string
     * @throws \Kohana\Exception
     * @uses Database::table_prefix
     * @uses Database::quote_identifier
     */
    public function quote_table($table): string
    {
        // Identifiers are escaped by repeating them
        $escaped_identifier = $this->_identifier . $this->_identifier;

        if (is_array($table)) {
            list($table, $alias) = $table;
            $alias = str_replace($this->_identifier, $escaped_identifier, $alias);
        }

        if ($table instanceof Database\Query) {
            // Create a sub-query
            $table = '(' . $table->compile($this) . ')';
        } elseif ($table instanceof Database\Expression) {
            // Compile the expression
            $table = $table->compile($this);
        } else {
            // Convert to a string
            $table = (string) $table;

            $table = str_replace($this->_identifier, $escaped_identifier, $table);

            if (strpos($table, '.') !== false) {
                $parts = explode('.', $table);

                if ($prefix = $this->table_prefix()) {
                    // Get the offset of the table name, last part
                    $offset = count($parts) - 1;

                    // Add the table prefix to the table name
                    $parts[$offset] = $prefix . $parts[$offset];
                }

                foreach ($parts as &$part) {
                    // Quote each of the parts
                    $part = $this->_identifier . $part . $this->_identifier;
                }

                $table = implode('.', $parts);
            } else {
                // Add the table prefix
                $table = $this->_identifier . $this->table_prefix() . $table . $this->_identifier;
            }
        }

        if (isset($alias)) {
            // Attach table prefix to alias
            $table .= ' AS ' . $this->_identifier . $this->table_prefix() . $alias . $this->_identifier;
        }

        return $table;
    }

    /**
     * Quote a database identifier
     *
     * Objects passed to this function will be converted to strings.
     * [Kohana/Database/Expression] objects will be compiled.
     * [Kohana/Database/Query] objects will be compiled and converted to a sub-query.
     * All other objects will be converted using the `__toString` method.
     *
     * @param mixed $value any identifier
     * @return string
     * @throws \Kohana\Exception
     */
    public function quote_identifier($value): string
    {
        // Identifiers are escaped by repeating them
        $escaped_identifier = $this->_identifier . $this->_identifier;

        if (is_array($value)) {
            list($value, $alias) = $value;
            $alias = str_replace($this->_identifier, $escaped_identifier, $alias);
        }

        if ($value instanceof Database\Query) {
            // Create a sub-query
            $value = '(' . $value->compile($this) . ')';
        } elseif ($value instanceof Database\Expression) {
            // Compile the expression
            $value = $value->compile($this);
        } else {
            // Convert to a string
            $value = (string) $value;

            $value = str_replace($this->_identifier, $escaped_identifier, $value);

            if (strpos($value, '.') !== false) {
                $parts = explode('.', $value);

                foreach ($parts as &$part) {
                    // Quote each of the parts
                    $part = $this->_identifier . $part . $this->_identifier;
                }

                $value = implode('.', $parts);
            } else {
                $value = $this->_identifier . $value . $this->_identifier;
            }
        }

        if (isset($alias)) {
            $value .= ' AS ' . $this->_identifier . $alias . $this->_identifier;
        }

        return $value;
    }

    /**
     * Sanitize a string by escaping characters that could cause an SQL
     * injection attack.
     *
     *     $value = $db->escape('any string');
     *
     * @param string $value Value to quote
     * @return  string
     */
    abstract public function escape(string $value): string;
}

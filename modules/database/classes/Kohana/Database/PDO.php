<?php

namespace Kohana\Database;

use Kohana\Database;
use Kohana\Exception;
use Kohana\Kohana;
use Kohana\Profiler;
use PDOException;

/**
 * PDO database connection.
 *
 * @package    Kohana/Database
 * @category   Drivers
 * @author     Kohana Team
 * @copyright  (c) 2008-2009 Kohana Team
 * @license    https://kohana.top/license
 */
class PDO extends Database
{
    // PDO uses no quoting for identifiers
    protected $_identifier = '';

    public function __construct($name, array $config)
    {
        parent::__construct($name, $config);

        if (isset($this->_config['identifier'])) {
            // Allow the identifier to be overloaded per-connection
            $this->_identifier = (string) $this->_config['identifier'];
        }
    }

    /**
     * @throws Exception
     */
    public function connect()
    {
        if ($this->_connection)
            return;

        // Extract the connection parameters, adding required variables
        extract($this->_config['connection'] + [
            'dsn' => '',
            'username' => null,
            'password' => null,
            'persistent' => false,
        ]);

        // Clear the connection parameters for security
        unset($this->_config['connection']);

        // Force PDO to use exceptions for all errors
        $options[\PDO::ATTR_ERRMODE] = \PDO::ERRMODE_EXCEPTION;

        if (!empty($persistent)) {
            // Make the connection persistent
            $options[\PDO::ATTR_PERSISTENT] = true;
        }

        try {
            // Create a new PDO connection
            $this->_connection = new \PDO($dsn, $username, $password, $options);
        } catch (PDOException $e) {
            throw new Exception(':error', [':error' => $e->getMessage()], $e->getCode());
        }

        if (!empty($this->_config['charset'])) {
            // Set the character set
            $this->set_charset($this->_config['charset']);
        }
    }

    /**
     * Create or redefine a SQL aggregate function.
     *
     * [!!] Works only with SQLite
     *
     * @link https://www.php.net/manual/en/pdo.sqlitecreateaggregate.php
     *
     * @param string $name Name of the SQL function to be created or redefined
     * @param callable $step Called for each row of a result set
     * @param callable $final Called after all rows of a result set have been processed
     * @param int $arguments Number of arguments that the SQL function takes
     *
     * @return bool
     * @throws Exception
     */
    public function create_aggregate(string $name, callable $step, callable $final, int $arguments = -1): bool
    {
        $this->_connection or $this->connect();

        return $this->_connection->sqliteCreateAggregate(
                $name, $step, $final, $arguments
        );
    }

    /**
     * Create or redefine a SQL function.
     *
     * [!!] Works only with SQLite
     *
     * @link https://www.php.net/manual/en/pdo.sqlitecreatefunction.php
     *
     * @param string $name Name of the SQL function to be created or redefined
     * @param callable $callback Callback which implements the SQL function
     * @param int $arguments Number of arguments that the SQL function takes
     *
     * @return bool
     * @throws Exception
     */
    public function create_function(string $name, callable $callback, int $arguments = -1): bool
    {
        $this->_connection or $this->connect();

        return $this->_connection->sqliteCreateFunction(
                $name, $callback, $arguments
        );
    }

    public function disconnect(): bool
    {
        // Destroy the PDO object
        $this->_connection = null;

        return parent::disconnect();
    }

    /**
     * @throws Exception
     */
    public function set_charset(string $charset)
    {
        // Make sure the database is connected
        $this->_connection or $this->connect();

        // This SQL-92 syntax is not supported by all drivers
        $this->_connection->exec('SET NAMES ' . $this->quote($charset));
    }

    /**
     * Perform an SQL query of the given type.
     *
     * @param int $type \Kohana\Database::SELECT, \Kohana\Database::INSERT, etc.
     * @param string $sql SQL query
     * @param mixed $as_object result object class string, true for stdClass, false for assoc array
     * @param array|null $params object construct parameters for result class
     * @return Result|array|int \Kohana\Database\Result for SELECT queries, list (insert ID, row count) for INSERT queries, or number of affected rows for all other queries
     * @throws Exception
     */
    public function query(int $type, string $sql, $as_object = false, array $params = null)
    {
        // Make sure the database is connected
        $this->_connection or $this->connect();

        if (Kohana::$profiling) {
            // Benchmark this query for the current instance
            $benchmark = Profiler::start("Database ($this->_instance)", $sql);
        }

        try {
            $result = $this->_connection->query($sql);
        } catch (\Exception $e) {
            if (isset($benchmark)) {
                // This benchmark is worthless
                Profiler::delete($benchmark);
            }

            // Convert the exception in a database exception
            throw new Exception(':error [ :query ]', [
            ':error' => $e->getMessage(),
            ':query' => $sql
            ], $e->getCode());
        }

        if (isset($benchmark)) {
            Profiler::stop($benchmark);
        }

        // Set the last query
        $this->last_query = $sql;

        if ($type === Database::SELECT) {
            // Convert the result into an array, as PDOStatement::rowCount is not reliable
            if ($as_object === false) {
                $result->setFetchMode(\PDO::FETCH_ASSOC);
            } elseif (is_string($as_object)) {
                $result->setFetchMode(\PDO::FETCH_CLASS, $as_object, $params);
            } else {
                $result->setFetchMode(\PDO::FETCH_CLASS, 'stdClass');
            }

            $result = $result->fetchAll();

            // Return an iterator of results
            return new Result\Cached($result, $sql, $as_object);
        } elseif ($type === Database::INSERT) {
            // Return a list of insert id and rows created
            return [
                $this->_connection->lastInsertId(),
                $result->rowCount(),
            ];
        } else {
            // Return the number of rows affected
            return $result->rowCount();
        }
    }

    /**
     * @throws Exception
     */
    public function begin(string $mode = null): bool
    {
        // Make sure the database is connected
        $this->_connection or $this->connect();

        return $this->_connection->beginTransaction();
    }

    /**
     * @throws Exception
     */
    public function commit(): bool
    {
        // Make sure the database is connected
        $this->_connection or $this->connect();

        return $this->_connection->commit();
    }

    /**
     * @throws Exception
     */
    public function rollback(): bool
    {
        // Make sure the database is connected
        $this->_connection or $this->connect();

        return $this->_connection->rollBack();
    }

    /**
     * @throws Exception
     */
    public function list_tables(string $like = null): array
    {
        throw new \Kohana\Exception('Database method :method is not supported by :class', [':method' => __FUNCTION__, ':class' => __CLASS__]);
    }

    /**
     * @throws Exception
     */
    public function list_columns(string $table, string $like = null, bool $add_prefix = true): array
    {
        throw new \Kohana\Exception('Database method :method is not supported by :class', [':method' => __FUNCTION__, ':class' => __CLASS__]);
    }

    /**
     * @throws Exception
     */
    public function escape(string $value): string
    {
        // Make sure the database is connected
        $this->_connection or $this->connect();

        return $this->_connection->quote($value);
    }

}

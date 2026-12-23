<?php

namespace Kohana\Session;

use Kohana\Cookie;
use Kohana\DB;
use Kohana\Date;
use Kohana\Exception;
use Kohana\Session;

/**
 * Database-based session class.
 *
 * Sample schema:
 *
 *     CREATE TABLE  `sessions` (
 *         `session_id` VARCHAR( 24 ) NOT NULL,
 *         `last_active` INT UNSIGNED NOT NULL,
 *         `contents` TEXT NOT NULL,
 *         PRIMARY KEY ( `session_id` ),
 *         INDEX ( `last_active` )
 *     ) ENGINE = MYISAM ;
 *
 * @package    Kohana/Database
 * @category   Session
 * @author     Kohana Team
 * @copyright  (c) 2008-2009 Kohana Team
 * @license    https://kohana.top/license
 */
class Database extends Session
{
    // Database instance
    protected $_db;
    // Database table name
    protected $_table = 'sessions';
    // Database column names
    protected $_columns = [
        'session_id' => 'session_id',
        'last_active' => 'last_active',
        'contents' => 'contents'
    ];
    // Garbage collection requests
    protected $_gc = 500;
    // The current session id
    protected $_session_id;
    // The old session id
    protected $_update_id;

    /**
     * @throws Exception
     */
    public function __construct(array $config = null, $id = null)
    {
        if (!isset($config['group'])) {
            // Use the default group
            $config['group'] = \Kohana\Database::$default;
        }

        // Load the database
        $this->_db = \Kohana\Database::instance($config['group']);

        if (isset($config['table'])) {
            // Set the table name
            $this->_table = (string) $config['table'];
        }

        if (isset($config['gc'])) {
            // Set the gc chance
            $this->_gc = (int) $config['gc'];
        }

        if (isset($config['columns'])) {
            // Overload column names
            $this->_columns = $config['columns'];
        }

        parent::__construct($config, $id);

        if (mt_rand(0, $this->_gc) === $this->_gc) {
            // Run garbage collection
            // This will average out to run once every X requests
            $this->_gc();
        }
    }

    public function id(): ?string
    {
        return $this->_session_id;
    }

    /**
     * @throws Exception
     */
    protected function _read(string $id = null)
    {
        if ($id || $id = Cookie::get($this->_name)) {
            $result = DB::select([$this->_columns['contents'], 'contents'])
                ->from($this->_table)
                ->where($this->_columns['session_id'], '=', ':id')
                ->limit(1)
                ->param(':id', $id)
                ->execute($this->_db);

            if ($result->count()) {
                // Set the current session id
                $this->_session_id = $this->_update_id = $id;

                // Return the contents
                return $result->get('contents');
            }
        }

        // Create a new session id
        $this->_regenerate();

        return null;
    }

    /**
     * @throws Exception
     */
    protected function _regenerate(): string
    {
        // Create the query to find an ID
        $query = DB::select($this->_columns['session_id'])
            ->from($this->_table)
            ->where($this->_columns['session_id'], '=', ':id')
            ->limit(1)
            ->bind(':id', $id);

        do {
            // Create a new session id
            $id = str_replace('.', '-', uniqid(null, true));

            // Get the id from the database
            $result = $query->execute($this->_db);
        } while ($result->count());

        return $this->_session_id = $id;
    }

    /**
     * @throws Exception
     */
    protected function _write(): bool
    {
        if ($this->_update_id === null) {
            // Insert a new row
            $query = DB::insert($this->_table, $this->_columns)
                ->values([':new_id', ':active', ':contents']);
        } else {
            // Update the row
            $query = DB::update($this->_table)
                ->value($this->_columns['last_active'], ':active')
                ->value($this->_columns['contents'], ':contents')
                ->where($this->_columns['session_id'], '=', ':old_id');

            if ($this->_update_id !== $this->_session_id) {
                // Also update the session id
                $query->value($this->_columns['session_id'], ':new_id');
            }
        }

        $query
            ->param(':new_id', $this->_session_id)
            ->param(':old_id', $this->_update_id)
            ->param(':active', $this->_data['last_active'])
            ->param(':contents', $this->__toString());

        // Execute the query
        $query->execute($this->_db);

        // The update and the session id are now the same
        $this->_update_id = $this->_session_id;

        // Update the cookie with the new session id
        Cookie::set($this->_name, $this->_session_id, $this->_lifetime);

        return true;
    }

    /**
     * @return bool
     * @throws Exception
     */
    protected function _restart(): bool
    {
        $this->_regenerate();

        return true;
    }

    protected function _destroy(): bool
    {
        if ($this->_update_id === null) {
            // Session has not been created yet
            return true;
        }

        // Delete the current session
        $query = DB::delete($this->_table)
            ->where($this->_columns['session_id'], '=', ':id')
            ->param(':id', $this->_update_id);

        try {
            // Execute the query
            $query->execute($this->_db);

            // Delete the old session id
            $this->_update_id = null;

            // Delete the cookie
            Cookie::delete($this->_name);
        } catch (\Exception $e) {
            // An error occurred, the session has not been deleted
            return false;
        }

        return true;
    }

    /**
     * @throws Exception
     */
    protected function _gc()
    {
        if ($this->_lifetime) {
            // Expire sessions when their lifetime is up
            $expires = $this->_lifetime;
        } else {
            // Expire sessions after one month
            $expires = Date::MONTH;
        }

        // Delete all sessions that have expired
        DB::delete($this->_table)
            ->where($this->_columns['last_active'], '<', ':time')
            ->param(':time', time() - $expires)
            ->execute($this->_db);
    }

}

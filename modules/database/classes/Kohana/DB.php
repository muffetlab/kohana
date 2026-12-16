<?php

namespace Kohana;

use Kohana\Database\Expression;
use Kohana\Database\Query;
use Kohana\Database\Query\Builder\Delete;
use Kohana\Database\Query\Builder\Insert;
use Kohana\Database\Query\Builder\Select;
use Kohana\Database\Query\Builder\Update;

/**
 * Provides a shortcut to get Database related objects for [making queries](../database/query).
 *
 * Shortcut     | Returned Object
 * -------------|---------------
 * [`\Kohana\DB::query()`](#query)   | [Kohana/Database/Query]
 * [`\Kohana\DB::insert()`](#insert) | [Kohana/Database/Query/Builder/Insert]
 * [`\Kohana\DB::select()`](#select),<br />[`\Kohana\DB::select_array()`](#select_array) | [Kohana/Database/Query/Builder/Select]
 * [`\Kohana\DB::update()`](#update) | [Kohana/Database/Query/Builder/Update]
 * [`\Kohana\DB::delete()`](#delete) | [Kohana/Database/Query/Builder/Delete]
 * [`\Kohana\DB::expr()`](#expr)     | [Kohana/Database/Expression]
 *
 * You pass the same parameters to these functions as you pass to the objects they return.
 *
 * @package    Kohana/Database
 * @category   Base
 * @author     Kohana Team
 * @copyright  (c) 2009 Kohana Team
 * @license    https://kohana.top/license
 */
class DB
{
    /**
     * Create a new [Kohana/Database/Query] of the given type.
     *
     *     // Create a new SELECT query
     *     $query = \Kohana\DB::query(\Kohana\Database::SELECT, 'SELECT * FROM users');
     *
     *     // Create a new DELETE query
     *     $query = \Kohana\DB::query(\Kohana\Database::DELETE, 'DELETE FROM users WHERE id = 5');
     *
     * Specifying the type changes the returned result. When using
     * `\Kohana\Database::SELECT`, a [Kohana/Database/Result] will be returned.
     * `\Kohana\Database::INSERT` queries will return the insert id and number of rows.
     * For all other queries, the number of affected rows is returned.
     *
     * @param int $type Type: \Kohana\Database::SELECT, \Kohana\Database::UPDATE, etc.
     * @param string $sql SQL statement
     * @return  Query
     */
    public static function query(int $type, string $sql): Database\Query
    {
        return new Database\Query($type, $sql);
    }

    /**
     * Create a new [Kohana/Database/Query/Builder/Select]. Each argument will be
     * treated as a column. To generate a `foo AS bar` alias, use an array.
     *
     *     // SELECT id, username
     *     $query = \Kohana\DB::select('id', 'username');
     *
     *     // SELECT id AS user_id
     *     $query = \Kohana\DB::select(['id', 'user_id']);
     *
     * @param mixed ...$columns column name or [$column, $alias] or object
     * @return  Select
     */
    public static function select(...$columns): Database\Query\Builder\Select
    {
        return new Database\Query\Builder\Select($columns);
    }

    /**
     * Create a new [Kohana/Database/Query/Builder/Select] from an array of columns.
     *
     *     // SELECT id, username
     *     $query = \Kohana\DB::select_array(['id', 'username']);
     *
     * @param array|null $columns columns to select
     * @return  Select
     */
    public static function select_array(array $columns = null): Database\Query\Builder\Select
    {
        return new Database\Query\Builder\Select($columns);
    }

    /**
     * Create a new [Kohana/Database/Query/Builder/Insert].
     *
     *     // INSERT INTO users (id, username)
     *     $query = \Kohana\DB::insert('users', ['id', 'username']);
     *
     * @param string|null $table table to insert into
     * @param array|null $columns list of column names or [$column, $alias] or object
     * @return  Insert
     * @throws Exception
     */
    public static function insert(string $table = null, array $columns = null): Database\Query\Builder\Insert
    {
        return new Database\Query\Builder\Insert($table, $columns);
    }

    /**
     * Create a new [Kohana/Database/Query/Builder/Update].
     *
     *     // UPDATE users
     *     $query = \Kohana\DB::update('users');
     *
     * @param string|null $table Table to update
     * @return  Update
     */
    public static function update(string $table = null): Database\Query\Builder\Update
    {
        return new Database\Query\Builder\Update($table);
    }

    /**
     * Create a new [Kohana/Database/Query/Builder/Delete].
     *
     *     // DELETE FROM users
     *     $query = \Kohana\DB::delete('users');
     *
     * @param string|null $table Table to delete from
     * @return  Delete
     */
    public static function delete(string $table = null): Database\Query\Builder\Delete
    {
        return new Database\Query\Builder\Delete($table);
    }

    /**
     * Create a new [Kohana/Database/Expression] which is not escaped. An expression
     * is the only way to use SQL functions within query builders.
     *
     *     $expression = \Kohana\DB::expr('COUNT(users.id)');
     *     $query = \Kohana\DB::update('users')->set(['login_count' => \Kohana\DB::expr('login_count + 1')])->where('id', '=', $id);
     *     $users = \Kohana\ORM::factory('User')->where(\Kohana\DB::expr("BINARY `hash`"), '=', $hash)->find();
     *
     * @param string $string expression
     * @param array $parameters parameters
     * @return  Expression
     */
    public static function expr(string $string, array $parameters = []): Database\Expression
    {
        return new Database\Expression($string, $parameters);
    }

}

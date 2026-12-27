<?php

namespace Kohana\Model\Auth\User;

use Kohana\Exception;
use Kohana\ORM;
use Kohana\DB;
use Kohana\Text;
use Kohana\Validation;

/**
 * Default auth user toke
 *
 * @package    Kohana/Auth
 * @author     Kohana Team
 * @copyright  (c) 2007-2012 Kohana Team
 * @license    https://kohana.top/license
 */
class Token extends ORM
{
    // Relationships
    protected $_belongs_to = [
        'user' => ['model' => 'User'],
    ];
    protected $_created_column = [
        'column' => 'created',
        'format' => true,
    ];

    /**
     * Handles garbage collection and deleting of expired objects.
     *
     * @return  void
     * @throws Exception
     */
    public function __construct($id = null)
    {
        parent::__construct($id);

        if (mt_rand(1, 100) === 1) {
            // Do garbage collection
            $this->delete_expired();
        }

        if ($this->expires < time() && $this->_loaded) {
            // This object has expired
            $this->delete();
        }
    }

    /**
     * Deletes all expired tokens.
     *
     * @return  ORM
     * @throws Exception
     */
    public function delete_expired(): ORM
    {
        // Delete all expired tokens
        DB::delete($this->_table_name)
            ->where('expires', '<', time())
            ->execute($this->_db);

        return $this;
    }

    public function create(Validation $validation = null): ORM
    {
        $this->token = $this->create_token();

        return parent::create($validation);
    }

    /**
     * @throws Exception
     */
    protected function create_token(): string
    {
        do {
            $token = sha1(uniqid(Text::random('alphanumeric', 32), true));
        } while (ORM::factory('User_Token', ['token' => $token])->loaded());

        return $token;
    }

}

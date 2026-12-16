# Validation Example

This example will create user accounts and demonstrate how to handle model and controller validation. We will create a form, process it, and display any errors to the user. We will be assuming that the \Kohana\Model\User class contains a method called `hash_password` that is used to turn the plaintext passwords into some kind of hash. The implementation of the hashing methods are beyond the scope of this example and should be provided with the Authentication library you decide to use.

## SQL schema

    CREATE TABLE IF NOT EXISTS `members` (
      `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
      `username` varchar(32) NOT NULL,
      `password` varchar(100) NOT NULL,
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB  DEFAULT CHARSET=utf8 AUTO_INCREMENT=1;

## Model

    <?php

    class Model_Member extends \Kohana\ORM
    {
        public function rules()
        {
            return [
                'username' => [
                    ['not_empty'],
                    ['min_length', [':value', 4]],
                    ['max_length', [':value', 32]],
                    [[$this, 'username_available']],
                ],
                'password' => [
                    ['not_empty'],
                ],
            ];
        }

        public function filters()
        {
            return [
                'password' => [
                    [[$this, 'hash_password']],
                ],
            ];
        }

        public function username_available($username)
        {
            // There are simpler ways to do this, but I will use ORM for the sake of the example
            return \Kohana\ORM::factory('Member', ['username' => $username])->loaded();
        }

        public function hash_password($password)
        {
            // Do something to hash the password
        }
    }

## HTML Form

Please forgive my slightly ugly form. I am trying not to use any modules or unrelated magic. :)

    <form action="<?= \Kohana\URL::site('/members'); ?>" method="post" accept-charset="utf-8">
        <label for="username">Username:</label>
        <input id="username" type="text" name="username" value="<?= \Kohana\Arr::get($values, 'username'); ?>" />
        <label for="username" class="error"><?= \Kohana\Arr::get($errors, 'username'); ?>

        <label for="password">Password:</label>
        <input id="password" type="password" name="password" value="<?= \Kohana\Arr::get($values, 'password'); ?>" />
        <label for="password" class="error"><?= \Kohana\Arr::get($errors, 'password'); ?>

        <label for="password_confirm">Repeat Password:</label>
        <input id="password_confirm" type="password" name="_external[password_confirm]" value="<?= \Kohana\Arr::path($values, '_external.password_confirm'); ?>" />
        <label for="password_confirm" class="error"><?= \Kohana\Arr::path($errors, '_external.password_confirm'); ?>

        <button type="submit">Create</button>
    </form>

## Controller

[!!] Remember that the `password` will be hashed as soon as it is set in the model, for this reason, it is impossible to validate its length or the fact that it matches the `password_confirm` field. The model should not care about validating the `password_confirm` field, so we add that logic to the controller and simply ask the model to bundle the errors into one tidy array. Read the [filters](filters) section to understand how those work.

    public function action_create()
    {
        $view = \Kohana\View::factory('members/create')
            ->set('values', $_POST)
            ->bind('errors', $errors);

        if ($_POST)
        {
            $member = \Kohana\ORM::factory('Member')
                // The \Kohana\ORM::values() method is a shortcut to assign many values at once
                ->values($_POST, ['username', 'password']);

            $external_values = [
                // The unhashed password is needed for comparing to the password_confirm field
                'password' => \Kohana\Arr::get($_POST, 'password'),
            // Add all external values
            ] + \Kohana\Arr::get($_POST, '_external', []);
            $extra = \Kohana\Validation::factory($external_values)
                ->rule('password_confirm', 'matches', [':validation', ':field', 'password']);

            try
            {
                $member->save($extra);
                // Redirect the user to his page
                $this->request->redirect('members/'.$member->id);
            }
            catch (\Kohana\ORM\Validation\Exception $e)
            {
                $errors = $e->errors('models');
            }
        }

        $this->response->body($view);
    }

## Messages

**application/messages/models/member.php**

    return [
        'username' => [
            'not_empty' => 'You must provide a username.',
            'min_length' => 'The username must be at least :param2 characters long.',
            'max_length' => 'The username must be less than :param2 characters long.',
            'username_available' => 'This username is not available.',
        ],
        'password' => [
            'not_empty' => 'You must provide a password.',
        ],
    ];

**application/messages/models/member/_external.php**

    return [
        'password_confirm' => [
            'matches' => 'The password fields did not match.',
        ],
    ];

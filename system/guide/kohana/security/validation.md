# Validation

*This page needs to be reviewed for accuracy by the development team. Better examples would be helpful.*

Validation can be performed on any array using the [Kohana/Validation] class. Labels and rules can be attached to a Validation object by the array key, called a "field name".

labels
:  A label is a human-readable version of the field name.

rules
:  A rule is a callback or closure used to decide whether to add an error to a field

[!!] Note that any valid [PHP callback](https://www.php.net/manual/en/language.types.callable.php) can be used as a rule.

Using `true` as the field name when adding a rule will be applied to all named fields.

Creating a validation object is done using the [Kohana/Validation::factory] method:

    $object = \Kohana\Validation::factory($array);

[!!] The `$object` object will be used for the rest of this tutorial. This tutorial will show you how to validate the registration of a new user.

## Provided Rules

Kohana provides a set of useful rules in the [Kohana/Valid] class:

| Rule name              | Function                                     |
|------------------------|----------------------------------------------|
| [Kohana/Valid::not_empty]     | Value must be a non-empty value              |
| [Kohana/Valid::regex]         | Match the value against a regular expression |
| [Kohana/Valid::min_length]    | Minimum number of characters for value       |
| [Kohana/Valid::max_length]    | Maximum number of characters for value       |
| [Kohana/Valid::exact_length]  | Value must be an exact number of characters  |
| [Kohana/Valid::email]         | An email address is required                 |
| [Kohana/Valid::email_domain]  | Check that the domain of the email exists    |
| [Kohana/Valid::url]           | Value must be a URL                          |
| [Kohana/Valid::ip]            | Value must be an IP address                  |
| [Kohana/Valid::phone]         | Value must be a phone number                 |
| [Kohana/Valid::credit_card]   | Require a credit card number                 |
| [Kohana/Valid::date]          | Value must be a date (and time)              |
| [Kohana/Valid::alpha]         | Only alpha characters allowed                |
| [Kohana/Valid::alpha_dash]    | Only alpha and hyphens allowed               |
| [Kohana/Valid::alpha_numeric] | Only alpha and numbers allowed               |
| [Kohana/Valid::digit]         | Value must be an integer digit               |
| [Kohana/Valid::decimal]       | Value must be a decimal or float value       |
| [Kohana/Valid::numeric]       | Only numeric characters allowed              |
| [Kohana/Valid::range]         | Value must be within a range                 |
| [Kohana/Valid::color]         | Value must be a valid HEX color              |
| [Kohana/Valid::matches]       | Value matches another field value            |

## Adding Rules

All validation rules are defined as a field name, a method, a function (using the [PHP callback](https://www.php.net/manual/en/language.types.callable.php) syntax) or [closure](https://www.php.net/manual/en/functions.anonymous.php), and an array of parameters:

    $object->rule($field, $callback, [$parameter1, $parameter2]);

If no parameters are specified, the field value will be passed to the callback. The following two rules are equivalent:

    $object->rule($field, 'not_empty');
    $object->rule($field, 'not_empty', [':value']);

Rules defined in the [Kohana/Valid] class can be added by using the method name alone. The following three rules are equivalent:

    $object->rule('number', 'phone');
    $object->rule('number', [\Kohana\Valid::class, 'phone']);
    $object->rule('number', '\Kohana\Valid::phone');

### Adding Rules for multiple fields together

To validate multiple fields together, you can do something like this:

    $object->rule('one', 'only_one', [':validation', ['one', 'two']]);
    $object->rule('two', 'only_one', [':validation', ['one', 'two']]);

    public function only_one($validation, $fields)
    {
        // If more than 1 field is set, bail.
        $matched = 0;

        foreach ($fields as $field) {
            if (isset($validation[$field])) {
                $matched++;
            }
        }

        if ($matched > 0) {
            // Add the error to all concerned fields
            foreach ($fields as $field) {
                $validation->error($field, 'only_one');
            }
        }
    }

## Binding Variables

The [Kohana/Validation] class allows you to bind variables to certain strings so that they can be used when defining rules. Variables are bound by calling the [Kohana/Validation::bind] method.

    $object->bind(':model', $user_model);
    // Future code will be able to use :model to reference the object
    $object->rule('username', 'some_rule', [':model']);

By default, the validation object will automatically bind the following values for you to use as rule parameters:

- `:validation` - references the validation object
- `:field` - references the field name the rule is for
- `:value` - references the value of the field the rule is for

## Adding Errors

The [Kohana/Validation] class will add an error for a field if any of the rules associated to it return `false`. This allows many built-in PHP functions to be used as rules, like `in_array`.

    $object->rule('color', 'in_array', [':value', ['red', 'green', 'blue']]);

Rules added to empty fields will run, but returning `false` will not automatically add an error for the field. In order for a rule to affect empty fields, you must add the error manually by calling the [Kohana/Validation::error] method. In order to do this, you must pass the validation object to the rule.

    $object->rule($field, 'the_rule', [':validation', ':field']);

    public function the_rule($validation, $field)
    {
        if (something went wrong) {
            $validation->error($field, 'the_rule');
        }
    }

[!!] `not_empty` and `matches` are the only rules that will run on empty fields and add errors by returning `false`.

## Example

To start our example, we will perform validation on the HTTP POST data of the current request that contains user registration information:

[!!] In Kohana controllers, we access `$this->request->post()` instead of `$_POST` for better request isolation.

    $object = \Kohana\Validation::factory($this->request->post());

Next we need to process the POST'ed information using [Kohana/Validation]. To start, we need to add some rules:

    $object
        ->rule('username', 'not_empty')
        ->rule('username', 'regex', [':value', '/^[a-z_.]++$/iD'])
        ->rule('password', 'not_empty')
        ->rule('password', 'min_length', [':value', '6'])
        ->rule('confirm', 'matches', [':validation', 'confirm', 'password'])
        ->rule('use_ssl', 'not_empty');

Any existing PHP function can also be used a rule. For instance, if we want to check if the user entered a proper value for the SSL question:

    $object->rule('use_ssl', 'in_array', [':value', ['yes', 'no']]);

Note that all array parameters must still be wrapped in an array! Without the wrapping array, `in_array` would be called as `in_array($value, 'yes', 'no')`, which would result in a PHP error.

Any custom rules can be added using a [PHP callback](https://www.php.net/manual/en/language.types.callable.php):

    $object->rule('username', '\App\Model\User::unique_username');

[!!] Class names in callback strings are not rewritten by the autoloader. Use a fully qualified name (or `\App\Model\User::class`), never an old underscore-separated name — see [Dynamic class names](upgrading#dynamic-class-names).

The method `\App\Model\User::unique_username()` would be defined similar to:

    public static function unique_username($username)
    {
        // Check if the username already exists in the database
        return !\Kohana\DB::select([\Kohana\DB::expr('COUNT(username)'), 'total'])
                ->from('users')
                ->where('username', '=', $username)
                ->execute()
                ->get('total');
    }

[!!] Custom rules allow many additional checks to be reused for multiple purposes. These methods will almost always exist in a model, but may be defined in any class.

# A Complete Example

First, we need a [Kohana/View] that contains the HTML form, which will be placed in `application/views/user/register.php`:

    <?php echo \Kohana\Form::open() ?>
    <?php if ($errors): ?>
    <p class="message">Some errors were encountered, please check the details you entered.</p>
    <ul class="errors">
    <?php foreach ($errors as $message): ?>
        <li><?php echo $message ?></li>
    <?php endforeach ?>
    </ul>
    <?php endif ?>

    <dl>
        <dt><?php echo \Kohana\Form::label('username', 'Username') ?></dt>
        <dd><?php echo \Kohana\Form::input('username', $post['username']) ?></dd>

        <dt><?php echo \Kohana\Form::label('password', 'Password') ?></dt>
        <dd><?php echo \Kohana\Form::password('password') ?></dd>
        <dd class="help">Passwords must be at least 6 characters long.</dd>
        <dt><?php echo \Kohana\Form::label('confirm', 'Confirm Password') ?></dt>
        <dd><?php echo \Kohana\Form::password('confirm') ?></dd>

        <dt><?php echo \Kohana\Form::label('use_ssl', 'Use extra security?') ?></dt>
        <dd><?php echo \Kohana\Form::select('use_ssl', ['yes' => 'Always', 'no' => 'Only when necessary'], $post['use_ssl']) ?></dd>
        <dd class="help">For security, SSL is always used when making payments.</dd>
    </dl>

    <?php echo \Kohana\Form::submit(null, 'Sign Up') ?>
    <?php echo \Kohana\Form::close() ?>

[!!] This example uses the [Kohana/Form] helper extensively. Using [Kohana/Form] instead of writing HTML ensures that all the form inputs will properly handle input that includes HTML characters. If you prefer to write the HTML yourself, be sure to use [Kohana/HTML::chars] to escape user input.

Next, we need a controller and action to process the registration, which will be placed in `application/classes/Controller/User.php`:

    // application/classes/Controller/User.php
    namespace App\Controller;

    class User extends \Kohana\Controller
    {

        public function action_register()
        {
            $user = \Kohana\Model::factory('User');

            $validation = \Kohana\Validation::factory($this->request->post())
                ->rule('username', 'not_empty')
                ->rule('username', 'regex', [':value', '/^[a-z_.]++$/iD'])
                ->rule('username', [$user, 'unique_username'])
                ->rule('password', 'not_empty')
                ->rule('password', 'min_length', [':value', 6])
                ->rule('confirm', 'matches', [':validation', ':field', 'password'])
                ->rule('use_ssl', 'not_empty')
                ->rule('use_ssl', 'in_array', [':value', ['yes', 'no']]);

            if ($validation->check()) {
                // Data has been validated, register the user
                $user->register($this->request->post());

                // Always redirect after a successful POST to prevent refresh warnings
                $this->redirect('user/profile', 303);
            }

            // Validation failed, collect the errors
            $errors = $validation->errors('user');

            // Display the registration form
            $this->response->body(\Kohana\View::factory('user/register'))
                ->bind('post', $this->request->post())
                ->bind('errors', $errors);
        }

    }

We will also need a user model, which will be placed in `application/classes/Model/User.php`:

    // application/classes/Model/User.php
    namespace App\Model;

    class User extends \Kohana\Model
    {

        public function register($array)
        {
            // Create a new user record in the database
            $id = \Kohana\DB::insert(array_keys($array))
                ->values($array)
                ->execute();

            // Save the new user id to a cookie
            \Kohana\Cookie::set('user', $id);

            return $id;
        }

    }

That is it, we have a complete user registration example that properly checks user input!

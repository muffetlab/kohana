# Validation

ORM models are tightly integrated with the [Kohana/Validation] library and the module comes with a very flexible [Kohana/ORM/Validation/Exception] that helps you quickly handle validation errors from basic CRUD operations.

## Defining Rules

Validation rules are defined in the `\Kohana\ORM::rules()` method. This method returns the array of rules to be added to the [Kohana/Validation] object like so:

    public function rules()
    {
        return [
            'username' => [
                // Uses \Kohana\Valid::not_empty($value);
                ['not_empty'],
                // Calls Some_Class::some_method('param1', 'param2');
                ['Some_Class::some_method', ['param1', 'param2']],
                // Calls A_Class::a_method($value);
                [['A_Class', 'a_method']],
                // Calls the lambda function and passes the field value and the validation object
                [
                    function ($value, Validation $object) {
                        $object->error('some_field', 'some_error');
                    },
                    [':value', ':validation']
                ],
            ],
        ];
    }

### Bound Values

ORM will automatically bind the following values with `\Kohana\Validation::bind()`:

- **:field** - The name of the field the rule is being applied to.
- **:value** - The value of the field the rule is being applied to.
- **:model** - The instance of the model that is being validated.

## Automatic Validation

All models automatically validate their own data when `\Kohana\ORM::save()`, `\Kohana\ORM::update()`, or `\Kohana\ORM::create()` is called. Because of this, you should always expect these methods to throw an [Kohana/ORM/Validation/Exception] when the model's data is invalid.

    public function action_create()
    {
        try {
            $user = \Kohana\ORM::factory('User');
            $user->username = 'invalid username';
            $user->save();
        } catch (\Kohana\ORM\Validation\Exception $e) {
            $errors = $e->errors();
        }
    }

## Handling Validation Exceptions

The [Kohana/ORM/Validation/Exception] will give you access to the validation errors that were encountered while trying to save a model's information. The `\Kohana\ORM\Validation\Exception::errors()` method works very similarly to `\Kohana\Validation::errors()`. Not passing a first parameter will return the name of the rules that failed. But unlike `Validate::errors()`, the first parameter of `\Kohana\ORM\Validation\Exception::errors()` is a directory path. The model's \Kohana\ORM::$_object_name will be appended to the directory in order to form the message file for `\Kohana\Validation::errors()` to use. The second parameter is identical to that of `\Kohana\Validation::errors()`.

In the below example, the error messages will be defined in `application/messages/models/user.php`

    public function action_create()
    {
        try {
            $user = \Kohana\ORM::factory('User');
            $user->username = 'invalid username';
            $user->save();
        } catch (\Kohana\ORM\Validation\Exception $e) {
            $errors = $e->errors('models');
        }
    }

## External Validation

Certain forms contain information that should not be validated by the model, but by the controller. Information such as a [CSRF](https://en.wikipedia.org/wiki/Cross-site_request_forgery) token, password verification, or a [CAPTCHA](https://en.wikipedia.org/wiki/CAPTCHA) should never be validated by a model. However, validating information in multiple places and combining the errors to provide the user with a good experience is often quite tedious. For this reason, the [Kohana/ORM/Validation/Exception] is built to handle multiple Validation objects and namespaces the array of errors automatically for you. `\Kohana\ORM::save()`, `\Kohana\ORM::update()`, and `\Kohana\ORM::create()` all take an optional first parameter which is a [Kohana/Validation] object to validate along with the model.

    public function action_create()
    {
        try {
            $user = \Kohana\ORM::factory('User');
            $user->username = $_POST['username'];
            $user->password = $_POST['password'];

            $extra_rules = \Kohana\Validation::factory($_POST)
                ->rule('password_confirm', 'matches', [
                    ':validation',
                    ':field',
                    'password'
                ]);

            // Pass the extra rules to be validated with the model
            $user->save($extra_rules);
        } catch (\Kohana\ORM\Validation\Exception $e) {
            $errors = $e->errors('models');
        }
    }

Because the validation object was passed as a parameter to the model, any errors found in that check will be namespaced into a sub-array called `_external`. The array of errors would look something like this:

    [
        'username' => 'This field cannot be empty.',
        '_external' => [
            'password_confirm' => 'The values you entered in the password fields did not match.',
        ],
    ];

This ensures that errors from multiple validation objects and models will never overwrite each other.

[!!] The power of the [Kohana/ORM/Validation/Exception] can be leveraged in many different ways to merge errors from related models. Take a look at the list of [Examples](examples) for some great use cases.
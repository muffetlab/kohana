# Overriding Framework Classes

You should **never** modify the files distributed with Kohana. Kohana 4.0 loads every class through
[Composer's PSR-4 loader](autoloading), and the framework registers the `Kohana\` prefix against an ordered list of
directories:

1. Each enabled module's `classes/Kohana/`
2. `system/classes/Kohana/`

To take over a framework class, register `application/classes/Kohana/` for the same prefix in your project's root
`composer.json`:

~~~
"autoload": {
    "psr-4": {
        "Kohana\\": ["application/classes/Kohana/"]
    }
}
~~~

Composer places the root package's directories before the framework package's directories and uses the **first** file
it finds for a given FQCN, so the priority chain is **application > module > system**. Declare the same fully qualified
name in an earlier directory to replace a class. There is no empty "base" class, underscore-to-path conversion or
transparent-extension registry in 4.0. See [Loading Classes](autoloading) and [Class Files](files/classes).

## Replacing a class

If you want to change how [Kohana/Cookie] behaves, create `application/classes/Kohana/Cookie.php`:

    <?php

    namespace Kohana;

    class Cookie
    {
        public static $salt = 'a long random string';
        public static $httponly = true;

        // ... the rest of the implementation ...
    }

`\Kohana\Cookie::get()` now resolves to your file instead of `system/classes/Kohana/Cookie.php`. A replacement must
be a complete class: the system file is never loaded, so there is no implicit parent to inherit from. Copy the
framework implementation and edit it, or put your additions in a separate class of your own.

You do not need an override just to change a setting — cookie settings are static properties and can also be set
once in `application/bootstrap.php` (see [Cookies](cookies)).

## How it works

When PHP requests `\Kohana\Cookie`, Composer strips the `Kohana\` prefix and looks for `Cookie.php` in each
directory registered for that prefix, in order. This applies to classes only. [Kohana/Kohana::find_file] still
searches the [cascading filesystem](files) for **resources** (views, config, messages, i18n), and
`Kohana::modules()` still registers those resource paths; neither takes part in class resolution. Module classes
need a Composer mapping declared by the module or by the root package (see [Modules](modules)).

## Adding functionality without replacing a class

Only one file can win for a given FQCN, so there is no chain of overrides. If you only need extra methods, keep
them in a class of your own and use ordinary PHP inheritance:

    // application/classes/Cookie/Encrypted.php — App\Cookie\Encrypted
    namespace App\Cookie;

    class Encrypted extends \Kohana\Cookie
    {
        public static function encrypt($name, $value, $expiration = null)
        {
            $value = \Kohana\Encrypt::instance()->encode((string) $value);

            parent::set($name, $value, $expiration);
        }
    }

`App\` maps to `application/classes/`, so the path mirrors the namespace exactly. Your code calls
`\App\Cookie\Encrypted::encrypt()` directly; if you later decide to take over the framework name, the override in
`application/classes/Kohana/Cookie.php` can simply extend `\App\Cookie\Encrypted`. That is plain inheritance —
the loader does not need any special configuration for it.

[!!] Run `composer dump-autoload` after changing a mapping, and regenerate an optimized autoloader
(`composer dump-autoload -o`) whenever you add or replace a class file.

# Classes

Kohana classes are plain PHP classes in namespaces, loaded by [Composer](autoloading) according to
[PSR-4](https://www.php-fig.org/psr/psr-4/).

[Models](mvc/models) and [Controllers](mvc/controllers) are classes as well, but are treated slightly differently by Kohana. Read their respective pages to learn more.

## Helper or Library?

Kohana does not differentiate between "helper" classes and "library" classes. They are all placed under the directory registered for their namespace prefix and follow the same conventions. The distinction is that in general, a "helper" class is used statically, (for examples see the [helpers included in Kohana](helpers)), and library classes are typically instantiated and used as objects (like the [Database query builders](../database/query/builder)). The distinction is not black and white, and is irrelevant anyway, since they are treated the same by Kohana.

## Creating a class

Declare a namespace and place the file at the matching path under the prefix directory. For example, to create `App\Foobar`, add `application/classes/Foobar.php` and declare the `App\` mapping in your project's `composer.json`:

    <?php

    // application/classes/Foobar.php
    namespace App;

    class Foobar
    {
        public static function magic()
        {
            // Does something
        }
    }

We can now call `\App\Foobar::magic()` anywhere and Composer will [autoload](autoloading) the file for us. Framework and module classes use `Kohana\` and live in `classes/Kohana/` instead.

We can also put classes in subdirectories, one per namespace segment:

    <?php

    // application/classes/Professor/Baxter.php
    namespace App\Professor;

    class Baxter
    {
        public static function teach()
        {
            // Does something
        }
    }

We could now call `\App\Professor\Baxter::teach()` anywhere we want. Remember that every directory and file name must match the case of the namespace segment or class name exactly.

For examples of how to create and use classes, simply look at the 'classes' folder in `system` or any module.

## Namespacing your classes

Always declare a namespace that matches one of your Composer PSR-4 prefixes. Import classes from other namespaces with `use`, and use a fully qualified name in strings such as validation rules, callbacks and `Class::CONST` constants. See [Conventions and Coding Style](conventions#class-names-and-file-location) and [Loading Classes](autoloading).

To replace a framework class, declare the same `Kohana\` FQCN in `application/classes/Kohana/` and register that directory for the `Kohana\` prefix in your project's root `composer.json`; your root package's directories are searched before module and system directories, so it wins. See [Overriding framework classes](extension).

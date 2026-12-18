# Loading Classes

Kohana 4.0 uses [Composer](https://getcomposer.org/) as its only class loader and follows the
[PSR-4](https://www.php-fig.org/psr/psr-4/) autoloading specification. PHP
[autoloading](https://www.php.net/manual/en/language.oop5.autoload.php) means you never need `include` or `require`
before using a class. For instance, to call [Kohana/Cookie::set] you simply write:

    \Kohana\Cookie::set('mycookie', 'any string value');

Or to load a [Kohana/Encrypt] instance, call [Kohana/Encrypt::instance]:

    $encrypt = \Kohana\Encrypt::instance();

The framework no longer has a class loader of its own. The old `classes/` directory scanning, underscore-to-slash
conversion and lowercase-filename fallback do not exist in 4.0. `Kohana::find_file()` continues to locate
**resources** (views, config, messages, i18n), but it is not involved in loading classes.

## Namespace roots

There are two namespace roots for production code:

| Root | Contents | Declared by |
|---|---|---|
| `Kohana\` | Framework and module classes | The framework's `composer.json` |
| `App\` | Application controllers, models, tasks and your own classes | Your project's `composer.json` |

Your project's `composer.json` needs the application mapping:

~~~
"autoload": {
    "psr-4": {
        "App\\": ["application/classes/"]
    }
}
~~~

Framework and module tests live under `Kohana\Tests\`, which is registered in `autoload-dev` and is never published to
projects that install Kohana as a dependency. See the [Upgrading](upgrading) guide for the full mapping of old class
names to their new FQCNs.

## From class name to file name

Composer strips the registered prefix from the FQCN and appends the remaining segments as a directory path with a
`.php` suffix. Every segment — including its case — must match:

| Class | File |
|---|---|
| `\Kohana\Cookie` | `system/classes/Kohana/Cookie.php` |
| `\Kohana\HTTP\Header` | `system/classes/Kohana/HTTP/Header.php` |
| `\App\Controller\Welcome` | `application/classes/Controller/Welcome.php` |
| `\Kohana\Tests\ArrTest` | `system/tests/kohana/ArrTest.php` |

Classes that do not follow PSR-4 cannot be autoloaded. Add a `psr-4`, `classmap` or `files` entry to your
`composer.json`, then run `composer dump-autoload`. See [Class Files](files/classes) and
[Conventions and Coding Style](conventions) for the naming rules.

## Overriding framework classes

The `Kohana\` prefix maps to an ordered list of directories: `application/classes/Kohana/`, then each module's
`classes/Kohana/`, then `system/classes/Kohana/`. Composer takes the first matching file, so the priority chain is
**application > module > system**. To replace a framework class, declare the same FQCN in
`application/classes/Kohana/` following the same relative path — no shim or intermediate "transparent" class is
required.

    // application/classes/Kohana/Cookie.php
    namespace Kohana;

    class Cookie
    {
        // Your replacement implementation.
    }

The override only applies in a development checkout of the framework: the application override directory is excluded
from distribution packages, where your own project's root-package mapping takes precedence instead.

## Adding third-party libraries

Install libraries with Composer and use the loader it generates; do not register a second autoloader in
`application/bootstrap.php`:

    composer require vendor/package

`application/bootstrap.php` captures the loader instance so framework code can query it:

~~~
$loader = require DOCROOT . '../vendor/autoload.php';
\Kohana\Kohana::$loader = $loader;
~~~

Use `\Kohana\Kohana::$loader` (or `$loader->findFile('Kohana\Arr')`) wherever you need to inspect class resolution.
`Kohana::modules()` still registers module **resource** paths; it does not make module classes loadable — those need a
Composer mapping. See [Modules](modules) and [Cascading Filesystem](files).

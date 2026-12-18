# Conventions and Coding Style

It is encouraged that you follow Kohana's coding style. This makes code more readable and allows for easier code sharing and contributing.

## Class Names and File Location

Class names follow [PSR-4](https://www.php-fig.org/psr/psr-4/) to facilitate [autoloading](autoloading). A class has a
namespace and a StudlyCaps short name; namespace segments become directory names and the short name becomes the file
name. There are no underscores in class names.

The following conventions apply:

1. Framework and module classes use the `Kohana\` root; application classes use the `App\` root.
2. Every namespace segment and the file name must match the case of the class exactly.
3. A class file lives under the directory registered for its prefix in `composer.json` — `classes/Kohana/` for the
   framework and its modules, `application/classes/` for `App\`.
4. Test classes use the `Kohana\Tests\` root (or `App\Tests\` in your project) and are mapped in `autoload-dev`.

### Examples  {#class-name-examples}

Each namespace segment is one directory level:

| Class Name          | File Path                                  |
|---------------------|--------------------------------------------|
| \Kohana\Controller\Template | system/classes/Kohana/Controller/Template.php |
| \Kohana\Model\User   | modules/orm/classes/Kohana/Model/User.php   |
| \Kohana\Database\Query | modules/database/classes/Kohana/Database/Query.php |
| \Kohana\Form         | system/classes/Kohana/Form.php              |
| \App\Controller\Welcome | application/classes/Controller/Welcome.php |
| \App\Model\BlogPost  | application/classes/Model/BlogPost.php      |

See the [Upgrading](upgrading) guide for the complete mapping from pre-4.0 class names.

## Coding Style

In order to produce highly consistent source code, we ask that everyone follow the [PSR-12](https://www.php-fig.org/psr/psr-12) coding standard, including its StudlyCaps class names and camelCase method names.

### Naming Conventions

    // Application controller, App\Controller\Apple
    namespace App\Controller;

    class Apple extends \Kohana\Controller
    {
    }

    // Application model, App\Model\Cheese
    namespace App\Model;

    class Cheese extends \Kohana\Model
    {
    }

    // Regular application class, App\Peanut
    namespace App;

    class Peanut
    {
    }

Use `use` imports for classes in other namespaces, and a leading `\` when a fully qualified name is clearer than an
import. This applies to code as well as to string class names (validation rules, callbacks and `Class::CONST` strings),
which must always be FQCNs — see [Dynamic class names](upgrading#dynamic-class-names).

## PHPDoc

Kohana follows the [PSR-5](https://github.com/php-fig/fig-standards/blob/master/proposed/phpdoc.md) PHPDoc standard.
DocBlock types are written as short names or aliases resolved through the file's `use` imports, never as absolute
FQCNs; API links use the slash form `[Kohana/Cache/File]` or `[Kohana/Cache/File::set]`.

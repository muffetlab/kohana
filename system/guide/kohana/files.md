# Cascading Filesystem

The Kohana filesystem is a hierarchy of similar directory structures that cascade. The hierarchy in Kohana (used when a file is loaded by [Kohana/Kohana::find_file]) is in the following order:

1. **Application Path**
   Defined as `APPPATH` in `index.php`. The default value is `application`.

2. **Module Paths**
   This is set as an associative array using [Kohana/Kohana::modules] in `APPPATH/bootstrap.php`. Each of the values of the array will be searched **in the order that the modules are defined**.

3. **System Path**
   Defined as `SYSPATH` in `index.php`. The default value is `system`. All the main or "core" files and classes are defined here.

Files that are in directories higher up the include path order take precedence over files of the same name lower down the order, which makes it is possible to overload any file by placing a file with the same name in a "higher" directory:

![Cascading Filesystem Infographic](cascading_filesystem.png)

This image is only shows certain files, but we can use it to illustrate some examples of the cascading filesystem:

* If Kohana catches an error, it would display the `kohana/error.php` view, So it would call `\Kohana\Kohana::find_file('views', 'kohana/error')`. This would return `application/views/kohana/error.php` because it takes precedence over `system/views/kohana/error.php`. By doing this we can change the error view without editing the system folder.

* If we used `\Kohana\View::factory('welcome')` it would call `\Kohana\Kohana::find_file('views','welcome')` which would return `application/views/welcome.php` because it takes precedence over `modules/common/views/welcome.php`. By doing this, you can overwrite things in a module without editing the modules files.

* Class lookup does **not** go through the cascade. Composer resolves `\Kohana\Cookie` through the ordered directories registered for the `Kohana\` prefix and takes the first match. The framework registers each module's `classes/Kohana/` and then `system/classes/Kohana/`; register `application/classes/Kohana/` for the same prefix in your project's root `composer.json` and its directory is searched first: `application/classes/Kohana/Cookie.php`, then any module's `classes/Kohana/Cookie.php`, then `system/classes/Kohana/Cookie.php`. Placing a class with the same FQCN in `application/classes/Kohana/` therefore overrides the framework implementation — the 4.0 replacement for the old transparent-extension shim. See [Loading Classes](autoloading) and [Overriding Framework Classes](extension).

* If you used `\Kohana\View::factory('user')` it would call `\Kohana\Kohana::find_file('views','user')` which would return `modules/common/views/user.php`.

* If we wanted to change something in `config/database.php` we could copy the file to `application/config/database.php` and make the changes there. Keep in mind that [config files are merged](files/config#merge) rather than overwritten by the cascade.

## Types of Files

The top level directories of the application, module, and system paths have the following default directories:

classes/
:  PSR-4 class files, mapped to a namespace prefix in `composer.json`: `Kohana\` to `classes/Kohana/` and `App\` to `application/classes/`. This includes [controllers](mvc/controllers), [models](mvc/models), and all other classes. All classes must follow the [class naming conventions](conventions#class-names-and-file-location) including matching the case of every namespace segment, i.e. \Kohana\Cookie should be stored in classes/Kohana/Cookie.php and not classes/kohana/cookie.php. The cascading filesystem does not apply to class lookup — see [Loading Classes](autoloading).

config/
:  Configuration files return an associative array of options that can be loaded using [Kohana/Kohana::$config]. Config files are merged rather than overwritten by the cascade. See [config files](files/config) for more information.

i18n/
:  Translation files return an associative array of strings. Translation is done using the `__()` method. To translate "Hello, world!" into Spanish, you would call `__('Hello, world!')` with [Kohana/I18n::$lang] set to "es-es". I18n files are merged rather than overwritten by the cascade. See [I18n files](files/i18n) for more information.

messages/
:  Message files return an associative array of strings that can be loaded using [Kohana/Kohana::message]. Messages and i18n files differ in that messages are not translated, but always written in the default language and referred to by a single key. Message files are merged rather than overwritten by the cascade. See [message files](files/messages) for more information.

views/
:  Views are plain PHP files which are used to generate HTML or other output. The view file is loaded into a [Kohana/View] object and assigned variables, which it then converts into an HTML fragment. Multiple views can be used within each other. See [views](mvc/views) for more information.

*other*
:  You can include any other folders in your cascading filesystem. Examples include, but are not limited to, `guide`, `vendor`, `media`, whatever you want. For example, to find `media/logo.png` in the cascading filesystem you would call `\Kohana\Kohana::find_file('media','logo','png')`.

## Finding Files

The path to any file within the filesystem can be found by calling [Kohana/Kohana::find_file]:

    // Find the full path to "views/kohana/error.php"
    $path = \Kohana\Kohana::find_file('views', 'kohana/error');

    // Find the full path to "views/user/login.php"
    $path = \Kohana\Kohana::find_file('views', 'user/login');

If the file doesn't have a `.php` extension, pass the extension as the third param.

    // Find the full path to "guide/menu.md"
    $path = \Kohana\Kohana::find_file('guide', 'menu', 'md');

    // If $name is "2000-01-01-first-post" this would look for "posts/2000-01-01-first-post.textile"
    $path = \Kohana\Kohana::find_file('posts', $name, '.textile');


## Vendor Extensions

We call extensions or external libraries that are not specific to Kohana "vendor" extensions. Install them with `composer require` and let [Composer](autoloading) autoload them; framework classes, application classes and third-party packages all share the one generated loader. Some examples of such libraries are [Markdown](https://daringfireball.net/projects/markdown/), [DOMPDF](http://code.google.com/p/dompdf), [Mustache](https://github.com/bobthecow/mustache.php) and [Symfony Mailer](https://symfony.com/doc/current/mailer.html).

For example, to use [DOMPDF](http://code.google.com/p/dompdf), add it to your project with `composer require` and run `composer dump-autoload` if you changed any mapping by hand. `application/bootstrap.php` already registers the generated loader, so no extra `require` or manual autoloader registration is needed.

Now you can use the library directly:

    $pdf = new DOMPDF;

[!!] If you want to convert views into PDFs using DOMPDF, try the [PDFView](http://github.com/shadowhand/pdfview) module.
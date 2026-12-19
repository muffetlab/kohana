# Helpers

Kohana comes with many static "helper" functions to make certain tasks easier.

You can make your own helpers by declaring a class in your `App\` namespace, and you can replace any framework helper by declaring the same `Kohana\` FQCN in `application/classes/Kohana/` (register that directory for the `Kohana\` prefix in your project's root `composer.json`; see [Overriding Framework Classes](extension)).

 - **[Kohana/Arr]** - Array functions. Get an array key or default to a set value, get an array key by path, etc.

 - **[CLI]** - Parse command line options.

 - **[Kohana/Cookie]** - Covered in more detail on the [Cookies](cookies) page.

 - **[Kohana/Date]** - Useful date functions and constants. Time between two dates, convert between am/pm and military, date offset, etc.

 - **[Kohana/Encrypt]** - Covered in more detail on the [Kohana/Security](security) page.

 - **[Kohana/Feed]** - Parse and create RSS feeds.

 - **[Kohana/File]** - Get file type by mime, split and merge a file into small pieces.

 - **[Kohana/Form]** - Create HTML form elements.

 - **[Kohana/Fragment]** - Simple file based caching. Covered in more detail on the [Fragments](fragments) page.

 - **[Kohana/HTML]** - Useful HTML functions. Encode, obfuscate, create script, anchor, and image tags, etc.

 - **[Kohana/I18n]** - Internationalization helper for creating multilingual sites.

 - **[Kohana/Inflector]** - Change a word into plural or singular form, camelize or humanize a phrase, etc.

 - **[Kohana/Kohana]** - The Kohana class is also a helper. Debug variables (like print_r but better), file loading, etc.

 - **[Kohana/Num]** - Provides locale aware formatting and english ordinals (th, st, nd, etc.).

 - **[Kohana/Profiler]** - Covered in more detail on the [Profiling](profiling) page.

 - **[Remote]** - Remote server access helper using [CURL](https://www.php.net/curl).

 - **[Kohana/Request]** - Get the current request URL, create expire tags, send a file, get the user agent, etc.

 - **[Kohana/Route]** - Create routes, create an internal link using a route.

 - **[Kohana/Security]** - Covered in more detail on the [Kohana/Security](security) page.

 - **[Kohana/Session]** - Covered in more detail on the [Sessions](sessions) page.

 - **[Kohana/Text]** - Autolink, prevent window words, convert a number to text, etc.

 - **[Kohana/URL]** - Create a relative or absolute URL, make a URL-safe title, etc.

 - **[Kohana/UTF8]** - Provides multibyte aware string functions like strlen, strpos, substr, etc.

 - **[Kohana/Upload]** - Helper for uploading files from a form.

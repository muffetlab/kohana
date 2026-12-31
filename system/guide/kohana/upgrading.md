# Upgrading from 3.5 to 4.0

Kohana 4.0 removes the old class names and the framework autoloader. This is a breaking release with **no compatibility
layer**: old class names (`Arr`, `Cache_File`, `Kohana_Cache_File`, `HTTP_Exception_404`, ...) no longer exist. Read this
page together with [Loading Classes](autoloading), [Conventions and Coding Style](conventions) and
[Cascading Filesystem](files).

## Requirements

PHP 7.3 or 7.4. The test suite uses PHPUnit 9.6, which requires PHP 7.3 or newer. Run `composer install` (and
`composer dump-autoload` after changing any autoload mapping) as part of the upgrade.

## Composer is the only class loader

The framework's own class-loading methods (including the lowercase-filename variant) are gone, as is the
`spl_autoload_register()` call in `application/bootstrap.php`. Classes are loaded exclusively by Composer's PSR-4 loader:

~~~
// application/bootstrap.php
$loader = require DOCROOT . '../vendor/autoload.php';
\Kohana\Kohana::$loader = $loader;
~~~

`Kohana::find_file()` still resolves **resources** (views, config, messages, i18n), but it no longer participates in
class loading. Calls that ask `find_file()` or `list_files()` for the `classes` directory must be removed from
application code; use `$loader->findFile('Kohana\Arr')` or `class_exists()` instead. Use the `Kohana::$loader` holder rather than reaching for
a global `$loader` variable from inside methods.

The framework declares `Kohana\` against each module's `classes/Kohana/` and then `system/classes/Kohana/`. Composer
takes the first directory containing the file. To replace a framework class, register `application/classes/Kohana/` for
the same prefix in your project's root `composer.json`; root-package directories are searched before framework
directories, giving the override chain **application > module > system**. No "transparent extension" shim is needed.

## Namespace roots

| Root | Contents | Who declares the mapping |
|---|---|---|
| `Kohana\` | Framework and module classes | The framework (in `composer.json`) |
| `App\` | Application classes: `App\Controller\*`, `App\Model\*`, `App\Task\*` | Your project, `"App\\": ["application/classes/"]` |
| `Kohana\Tests\` | Framework and module test classes | Framework `autoload-dev`; not published to dependents |

Application classes must use the `App\` root and PSR-4 paths: `App\Controller\Welcome` lives in
`application/classes/Controller/Welcome.php`. Controllers, models and Minion tasks are resolved through a shared
App-first fallback: `App\Controller` then `Kohana\Controller`, `App\Model` then `Kohana\Model`, `App\Task` then
`Kohana\Task`. `Request::$baseClass` and `Minion\Task::$task_namespace` hold the application roots; the framework
root is always tried second. A class that exists but throws in its constructor does **not** trigger fallback — the
exception is propagated.

## Class names

Underscores in class names are gone. A class name is a namespace path, and the file path mirrors each segment exactly,
including case. The complete old-name to new-name mapping is listed below. Facade rows (old short names such as `Arr`)
point at the FQCN of the corresponding class, so an old short name and its `Kohana_*` counterpart often share the
same new FQCN.

### Dynamic class names

Strings are not rewritten by an autoloader. Everywhere a class name appears as a string, write the FQCN:

- Validation rule strings and callbacks: `'Kohana\Upload::valid'`, `'Kohana\Valid::not_empty'`,
  `['Kohana\Security::check']`.
- Class constants: `constant('Kohana\Kohana::' . strtoupper($_SERVER['KOHANA_ENV']))`.
- Callbacks and cache-key generators: `'Kohana\Request\Client::on_header_location'`,
  `'Kohana\HTTP\Cache::basic_cache_key_generator'`, `'Kohana\Text::_auto_link_emails_callback'`.
- `class_exists()`, `method_exists()`, `Reflection*` and `new $class` arguments: `\Kohana\Valid::class` style FQCNs.

Driver selection no longer concatenates prefixes such as `'Cache_' . ucfirst($type)` or `'Session_' . $type`. Each
base class holds an explicit `$drivers` map from the lowercase driver name to a class FQCN; an unknown driver now
throws a `Kohana\Exception` rather than silently guessing a class name. Register custom drivers in that map.

### Third-party modules

Every module class must be reachable through a Composer PSR-4 mapping. Either publish the module as a Composer
package with its own `composer.json`, or declare the mapping in your project's root `composer.json`:

~~~
"autoload": {
    "psr-4": {
        "Kohana\\": ["modules/example/classes/Kohana/"]
    }
}
~~~

Run `composer dump-autoload` after changing it. `Kohana::modules()` still registers module **resource** paths
(views/config/messages/i18n) and keeps working unchanged, but it does not make classes loadable. Minion tasks must
live in `App\Task\` or `Kohana\Task\` (module tasks go in `modules/example/classes/Kohana/Task/`); tasks in other
namespaces are not discovered by `--task`.

### Tests

PHPUnit 9.6 replaces 7.5: `setUp()`, `tearDown()`, `setUpBeforeClass()` and `tearDownAfterClass()` must be declared
`: void`. Test classes use the `Kohana\Tests\` namespace (or `App\Tests\` in your project) and are loaded from
`autoload-dev`; the Unittest module no longer registers its own autoloader.

## Tightened method signatures

`\Kohana\Arr::path()` now requires a plain `array` as its first argument. In 3.5 an `ArrayObject` (or any `ArrayAccess`
object) could be used as the source; passing one now throws a `TypeError`. Convert such sources first: use
`(array) $object` for a generic object, `$object->getArrayCopy()` for an `ArrayObject`, or `->as_array()` for
`Kohana\Config\Group`. The `$path` argument still accepts both a dot-separated string and an array of keys.

`\Kohana\Kodoc::parse()` now takes only the DocBlock text and returns raw descriptions and tag values. The `$html` flag
and the `$namespace`/`$context` arguments have been removed. Callers that need HTML now apply
`\Kohana\Kodoc::format_tag()` to each tag value and `Kodoc\Markdown::markdown()` to the description themselves.

The `$allow_external` argument has been removed from `\Kohana\Request::factory()` and `\Kohana\Request::__construct()`;
`$injected_routes` is now the third parameter. A URI containing `://` is always treated as external. To keep the main
request from turning into an open proxy, `\Kohana\Request::detect_uri()` now strips scheme separators from server-detected
URIs; all front controllers get this protection without extra code. Explicitly supplied URIs may still be external.

## Cookie names

The ORM Auth driver stores the remember-me token in the `auth_autologin` cookie instead of `authautologin`. Existing
`authautologin` cookies are ignored after the upgrade, so users with "remember me" enabled must log in once again; the
old cookie expires on its own and `logout()` only removes the new name.

## Renamed members

| 3.5 | 4.0 |
|---|---|
| `Kohana_Cookie::$httponly` | `\Kohana\Cookie::$httpOnly` |
| `Kohana_File::exts_by_mime()` | `\Kohana\File::extensionsByMime()` |
| `Kohana_Image_Imagick::_get_imagetype()` | `\Kohana\Image\Imagick::getImageType()` |
| `Kohana_Minion_Task::_parse_doccomment()` | `\Kohana\Minion\Task::parseDocComment()` |
| `Kohana_Text::censor($str, $badwords, $replacement, $replace_partial_words)` | `\Kohana\Text::censor($str, $badWords, $replacement, $replacePartialWords)` |
| `Kohana_UTF8::ltrim($str, $charlist)` | `\Kohana\UTF8::ltrim($str, $characters)` |
| `Kohana_UTF8::rtrim($str, $charlist)` | `\Kohana\UTF8::rtrim($str, $characters)` |
| `Kohana_UTF8::trim($str, $charlist)` | `\Kohana\UTF8::trim($str, $characters)` |

### `\Kohana\Text::random()` type names

The `$type` argument now uses descriptive names instead of abbreviations:

| 3.5 | 4.0 |
|---|---|
| `'alnum'` | `'alphanumeric'` |
| `'alpha'` | `'alphabetic'` |
| `'hexdec'` | `'hexadecimal'` |
| `'numeric'` | `'digits'` |
| `'nozero'` | `'non_zero_digits'` |
| `'distinct'` | `'unambiguous'` |

There is no compatibility layer for the old names. Any string that is not a named type is treated as a custom character pool, so an un-updated call such as `Text::random('alnum', 8)` will silently pick characters from `a`, `l`, `n`, `u`, `m` instead of generating an alphanumeric string. Update every `Text::random()` call that passes one of the old type names.

### Codebench benchmark methods

The bundled benchmark classes (`Bench_*`, now `\Kohana\Bench\*`) had their benchmark methods renamed from `bench_snake_case` to camelCase, plus the protected `Bench_UserFuncArray::callme()` → `callMe()`:

| 3.5 | 4.0 |
|---|---|
| `Bench_ArrCallback::bench_geert_regex_1()` | `\Kohana\Bench\ArrCallback::benchGeertRegex1()` |
| `Bench_ArrCallback::bench_geert_regex_2()` | `\Kohana\Bench\ArrCallback::benchGeertRegex2()` |
| `Bench_ArrCallback::bench_geert_str()` | `\Kohana\Bench\ArrCallback::benchGeertStr()` |
| `Bench_AutoLinkEmails::bench_match_all_loop()` | `\Kohana\Bench\AutoLinkEmails::benchMatchAllLoop()` |
| `Bench_AutoLinkEmails::bench_replace_callback_external()` | `\Kohana\Bench\AutoLinkEmails::benchReplaceCallbackExternal()` |
| `Bench_AutoLinkEmails::bench_replace_callback_internal()` | `\Kohana\Bench\AutoLinkEmails::benchReplaceCallbackInternal()` |
| `Bench_DateSpan::bench_span_original()` | `\Kohana\Bench\DateSpan::benchSpanOriginal()` |
| `Bench_DateSpan::bench_span_use_array()` | `\Kohana\Bench\DateSpan::benchSpanUseArray()` |
| `Bench_ExplodeLimit::bench_explode_without_limit()` | `\Kohana\Bench\ExplodeLimit::benchExplodeWithoutLimit()` |
| `Bench_ExplodeLimit::bench_explode_with_limit()` | `\Kohana\Bench\ExplodeLimit::benchExplodeWithLimit()` |
| `Bench_GruberURL::bench_daringfireball()` | `\Kohana\Bench\GruberURL::benchDaringFireball()` |
| `Bench_GruberURL::bench_daringfireball_v2()` | `\Kohana\Bench\GruberURL::benchDaringFireballV2()` |
| `Bench_GruberURL::bench_daringfireball_v3()` | `\Kohana\Bench\GruberURL::benchDaringFireballV3()` |
| `Bench_LtrimDigits::bench_regex()` | `\Kohana\Bench\LtrimDigits::benchRegex()` |
| `Bench_LtrimDigits::bench_ltrim()` | `\Kohana\Bench\LtrimDigits::benchLtrim()` |
| `Bench_MDDoBaseURL::bench_original()` | `\Kohana\Bench\MDDoBaseURL::benchOriginal()` |
| `Bench_MDDoBaseURL::bench_optimized_callback()` | `\Kohana\Bench\MDDoBaseURL::benchOptimizedCallback()` |
| `Bench_MDDoBaseURL::bench_callback_gone()` | `\Kohana\Bench\MDDoBaseURL::benchCallbackGone()` |
| `Bench_MDDoImageURL::bench_original()` | `\Kohana\Bench\MDDoImageURL::benchOriginal()` |
| `Bench_MDDoImageURL::bench_optimized_callback()` | `\Kohana\Bench\MDDoImageURL::benchOptimizedCallback()` |
| `Bench_MDDoImageURL::bench_callback_gone()` | `\Kohana\Bench\MDDoImageURL::benchCallbackGone()` |
| `Bench_MDDoIncludeViews::bench_original()` | `\Kohana\Bench\MDDoIncludeViews::benchOriginal()` |
| `Bench_MDDoIncludeViews::bench_possessive()` | `\Kohana\Bench\MDDoIncludeViews::benchPossessive()` |
| `Bench_MDDoIncludeViews::bench_lookaround()` | `\Kohana\Bench\MDDoIncludeViews::benchLookaround()` |
| `Bench_StripNullBytes::bench_str_replace()` | `\Kohana\Bench\StripNullBytes::benchStrReplace()` |
| `Bench_StripNullBytes::bench_strtr()` | `\Kohana\Bench\StripNullBytes::benchStrtr()` |
| `Bench_StripNullBytes::bench_preg_replace()` | `\Kohana\Bench\StripNullBytes::benchPregReplace()` |
| `Bench_Transliterate::bench_utf8()` | `\Kohana\Bench\Transliterate::benchUtf8()` |
| `Bench_Transliterate::bench_iconv()` | `\Kohana\Bench\Transliterate::benchIconv()` |
| `Bench_URLSite::bench_original()` | `\Kohana\Bench\URLSite::benchOriginal()` |
| `Bench_URLSite::bench_explode()` | `\Kohana\Bench\URLSite::benchExplode()` |
| `Bench_URLSite::bench_regex()` | `\Kohana\Bench\URLSite::benchRegex()` |
| `Bench_URLSite::bench_regex_without_arrget()` | `\Kohana\Bench\URLSite::benchRegexWithoutArrGet()` |
| `Bench_URLSite::bench_less_is_more()` | `\Kohana\Bench\URLSite::benchLessIsMore()` |
| `Bench_URLSite::bench_less_is_more_with_strpos_optimization()` | `\Kohana\Bench\URLSite::benchLessIsMoreWithStrposOptimization()` |
| `Bench_UserFuncArray::bench_count_args()` | `\Kohana\Bench\UserFuncArray::benchCountArgs()` |
| `Bench_UserFuncArray::bench_direct_call()` | `\Kohana\Bench\UserFuncArray::benchDirectCall()` |
| `Bench_UserFuncArray::callme()` | `\Kohana\Bench\UserFuncArray::callMe()` |
| `Bench_ValidColor::bench_corey_regex_1_invalid()` | `\Kohana\Bench\ValidColor::benchCoreyRegex1Invalid()` |
| `Bench_ValidColor::bench_corey_regex_2()` | `\Kohana\Bench\ValidColor::benchCoreyRegex2()` |
| `Bench_ValidColor::bench_geert_regex_1a_invalid()` | `\Kohana\Bench\ValidColor::benchGeertRegex1aInvalid()` |
| `Bench_ValidColor::bench_geert_regex_2a()` | `\Kohana\Bench\ValidColor::benchGeertRegex2a()` |
| `Bench_ValidColor::bench_geert_regex_1b_invalid()` | `\Kohana\Bench\ValidColor::benchGeertRegex1bInvalid()` |
| `Bench_ValidColor::bench_geert_regex_2b()` | `\Kohana\Bench\ValidColor::benchGeertRegex2b()` |
| `Bench_ValidColor::bench_salathe_regex_1()` | `\Kohana\Bench\ValidColor::benchSalatheRegex1()` |
| `Bench_ValidColor::bench_salathe_regex_2()` | `\Kohana\Bench\ValidColor::benchSalatheRegex2()` |
| `Bench_ValidColor::bench_geert_str()` | `\Kohana\Bench\ValidColor::benchGeertStr()` |
| `Bench_ValidColor::bench_salathe_str()` | `\Kohana\Bench\ValidColor::benchSalatheStr()` |
| `Bench_ValidURL::bench_filter_var()` | `\Kohana\Bench\ValidURL::benchFilterVar()` |
| `Bench_ValidURL::bench_regex()` | `\Kohana\Bench\ValidURL::benchRegex()` |

## Removed members

Members below are listed under their 4.0 fully qualified names; see the complete class name mapping below for the corresponding 3.5 names.

- `\Kohana\Core::deinit()` has been removed; `\Kohana\Kohana::init()` runs once per request and has no teardown counterpart.
- `\Kohana\Core::$magic_quotes`, `\Kohana\Core::$safe_mode`, `\Kohana\Core::$server_name`, `\Kohana\Core::$hostnames`, and the `FILE_CACHE` constant have been removed. `\Kohana\Core::sanitize()` no longer strips slashes from strings because `$magic_quotes` relied on `get_magic_quotes_gpc()`, which always returns `false` on supported PHP versions. `\Kohana\Response::send_file()` now calls `set_time_limit(0)` unconditionally because PHP's `safe_mode` feature has been removed.
- `\Kohana\Database\Query\Builder::reset()` and its overrides in the Select, Insert, Update, Delete, and Join builders have been removed. Create a new builder instance instead of reusing and resetting an existing one.
- `\Kohana\HTTP::www_form_urlencode()` has been removed. Use `http_build_query($params, '', '&', PHP_QUERY_RFC3986)` for the same RFC 3986 encoding, which also encodes keys and handles nested arrays.
- The deprecated `Memcache` and `Wincache` cache drivers have been removed. Use `Memcached` or `Apcu` instead.
- The `master` argument of `\Kohana\Image::resize()` should now be one of `AUTO`, `INVERSE`, `NONE` or `PRECISE`. `WIDTH` and `HEIGHT` are retained as internal resize modes and passing them still computes the same dimensions, but that usage is no longer documented; pass `null` for the dimension to be scaled proportionally (e.g. `resize(500, null)` or `resize(null, 500)`).

## Complete class name mapping

| Old class name | New FQCN |
|---|---|
| `Controller_Welcome` | `App\Controller\Welcome` |
| `Auth` | `Kohana\Auth` |
| `Auth_File` | `Kohana\Auth\File` |
| `Kohana_Auth` | `Kohana\Auth` |
| `Kohana_Auth_File` | `Kohana\Auth\File` |
| `Cache` | `Kohana\Cache` |
| `Cache_Apcu` | `Kohana\Cache\Apcu` |
| `Cache_Arithmetic` | `Kohana\Cache\Arithmetic` |
| `Cache_Exception` | `Kohana\Cache\Exception` |
| `Cache_File` | `Kohana\Cache\File` |
| `Cache_GarbageCollect` | `Kohana\Cache\GarbageCollect` |
| `Cache_Memcached` | `Kohana\Cache\Memcached` |
| `Cache_Sqlite` | `Kohana\Cache\Sqlite` |
| `Cache_Tagging` | `Kohana\Cache\Tagging` |
| `HTTP_Cache` | `Kohana\HTTP\Cache` |
| `Kohana_Cache` | `Kohana\Cache` |
| `Kohana_Cache_Apcu` | `Kohana\Cache\Apcu` |
| `Kohana_Cache_Arithmetic` | `Kohana\Cache\Arithmetic` |
| `Kohana_Cache_Exception` | `Kohana\Cache\Exception` |
| `Kohana_Cache_File` | `Kohana\Cache\File` |
| `Kohana_Cache_GarbageCollect` | `Kohana\Cache\GarbageCollect` |
| `Kohana_Cache_Memcached` | `Kohana\Cache\Memcached` |
| `Kohana_Cache_Sqlite` | `Kohana\Cache\Sqlite` |
| `Kohana_Cache_Tagging` | `Kohana\Cache\Tagging` |
| `Kohana_HTTP_Cache` | `Kohana\HTTP\Cache` |
| `Bench_ArrCallback` | `Kohana\Bench\ArrCallback` |
| `Bench_AutoLinkEmails` | `Kohana\Bench\AutoLinkEmails` |
| `Bench_DateSpan` | `Kohana\Bench\DateSpan` |
| `Bench_ExplodeLimit` | `Kohana\Bench\ExplodeLimit` |
| `Bench_GruberURL` | `Kohana\Bench\GruberURL` |
| `Bench_LtrimDigits` | `Kohana\Bench\LtrimDigits` |
| `Bench_MDDoBaseURL` | `Kohana\Bench\MDDoBaseURL` |
| `Bench_MDDoImageURL` | `Kohana\Bench\MDDoImageURL` |
| `Bench_MDDoIncludeViews` | `Kohana\Bench\MDDoIncludeViews` |
| `Bench_StripNullBytes` | `Kohana\Bench\StripNullBytes` |
| `Bench_Transliterate` | `Kohana\Bench\Transliterate` |
| `Bench_URLSite` | `Kohana\Bench\URLSite` |
| `Bench_UserFuncArray` | `Kohana\Bench\UserFuncArray` |
| `Bench_ValidColor` | `Kohana\Bench\ValidColor` |
| `Bench_ValidURL` | `Kohana\Bench\ValidURL` |
| `Codebench` | `Kohana\Codebench` |
| `Controller_Codebench` | `Kohana\Controller\Codebench` |
| `Kohana_Codebench` | `Kohana\Codebench` |
| `Config_Database` | `Kohana\Config\Database` |
| `Config_Database_Reader` | `Kohana\Config\Database\Reader` |
| `Config_Database_Writer` | `Kohana\Config\Database\Writer` |
| `DB` | `Kohana\DB` |
| `Database` | `Kohana\Database` |
| `Database_Exception` | `Kohana\Database\Exception` |
| `Database_Expression` | `Kohana\Database\Expression` |
| `Database_MySQLi` | `Kohana\Database\MySQLi` |
| `Database_MySQLi_Result` | `Kohana\Database\MySQLi\Result` |
| `Database_PDO` | `Kohana\Database\PDO` |
| `Database_Query` | `Kohana\Database\Query` |
| `Database_Query_Builder` | `Kohana\Database\Query\Builder` |
| `Database_Query_Builder_Delete` | `Kohana\Database\Query\Builder\Delete` |
| `Database_Query_Builder_Insert` | `Kohana\Database\Query\Builder\Insert` |
| `Database_Query_Builder_Join` | `Kohana\Database\Query\Builder\Join` |
| `Database_Query_Builder_Select` | `Kohana\Database\Query\Builder\Select` |
| `Database_Query_Builder_Update` | `Kohana\Database\Query\Builder\Update` |
| `Database_Query_Builder_Where` | `Kohana\Database\Query\Builder\Where` |
| `Database_Result` | `Kohana\Database\Result` |
| `Database_Result_Cached` | `Kohana\Database\Result\Cached` |
| `Kohana_Config_Database` | `Kohana\Config\Database` |
| `Kohana_Config_Database_Reader` | `Kohana\Config\Database\Reader` |
| `Kohana_Config_Database_Writer` | `Kohana\Config\Database\Writer` |
| `Kohana_DB` | `Kohana\DB` |
| `Kohana_Database` | `Kohana\Database` |
| `Kohana_Database_Exception` | `Kohana\Database\Exception` |
| `Kohana_Database_Expression` | `Kohana\Database\Expression` |
| `Kohana_Database_MySQLi` | `Kohana\Database\MySQLi` |
| `Kohana_Database_MySQLi_Result` | `Kohana\Database\MySQLi\Result` |
| `Kohana_Database_PDO` | `Kohana\Database\PDO` |
| `Kohana_Database_Query` | `Kohana\Database\Query` |
| `Kohana_Database_Query_Builder` | `Kohana\Database\Query\Builder` |
| `Kohana_Database_Query_Builder_Delete` | `Kohana\Database\Query\Builder\Delete` |
| `Kohana_Database_Query_Builder_Insert` | `Kohana\Database\Query\Builder\Insert` |
| `Kohana_Database_Query_Builder_Join` | `Kohana\Database\Query\Builder\Join` |
| `Kohana_Database_Query_Builder_Select` | `Kohana\Database\Query\Builder\Select` |
| `Kohana_Database_Query_Builder_Update` | `Kohana\Database\Query\Builder\Update` |
| `Kohana_Database_Query_Builder_Where` | `Kohana\Database\Query\Builder\Where` |
| `Kohana_Database_Result` | `Kohana\Database\Result` |
| `Kohana_Database_Result_Cached` | `Kohana\Database\Result\Cached` |
| `Kohana_Model_Database` | `Kohana\Model\Database` |
| `Kohana_Session_Database` | `Kohana\Session\Database` |
| `Model_Database` | `Kohana\Model\Database` |
| `Session_Database` | `Kohana\Session\Database` |
| `Image` | `Kohana\Image` |
| `Image_GD` | `Kohana\Image\GD` |
| `Image_Imagick` | `Kohana\Image\Imagick` |
| `Kohana_Image` | `Kohana\Image` |
| `Kohana_Image_GD` | `Kohana\Image\GD` |
| `Kohana_Image_Imagick` | `Kohana\Image\Imagick` |
| `Kohana_Minion_CLI` | `Kohana\Minion\CLI` |
| `Kohana_Minion_Exception` | `Kohana\Minion\Exception` |
| `Kohana_Minion_Exception_InvalidTask` | `Kohana\Minion\Exception\InvalidTask` |
| `Kohana_Minion_Task` | `Kohana\Minion\Task` |
| `Minion_CLI` | `Kohana\Minion\CLI` |
| `Minion_Exception` | `Kohana\Minion\Exception` |
| `Minion_Exception_InvalidTask` | `Kohana\Minion\Exception\InvalidTask` |
| `Minion_Task` | `Kohana\Minion\Task` |
| `Task_Help` | `Kohana\Task\Help` |
| `Auth_ORM` | `Kohana\Auth\ORM` |
| `Kohana_Auth_ORM` | `Kohana\Auth\ORM` |
| `Kohana_ORM` | `Kohana\ORM` |
| `Kohana_ORM_Validation_Exception` | `Kohana\ORM\Validation\Exception` |
| `Model_Auth_Role` | `Kohana\Model\Auth\Role` |
| `Model_Auth_User` | `Kohana\Model\Auth\User` |
| `Model_Auth_User_Token` | `Kohana\Model\Auth\User\Token` |
| `Model_Role` | `Kohana\Model\Role` |
| `Model_User` | `Kohana\Model\User` |
| `Model_User_Token` | `Kohana\Model\User\Token` |
| `ORM` | `Kohana\ORM` |
| `ORM_Validation_Exception` | `Kohana\ORM\Validation\Exception` |
| `Kohana_Unittest_Database_TestCase` | `Kohana\Unittest\Database\TestCase` |
| `Kohana_Unittest_Helpers` | `Kohana\Unittest\Helpers` |
| `Kohana_Unittest_TestCase` | `Kohana\Unittest\TestCase` |
| `Kohana_Unittest_TestSuite` | `Kohana\Unittest\TestSuite` |
| `Kohana_Unittest_Tests` | `Kohana\Unittest\Tests` |
| `Unittest_Database_TestCase` | `Kohana\Unittest\Database\TestCase` |
| `Unittest_Helpers` | `Kohana\Unittest\Helpers` |
| `Unittest_TestCase` | `Kohana\Unittest\TestCase` |
| `Unittest_TestSuite` | `Kohana\Unittest\TestSuite` |
| `Unittest_Tests` | `Kohana\Unittest\Tests` |
| `Controller_Userguide` | `Kohana\Controller\UserGuide` |
| `Kodoc` | `Kohana\Kodoc` |
| `Kodoc_Class` | `Kohana\Kodoc\Class` |
| `Kodoc_Markdown` | `Kohana\Kodoc\Markdown` |
| `Kodoc_Method` | `Kohana\Kodoc\Method` |
| `Kodoc_Method_Param` | `Kohana\Kodoc\Method\Param` |
| `Kodoc_Missing` | `Kohana\Kodoc\Missing` |
| `Kodoc_Property` | `Kohana\Kodoc\Property` |
| `Kohana_Controller_Userguide` | `Kohana\Controller\UserGuide` |
| `Kohana_Kodoc` | `Kohana\Kodoc` |
| `Kohana_Kodoc_Class` | `Kohana\Kodoc\ClassDoc` |
| `Kohana_Kodoc_Markdown` | `Kohana\Kodoc\Markdown` |
| `Kohana_Kodoc_Method` | `Kohana\Kodoc\Method` |
| `Kohana_Kodoc_Method_Param` | `Kohana\Kodoc\MethodParam` |
| `Kohana_Kodoc_Missing` | `Kohana\Kodoc\Missing` |
| `Kohana_Kodoc_Property` | `Kohana\Kodoc\Property` |
| `Arr` | `Kohana\Arr` |
| `Config` | `Kohana\Config` |
| `Config_File` | `Kohana\Config\File` |
| `Config_Group` | `Kohana\Config\Group` |
| `Controller` | `Kohana\Controller` |
| `Controller_Template` | `Kohana\Controller\Template` |
| `Cookie` | `Kohana\Cookie` |
| `Date` | `Kohana\Date` |
| `Debug` | `Kohana\Debug` |
| `Encrypt` | `Kohana\Encrypt` |
| `Encrypt_Openssl` | `Kohana\Encrypt\Openssl` |
| `Feed` | `Kohana\Feed` |
| `File` | `Kohana\File` |
| `Form` | `Kohana\Form` |
| `Fragment` | `Kohana\Fragment` |
| `HTML` | `Kohana\HTML` |
| `HTTP` | `Kohana\HTTP` |
| `HTTP_Exception` | `Kohana\HTTP\Exception` |
| `HTTP_Exception_300` | `Kohana\HTTP\Exception\300` |
| `HTTP_Exception_301` | `Kohana\HTTP\Exception\301` |
| `HTTP_Exception_302` | `Kohana\HTTP\Exception\302` |
| `HTTP_Exception_303` | `Kohana\HTTP\Exception\303` |
| `HTTP_Exception_304` | `Kohana\HTTP\Exception\304` |
| `HTTP_Exception_305` | `Kohana\HTTP\Exception\305` |
| `HTTP_Exception_307` | `Kohana\HTTP\Exception\307` |
| `HTTP_Exception_400` | `Kohana\HTTP\Exception\400` |
| `HTTP_Exception_401` | `Kohana\HTTP\Exception\401` |
| `HTTP_Exception_402` | `Kohana\HTTP\Exception\402` |
| `HTTP_Exception_403` | `Kohana\HTTP\Exception\403` |
| `HTTP_Exception_404` | `Kohana\HTTP\Exception\404` |
| `HTTP_Exception_405` | `Kohana\HTTP\Exception\405` |
| `HTTP_Exception_406` | `Kohana\HTTP\Exception\406` |
| `HTTP_Exception_407` | `Kohana\HTTP\Exception\407` |
| `HTTP_Exception_408` | `Kohana\HTTP\Exception\408` |
| `HTTP_Exception_409` | `Kohana\HTTP\Exception\409` |
| `HTTP_Exception_410` | `Kohana\HTTP\Exception\410` |
| `HTTP_Exception_411` | `Kohana\HTTP\Exception\411` |
| `HTTP_Exception_412` | `Kohana\HTTP\Exception\412` |
| `HTTP_Exception_413` | `Kohana\HTTP\Exception\413` |
| `HTTP_Exception_414` | `Kohana\HTTP\Exception\414` |
| `HTTP_Exception_415` | `Kohana\HTTP\Exception\415` |
| `HTTP_Exception_416` | `Kohana\HTTP\Exception\416` |
| `HTTP_Exception_417` | `Kohana\HTTP\Exception\417` |
| `HTTP_Exception_500` | `Kohana\HTTP\Exception\500` |
| `HTTP_Exception_501` | `Kohana\HTTP\Exception\501` |
| `HTTP_Exception_502` | `Kohana\HTTP\Exception\502` |
| `HTTP_Exception_503` | `Kohana\HTTP\Exception\503` |
| `HTTP_Exception_504` | `Kohana\HTTP\Exception\504` |
| `HTTP_Exception_505` | `Kohana\HTTP\Exception\505` |
| `HTTP_Exception_Expected` | `Kohana\HTTP\Exception\Expected` |
| `HTTP_Exception_Redirect` | `Kohana\HTTP\Exception\Redirect` |
| `HTTP_Header` | `Kohana\HTTP\Header` |
| `HTTP_Message` | `Kohana\HTTP\Message` |
| `HTTP_Request` | `Kohana\HTTP\Request` |
| `HTTP_Response` | `Kohana\HTTP\Response` |
| `I18n` | `Kohana\I18n` |
| `Inflector` | `Kohana\Inflector` |
| `Kohana` | `Kohana\Kohana` |
| `Kohana_Arr` | `Kohana\Arr` |
| `Kohana_Config` | `Kohana\Config` |
| `Kohana_Config_File` | `Kohana\Config\File` |
| `Kohana_Config_File_Reader` | `Kohana\Config\File\Reader` |
| `Kohana_Config_Group` | `Kohana\Config\Group` |
| `Kohana_Config_Reader` | `Kohana\Config\Reader` |
| `Kohana_Config_Source` | `Kohana\Config\Source` |
| `Kohana_Config_Writer` | `Kohana\Config\Writer` |
| `Kohana_Controller` | `Kohana\Controller` |
| `Kohana_Controller_Template` | `Kohana\Controller\Template` |
| `Kohana_Cookie` | `Kohana\Cookie` |
| `Kohana_Core` | `Kohana\Core` |
| `Kohana_Date` | `Kohana\Date` |
| `Kohana_Debug` | `Kohana\Debug` |
| `Kohana_Encrypt` | `Kohana\Encrypt` |
| `Kohana_Encrypt_Openssl` | `Kohana\Encrypt\Openssl` |
| `Kohana_Exception` | `Kohana\Exception` |
| `Kohana_Feed` | `Kohana\Feed` |
| `Kohana_File` | `Kohana\File` |
| `Kohana_Form` | `Kohana\Form` |
| `Kohana_Fragment` | `Kohana\Fragment` |
| `Kohana_HTML` | `Kohana\HTML` |
| `Kohana_HTTP` | `Kohana\HTTP` |
| `Kohana_HTTP_Exception` | `Kohana\HTTP\Exception` |
| `Kohana_HTTP_Exception_300` | `Kohana\HTTP\Exception\Status300` |
| `Kohana_HTTP_Exception_301` | `Kohana\HTTP\Exception\Status301` |
| `Kohana_HTTP_Exception_302` | `Kohana\HTTP\Exception\Status302` |
| `Kohana_HTTP_Exception_303` | `Kohana\HTTP\Exception\Status303` |
| `Kohana_HTTP_Exception_304` | `Kohana\HTTP\Exception\Status304` |
| `Kohana_HTTP_Exception_305` | `Kohana\HTTP\Exception\Status305` |
| `Kohana_HTTP_Exception_307` | `Kohana\HTTP\Exception\Status307` |
| `Kohana_HTTP_Exception_400` | `Kohana\HTTP\Exception\Status400` |
| `Kohana_HTTP_Exception_401` | `Kohana\HTTP\Exception\Status401` |
| `Kohana_HTTP_Exception_402` | `Kohana\HTTP\Exception\Status402` |
| `Kohana_HTTP_Exception_403` | `Kohana\HTTP\Exception\Status403` |
| `Kohana_HTTP_Exception_404` | `Kohana\HTTP\Exception\Status404` |
| `Kohana_HTTP_Exception_405` | `Kohana\HTTP\Exception\Status405` |
| `Kohana_HTTP_Exception_406` | `Kohana\HTTP\Exception\Status406` |
| `Kohana_HTTP_Exception_407` | `Kohana\HTTP\Exception\Status407` |
| `Kohana_HTTP_Exception_408` | `Kohana\HTTP\Exception\Status408` |
| `Kohana_HTTP_Exception_409` | `Kohana\HTTP\Exception\Status409` |
| `Kohana_HTTP_Exception_410` | `Kohana\HTTP\Exception\Status410` |
| `Kohana_HTTP_Exception_411` | `Kohana\HTTP\Exception\Status411` |
| `Kohana_HTTP_Exception_412` | `Kohana\HTTP\Exception\Status412` |
| `Kohana_HTTP_Exception_413` | `Kohana\HTTP\Exception\Status413` |
| `Kohana_HTTP_Exception_414` | `Kohana\HTTP\Exception\Status414` |
| `Kohana_HTTP_Exception_415` | `Kohana\HTTP\Exception\Status415` |
| `Kohana_HTTP_Exception_416` | `Kohana\HTTP\Exception\Status416` |
| `Kohana_HTTP_Exception_417` | `Kohana\HTTP\Exception\Status417` |
| `Kohana_HTTP_Exception_500` | `Kohana\HTTP\Exception\Status500` |
| `Kohana_HTTP_Exception_501` | `Kohana\HTTP\Exception\Status501` |
| `Kohana_HTTP_Exception_502` | `Kohana\HTTP\Exception\Status502` |
| `Kohana_HTTP_Exception_503` | `Kohana\HTTP\Exception\Status503` |
| `Kohana_HTTP_Exception_504` | `Kohana\HTTP\Exception\Status504` |
| `Kohana_HTTP_Exception_505` | `Kohana\HTTP\Exception\Status505` |
| `Kohana_HTTP_Exception_Expected` | `Kohana\HTTP\Exception\Expected` |
| `Kohana_HTTP_Exception_Redirect` | `Kohana\HTTP\Exception\Redirect` |
| `Kohana_HTTP_Header` | `Kohana\HTTP\Header` |
| `Kohana_HTTP_Message` | `Kohana\HTTP\Message` |
| `Kohana_HTTP_Request` | `Kohana\HTTP\Request` |
| `Kohana_HTTP_Response` | `Kohana\HTTP\Response` |
| `Kohana_I18n` | `Kohana\I18n` |
| `Kohana_Inflector` | `Kohana\Inflector` |
| `Kohana_Kohana_Exception` | `Kohana\Exception` |
| `Kohana_Log` | `Kohana\Log` |
| `Kohana_Log_File` | `Kohana\Log\File` |
| `Kohana_Log_StdErr` | `Kohana\Log\StdErr` |
| `Kohana_Log_StdOut` | `Kohana\Log\StdOut` |
| `Kohana_Log_Syslog` | `Kohana\Log\Syslog` |
| `Kohana_Log_Writer` | `Kohana\Log\Writer` |
| `Kohana_Model` | `Kohana\Model` |
| `Kohana_Num` | `Kohana\Num` |
| `Kohana_Profiler` | `Kohana\Profiler` |
| `Kohana_Request` | `Kohana\Request` |
| `Kohana_Request_Client` | `Kohana\Request\Client` |
| `Kohana_Request_Client_Curl` | `Kohana\Request\Client\Curl` |
| `Kohana_Request_Client_External` | `Kohana\Request\Client\External` |
| `Kohana_Request_Client_HTTP` | — (removed in 4.0) |
| `Kohana_Request_Client_Internal` | `Kohana\Request\Client\Internal` |
| `Kohana_Request_Client_Recursion_Exception` | `Kohana\Request\Client\Recursion\Exception` |
| `Kohana_Request_Client_Stream` | `Kohana\Request\Client\Stream` |
| `Kohana_Request_Exception` | `Kohana\Request\Exception` |
| `Kohana_Response` | `Kohana\Response` |
| `Kohana_Route` | `Kohana\Route` |
| `Kohana_Security` | `Kohana\Security` |
| `Kohana_Session` | `Kohana\Session` |
| `Kohana_Session_Cookie` | `Kohana\Session\Cookie` |
| `Kohana_Session_Exception` | `Kohana\Session\Exception` |
| `Kohana_Session_Native` | `Kohana\Session\Native` |
| `Kohana_Text` | `Kohana\Text` |
| `Kohana_URL` | `Kohana\URL` |
| `Kohana_UTF8` | `Kohana\UTF8` |
| `Kohana_UTF8_Exception` | `Kohana\UTF8\Exception` |
| `Kohana_Upload` | `Kohana\Upload` |
| `Kohana_Valid` | `Kohana\Valid` |
| `Kohana_Validation` | `Kohana\Validation` |
| `Kohana_Validation_Exception` | `Kohana\Validation\Exception` |
| `Kohana_View` | `Kohana\View` |
| `Kohana_View_Exception` | `Kohana\View\Exception` |
| `Log` | `Kohana\Log` |
| `Log_File` | `Kohana\Log\File` |
| `Log_StdErr` | `Kohana\Log\StdErr` |
| `Log_StdOut` | `Kohana\Log\StdOut` |
| `Log_Syslog` | `Kohana\Log\Syslog` |
| `Log_Writer` | `Kohana\Log\Writer` |
| `Model` | `Kohana\Model` |
| `Num` | `Kohana\Num` |
| `Profiler` | `Kohana\Profiler` |
| `Request` | `Kohana\Request` |
| `Request_Client` | `Kohana\Request\Client` |
| `Request_Client_Curl` | `Kohana\Request\Client\Curl` |
| `Request_Client_External` | `Kohana\Request\Client\External` |
| `Request_Client_HTTP` | — (removed in 4.0) |
| `Request_Client_Internal` | `Kohana\Request\Client\Internal` |
| `Request_Client_Recursion_Exception` | `Kohana\Request\Client\Recursion\Exception` |
| `Request_Client_Stream` | `Kohana\Request\Client\Stream` |
| `Request_Exception` | `Kohana\Request\Exception` |
| `Response` | `Kohana\Response` |
| `Route` | `Kohana\Route` |
| `Security` | `Kohana\Security` |
| `Session` | `Kohana\Session` |
| `Session_Cookie` | `Kohana\Session\Cookie` |
| `Session_Exception` | `Kohana\Session\Exception` |
| `Session_Native` | `Kohana\Session\Native` |
| `Text` | `Kohana\Text` |
| `URL` | `Kohana\URL` |
| `UTF8` | `Kohana\UTF8` |
| `UTF8_Exception` | `Kohana\UTF8\Exception` |
| `Upload` | `Kohana\Upload` |
| `Valid` | `Kohana\Valid` |
| `Validation` | `Kohana\Validation` |
| `Validation_Exception` | `Kohana\Validation\Exception` |
| `View` | `Kohana\View` |
| `View_Exception` | `Kohana\View\Exception` |

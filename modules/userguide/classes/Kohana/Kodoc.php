<?php

namespace Kohana;

use PhpParser\Error;
use PhpParser\NameContext;
use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\NodeVisitorAbstract;
use PhpParser\ParserFactory;
use Kohana\Kodoc\ClassDoc;
use ReflectionClass;
use ReflectionException;
use Throwable;

/**
 * Documentation generator.
 *
 * @package    Kohana/Userguide
 * @category   Base
 * @author     Kohana Team
 * @copyright  (c) 2008-2013 Kohana Team
 * @license    https://kohana.top/license
 */
class Kodoc
{
    /**
     * @var string PCRE fragment for matching 'Class', 'Class::method', 'Class::method()' or 'Class::$property'. Class
     *     names may use namespace separators (\) or the slash convention (/).
     */
    public static $regex_class_member = '(([\w\\\\\x2F]++)(?:::(\$?\w++))?(?:\(\))?)';

    /**
     * Make a class#member API link using an array of matches from [Kohana/Kodoc::$regex_class_member]
     *
     * @param array $matches [1 => 'link text', 2 => 'class name', [3 => 'member name']]
     * @return  string
     * @throws Exception
     */
    public static function link_class_member(array $matches): string
    {
        $link = $matches[1];
        // Standard FQCNs carry a leading backslash; API routes use bare names.
        $class = ltrim($matches[2], '\\');
        $member = null;

        if (isset($matches[3])) {
            // If the first char is a $ it is a property, e.g. \Kohana\Kohana::$base_url
            if ($matches[3][0] === '$') {
                $member = '#property:' . substr($matches[3], 1);
            } elseif (preg_match('/^[A-Z_\x7f-\xff][A-Z0-9_\x7f-\xff]*$/', $matches[3])) {
                $member = '#constant:' . substr($matches[3], 0);
            } else {
                $member = '#' . $matches[3];
            }
        }

        return \Kohana\HTML::anchor(\Kohana\Route::get('docs/api')->uri(['class' => $class]) . $member, $link);
    }

    public static function factory($class): Kodoc\ClassDoc
    {
        return new Kodoc\ClassDoc($class);
    }

    /**
     * Build the name-resolution context of the source file that declares a class.
     *
     * DocBlock tags are written as short names backed by `use` imports. PHP reflection does not expose a file's import
     * table, so the declaring file is parsed with nikic/php-parser:
     * NameResolver feeds namespace / use / group-use nodes into a NameContext, which is cloned at the class
     * declaration. Cloning snapshots the alias table so a file with several namespaces yields the correct context per
     * class.
     *
     * @param ReflectionClass $class Class whose source file should be parsed
     * @return NameContext|null Null when the file is unavailable or unparsable
     */
    public static function nameContext(ReflectionClass $class): ?NameContext
    {
        $file = $class->getFileName();
        if (!$file || !is_file($file)) {
            return null;
        }

        static $cache = [];

        $key = realpath($file);
        if ($key === false) {
            return null;
        }

        if (!array_key_exists($key, $cache)) {
            $cache[$key] = Kodoc::parseNameContexts($key);
        }

        return $cache[$key][strtolower($class->getName())] ?? null;
    }

    /**
     * @param string $file Absolute source path
     * @return array Lowercased class name => NameContext snapshot
     */
    protected static function parseNameContexts(string $file): array
    {
        try {
            $parser = (new ParserFactory)->create(ParserFactory::PREFER_PHP7);
            $ast = $parser->parse(file_get_contents($file));
        } catch (Error $e) {
            return [];
        }

        if ($ast === null) {
            return [];
        }

        $resolver = new NameResolver(null, ['replaceNodes' => false]);
        $collector = new class($resolver) extends NodeVisitorAbstract {
            /** @var NameResolver */
            private $resolver;

            /** @var array */
            public $contexts = [];

            public function __construct(NameResolver $resolver)
            {
                $this->resolver = $resolver;
            }

            public function enterNode(Node $node)
            {
                if ($node instanceof ClassLike && $node->name !== null && isset($node->namespacedName)) {
                    $name = $node->namespacedName->toString();
                    $this->contexts[strtolower($name)] = clone $this->resolver->getNameContext();
                }

                return null;
            }
        };

        $traverser = new NodeTraverser();
        $traverser->addVisitor($resolver);
        $traverser->addVisitor($collector);
        $traverser->traverse($ast);

        return $collector->contexts;
    }

    /**
     * Resolve a DocBlock type / class reference to a bare FQCN for API routes.
     *
     * @param string $name Short name, alias, qualified name or absolute FQCN
     * @param string $namespace Fallback namespace of the declaring class
     * @param NameContext|null $context Import table of the declaring file
     * @return string Bare FQCN (without leading backslash)
     */
    public static function resolveDocName(string $name, string $namespace = '', ?NameContext $context = null): string
    {
        if ($name === '') {
            return '';
        }
        if ($name[0] === '\\') {
            return substr($name, 1);
        }
        if ($context !== null) {
            return $context->getResolvedClassName(new Name($name))->toString();
        }
        if (strpos($name, '\\') === false && $namespace !== '') {
            return $namespace . '\\' . $name;
        }
        return ltrim($name, '\\');
    }

    /**
     * Reflects a class, creating stubs for any parent that cannot be loaded.
     *
     * @param string $class Fully qualified class name
     * @return ReflectionClass
     * @throws Exception
     * @throws Throwable
     * @throws ReflectionException
     */
    public static function reflect(string $class): ReflectionClass
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            try {
                return new ReflectionClass($class);
            } catch (Throwable $e) {
                if (preg_match('/Class [\'"]([^\'"]+)[\'"] not found/', $e->getMessage(), $matches)) {
                    $missing = $matches[1];
                } elseif (preg_match('/^Class (.+) does not exist$/', $e->getMessage(), $matches)) {
                    $missing = $matches[1];
                } else {
                    throw $e;
                }

                if (!Kodoc\Missing::create_class($missing)) {
                    throw $e;
                }
            }
        }

        throw new Exception('Unable to reflect class :class', [':class' => $class]);
    }

    /**
     * Creates an HTML list of all classes grouped by source, namespace and class.
     *
     * @return View The View object for rendering the menu
     * @throws Exception
     */
    public static function menu(): \Kohana\View
    {
        $files = Kohana::psr4Files();
        $classes = Kodoc::classes($files);

        ksort($classes);

        $menu = [];

        $route = \Kohana\Route::get('docs/api');

        foreach ($classes as $class) {
            $class_doc = Kodoc::factory($class);

            // Test if we should show this class
            if (!Kodoc::show_class($class_doc))
                continue;

            $link = \Kohana\HTML::anchor($route->uri(['class' => $class]), $class);

            $separator = strrpos($class, '\\');
            $namespace = $separator === false ? 'Global' : substr($class, 0, $separator);

            $menu[Kodoc::classSource($class)][$namespace][] = $link;
        }

        ksort($menu);

        foreach ($menu as &$namespaces) {
            ksort($namespaces);
        }
        unset($namespaces);

        return \Kohana\View::factory('userguide/api/menu')
                ->bind('menu', $menu);
    }

    /**
     * Returns the source (System, a module name or Application) of a class.
     *
     * @param string $class Fully qualified class name
     * @return string
     */
    public static function classSource(string $class): string
    {
        $file = Kohana::$loader->findFile($class);

        if (!$file) {
            return '[Unknown]';
        }

        $file = realpath($file);

        if (strpos($file, APPPATH) === 0) {
            return 'Application';
        }

        if (strpos($file, SYSPATH) === 0) {
            return 'System';
        }

        if (strpos($file, MODPATH) === 0) {
            $module = strstr(substr($file, strlen(MODPATH)), DIRECTORY_SEPARATOR, true);

            return ucfirst($module);
        }

        return '[Unknown]';
    }

    /**
     * Returns an array of all the classes registered in the Composer PSR-4 roots.
     *
     * @param array|null $list Optional [class => file] map, as returned by \Kohana\Kohana::psr4Files
     * @return  array   an array of all the class names
     */
    public static function classes(array $list = null): array
    {
        if ($list === null) {
            $list = Kohana::psr4Files();
        }

        $classes = [];

        foreach ($list as $class => $file) {
            $classes[$class] = $class;
        }

        ksort($classes);

        return $classes;
    }

    /**
     * Get all classes and methods of files in a list.
     *
     * >  I personally don't like this as it was used on the index page.  Way too much stuff on one page.  It has potential for a package index page though.
     * >  For example:  class_methods(\Kohana\Kohana::psr4Files('Sprig')) could make a nice index page for the sprig package in the api browser
     * >     ~bluehawk
     *
     */
    public static function class_methods(array $list = null): array
    {
        $list = Kodoc::classes($list);

        $classes = [];

        foreach ($list as $class) {
            $_class = Kodoc::reflect($class);

            $methods = [];

            foreach ($_class->getMethods() as $_method) {
                if ($_method->getDeclaringClass()->name === $_class->name) {
                    $methods[] = $_method->name;
                }
            }

            sort($methods);

            $classes[$_class->name] = $methods;
        }

        return $classes;
    }

    /**
     * Generate HTML for the content of a tag.
     *
     * @param string $tag Name of the tag without @
     * @param string $text Content of the tag
     * @param string $namespace Namespace of the declaring class, used as a fallback
     * @param NameContext|null $context Import table of the declaring file
     * @return  string  HTML
     * @throws Exception
     */
    public static function format_tag(string $tag, string $text, string $namespace = '', ?NameContext $context = null): string
    {
        if ($tag === 'license') {
            if (strpos($text, '://') !== false)
                return \Kohana\HTML::anchor($text);
        }
        elseif ($tag === 'link') {
            $split = preg_split('/\s+/', $text, 2);

            return \Kohana\HTML::anchor(
                    $split[0], $split[1] ?? $split[0]
            );
        } elseif ($tag === 'copyright') {
            // Convert the copyright symbol
            return str_replace('(c)', '&copy;', $text);
        } elseif ($tag === 'throws') {
            $route = \Kohana\Route::get('docs/api');

            if (preg_match('/^([\w\\\\]+)(?:\W(.*))?$/D', $text, $matches)) {
                // Short names and aliases are resolved through the file's `use` map.
                $class = Kodoc::resolveDocName($matches[1], $namespace, $context);
                $description = isset($matches[2]) ? ' ' . $matches[2] : '';

                return \Kohana\HTML::anchor(
                        $route->uri(['class' => $class]), $matches[1]
                    ) . $description;
            }

            return \Kohana\HTML::anchor(
                    $route->uri(['class' => ltrim($text, '\\')]), $text
            );
        } elseif ($tag === 'see' || $tag === 'uses') {
            if (preg_match('/^' . Kodoc::$regex_class_member . '/', $text, $matches)) {
                // Doc types use short names / aliases; expand them through the import
                // map for the route. Functions and placeholder names have no class to link.
                if (strpos($matches[2], '/') === false) {
                    $fqcn = Kodoc::resolveDocName($matches[2], $namespace, $context);
                    if ($fqcn !== $matches[2] && (class_exists($fqcn) || interface_exists($fqcn))) {
                        $matches[2] = $fqcn;
                    }
                }
                return Kodoc::link_class_member($matches);
            }
        }

        return $text;
    }

    /**
     * Parse a comment to extract the description and the tags
     *
     * [!!] Converting the output to HTML in this method is deprecated in 3.3
     *
     * @param string $comment The DocBlock to parse
     * @param bool $html Whether to convert the return values to HTML (deprecated)
     * @param string $namespace Namespace of the declaring class, used as a fallback
     * @param NameContext|null $context Import table of the declaring file
     * @return  array   [string $description, array $tags]
     * @throws Exception
     */
    public static function parse(string $comment, bool $html = true, string $namespace = '', ?NameContext $context = null): array
    {
        // Normalize all new lines to \n
        $comment = str_replace(["\r\n", "\n"], "\n", $comment);

        // Split into lines while capturing without leading whitespace
        preg_match_all('/^\s*\* ?(.*)\n/m', $comment, $lines);

        // Tag content
        $tags = [];

        /**
         * Process a tag and add it to $tags
         *
         * @param string $tag Name of the tag without @
         * @param string $text Content of the tag
         * @return  void
         * @throws Exception
         */
        $add_tag = function (string $tag, string $text) use ($html, $namespace, $context, &$tags) {
            // Don't show @access lines, they are shown elsewhere
            if ($tag !== 'access') {
                if ($html) {
                    $text = Kodoc::format_tag($tag, $text, $namespace, $context);
                }

                // Add the tag
                $tags[$tag][] = $text;
            }
        };

        $comment = $tag = null;
        $end = count($lines[1]) - 1;

        foreach ($lines[1] as $i => $line) {
            // Search this line for a tag
            if (preg_match('/^@(\S+)\s*(.+)?$/', $line, $matches)) {
                if ($tag) {
                    // Previous tag is finished
                    $add_tag($tag, $text);
                }

                $tag = $matches[1];
                $text = $matches[2] ?? '';

                if ($i === $end) {
                    // No more lines
                    $add_tag($tag, $text);
                }
            } elseif ($tag) {
                // This is the continuation of the previous tag
                $text .= "\n" . $line;

                if ($i === $end) {
                    // No more lines
                    $add_tag($tag, $text);
                }
            } else {
                $comment .= "\n" . $line;
            }
        }

        $comment = trim($comment, "\n");

        if ($comment && $html) {
            // Parse the comment with Markdown
            $comment = Kodoc\Markdown::markdown($comment);
        }

        return [$comment, $tags];
    }

    /**
     * Get the source of a function
     *
     * @param string $file the filename
     * @param int $start start line?
     * @param int $end end line?
     */
    public static function source(string $file, int $start, int $end)
    {
        if (!$file)
            return false;

        $file = file($file, FILE_IGNORE_NEW_LINES);

        $file = array_slice($file, $start - 1, $end - $start + 1);

        if (preg_match('/^(\s+)/', $file[0], $matches)) {
            $padding = strlen($matches[1]);

            foreach ($file as &$line) {
                $line = substr($line, $padding);
            }
        }

        return implode("\n", $file);
    }

    /**
     * Test whether a class should be shown, based on the api_packages config option
     *
     * @param ClassDoc $class the class to test
     * @return  bool  whether this class should be shown
     * @throws Exception
     */
    public static function show_class(Kodoc\ClassDoc $class): bool
    {
        $api_packages = Kohana::$config->load('userguide.api_packages');

        // If api_packages is true, all packages should be shown
        if ($api_packages === true)
            return true;

        // Get the package tags for this class (as an array)
        $packages = \Kohana\Arr::get($class->tags, 'package', ['None']);

        $show_this = false;

        // Loop through each package tag
        foreach ($packages as $package) {
            // If this package is in the allowed packages, set show this to true
            if (in_array($package, explode(',', $api_packages)))
                $show_this = true;
        }

        return $show_this;
    }
}

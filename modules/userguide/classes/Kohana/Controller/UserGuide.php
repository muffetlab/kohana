<?php

namespace Kohana\Controller;

use Kohana\File;
use Kohana\HTTP\Exception\Redirect;
use Kohana\Kodoc;
use Kohana\Kodoc\ClassDoc;
use Kohana\Kodoc\Markdown;
use Kohana\Kohana;
use Kohana\Route;
use Kohana\URL;
use Kohana\View;
use Kohana\View\Exception;
use ReflectionException;
use Throwable;

/**
 * Kohana user guide and api browser.
 *
 * @package    Kohana/Userguide
 * @category   Controller
 * @author     Kohana Team
 * @copyright  (c) 2008-2013 Kohana Team
 * @license    https://kohana.top/license
 */
class UserGuide extends Template
{
    public $template = 'userguide/template';
    // Routes
    protected $media;
    protected $api;
    protected $guide;

    /**
     * @throws Exception
     * @throws \Kohana\Exception
     */
    public function before()
    {
        parent::before();

        if ($this->request->action() === 'media') {
            // Do not template media files
            $this->auto_render = false;
        } else {
            // Grab the necessary routes
            $this->media = Route::get('docs/media');
            $this->guide = Route::get('docs/guide');

            // Set the base URL for links and images
            Markdown::$base_url = URL::site($this->guide->uri()) . '/';
            Markdown::$image_url = URL::site($this->media->uri()) . '/';
        }

        // Default show_comments to config value
        $this->template->show_comments = Kohana::$config->load('userguide.show_comments');
    }

    /**
     * List all modules that have user guides.
     *
     * @throws Exception
     * @throws \Kohana\Exception
     */
    public function index()
    {
        $this->template->title = 'User Guide';
        $this->template->breadcrumb = ['User Guide'];
        $this->template->content = View::factory('userguide/index', ['modules' => $this->_modules()]);
        $this->template->menu = View::factory('userguide/menu', ['modules' => $this->_modules()]);

        // Don't show Disqus on the index page
        $this->template->show_comments = false;
    }

    /**
     * Display an error if a page isn't found.
     *
     * @param $message
     * @throws Exception
     * @throws ReflectionException
     * @throws Throwable
     * @throws \Kohana\Exception
     */
    public function error($message)
    {
        $this->response->status(404);
        $this->template->title = 'User Guide - Error';
        $this->template->content = View::factory('userguide/error', ['message' => $message]);

        // Don't show Disqus on error pages
        $this->template->show_comments = false;

        // If we are in a module and that module has a menu, show that
        if (($module = $this->request->param('module')) && $this->file($module . '/menu') && Kohana::$config->load('userguide.modules.' . $module . '.enabled')) {
            // Namespace the Markdown parser
            Markdown::$base_url = URL::site($this->guide->uri()) . '/' . $module . '/';
            Markdown::$image_url = URL::site($this->media->uri()) . '/' . $module . '/';

            $this->template->menu = Markdown::markdown($this->_get_all_menu_markdown());
            $this->template->breadcrumb = [
                $this->guide->uri() => 'User Guide',
                $this->guide->uri(['module' => $module]) => Kohana::$config->load('userguide.modules.' . $module . '.name'),
                'Error'
            ];
        }
        // If we are in the api browser, show the menu and show the api browser in the breadcrumbs
        elseif (Route::name($this->request->route()) === 'docs/api') {
            $this->template->menu = Kodoc::menu();

            // Bind the breadcrumb
            $this->template->breadcrumb = [
                $this->guide->uri(['page' => null]) => 'User Guide',
                $this->request->route()->uri() => 'API Browser',
                'Error'
            ];
        }
        // Otherwise, show the user guide module menu on the side
        else {
            $this->template->menu = View::factory('userguide/menu', ['modules' => $this->_modules()]);
            $this->template->breadcrumb = [$this->request->route()->uri() => 'User Guide', 'Error'];
        }
    }

    /**
     * @throws Exception
     * @throws ReflectionException
     * @throws Throwable
     * @throws \Kohana\Exception
     */
    public function action_docs()
    {
        $module = $this->request->param('module');
        $page = $this->request->param('page');

        // Trim trailing slash
        $page = rtrim($page, '/');

        // If no module provided in the URL, show the user guide index page, which lists the modules.
        if (!$module) {
            $this->index();
            return;
        }

        // If this module's user guide pages are disabled, show the error page
        if (!Kohana::$config->load('userguide.modules.' . $module . '.enabled')) {
            $this->error("That module doesn't exist, or has user guide pages disabled.");
            return;
        }

        // Prevent "guide/module" and "guide/module/index" from having duplicate content
        if ($page === 'index') {
            $this->error('User Guide page not found');
            return;
        }

        // If a module is set, but no page was provided in the URL, show the index page
        if (!$page) {
            $page = 'index';
        }

        // Find the Markdown file for this page
        $file = $this->file($module . '/' . $page);

        // If it's not found, show the error page
        if (!$file) {
            $this->error('User Guide page not found');
            return;
        }

        // Namespace the Markdown parser
        Markdown::$base_url = URL::site($this->guide->uri()) . '/' . $module . '/';
        Markdown::$image_url = URL::site($this->media->uri()) . '/' . $module . '/';

        // Set the page title
        $this->template->title = $page === 'index' ? Kohana::$config->load('userguide.modules.' . $module . '.name') : $this->title($page);

        // Parse the page contents into the template
        Markdown::$show_toc = true;
        $this->template->content = Markdown::markdown(file_get_contents($file));
        Markdown::$show_toc = false;

        // Attach this module's menu to the template
        $this->template->menu = Markdown::markdown($this->_get_all_menu_markdown());

        // Bind the copyright
        $this->template->copyright = Kohana::$config->load('userguide.modules.' . $module . '.copyright');

        // Add the breadcrumb trail
        $breadcrumb = [];
        $breadcrumb[$this->guide->uri()] = 'User Guide';
        $breadcrumb[$this->guide->uri(['module' => $module])] = Kohana::$config->load('userguide.modules.' . $module . '.name');

        // TODO try and get parent category names (from menu). Regex magic or JavaScript dom stuff perhaps?
        // Only add the current page title to breadcrumbs if it isn't the index, otherwise we get repeats.
        if ($page !== 'index') {
            $breadcrumb[] = $this->template->title;
        }

        // Bind the breadcrumb
        $this->template->bind('breadcrumb', $breadcrumb);
    }

    /**
     * @throws Throwable
     * @throws \Kohana\Exception
     * @throws Exception
     * @throws Redirect
     * @throws ReflectionException
     */
    public function action_api()
    {
        // Get the class from the request; the slash convention is accepted too.
        $class = str_replace('/', '\\', (string) $this->request->param('class'));

        // If no class was passed to the URL, display the API index page
        if (!$class) {
            $this->template->title = 'Table of Contents';

            $this->template->content = View::factory('userguide/api/toc')
                ->set('classes', Kodoc::class_methods())
                ->set('route', $this->request->route());
        } else {
            // Stub anything that cannot be loaded before reflecting the class.
            Kodoc::reflect($class);

            // Create the Kodoc\ClassDoc version of this class.
            $_class = ClassDoc::factory($class);

            // If the class requested and the actual class name are different
            // (different case, orm vs ORM, auth vs Auth) redirect
            if ($_class->class->name !== $class) {
                $this->redirect($this->request->route()->uri(['class' => $_class->class->name]));
            }

            // If this class's immediate parent is Kodoc\Missing, then it should 404.
            if ($_class->class->getParentClass() && $_class->class->getParentClass()->name === 'Kohana\Kodoc\Missing') {
                $this->error('That class was not found. Check your URL and make sure that the module with that class is enabled.');
                return;
            }

            // If this classes package has been disabled via the config, 404
            if (!Kodoc::show_class($_class)) {
                $this->error('That class is in package that is hidden. Check the <code>api_packages</code> config setting.');
                return;
            }

            // Everything is fine, display the class.
            $this->template->title = $class;

            $this->template->content = View::factory('userguide/api/class')
                ->set('doc', $_class)
                ->set('route', $this->request->route());
        }

        // Attach the menu to the template
        $this->template->menu = Kodoc::menu();

        // Add the breadcrumb
        $breadcrumb = [];
        $breadcrumb[$this->guide->uri(['page' => null])] = 'User Guide';
        $breadcrumb[$this->request->route()->uri()] = 'API Browser';
        $breadcrumb[] = $this->template->title;

        // Bind the breadcrumb
        $this->template->bind('breadcrumb', $breadcrumb);
    }

    /**
     * @throws \Kohana\Request\Exception
     * @throws \Kohana\Exception
     */
    public function action_media()
    {
        // Get the file path from the request
        $file = $this->request->param('file');

        // Find the file extension
        $ext = pathinfo($file, PATHINFO_EXTENSION);

        // Remove the extension from the filename
        $file = substr($file, 0, -(strlen($ext) + 1));

        if ($file = Kohana::find_file('media/guide', $file, $ext)) {
            // Check if the browser sent an "if-none-match: <etag>" header, and tell if the file hasn't changed
            $this->check_cache(sha1($this->request->uri()) . filemtime($file));

            // Send the file content as the response
            $this->response->body(file_get_contents($file));

            // Set the proper headers to allow caching
            $this->response->headers('content-type', File::mime_by_ext($ext));
            $this->response->headers('last-modified', date('r', filemtime($file)));
        } else {
            // Return a 404 status
            $this->response->status(404);
        }
    }

    /**
     * @throws Exception
     * @throws \Kohana\Exception
     */
    public function after()
    {
        if ($this->auto_render) {
            // Get the media route
            $media = Route::get('docs/media');

            // Add styles
            $this->template->styles = [
                $media->uri(['file' => 'css/print.css']) => 'print',
                $media->uri(['file' => 'css/screen.css']) => 'screen',
                $media->uri(['file' => 'css/kodoc.css']) => 'screen',
                $media->uri(['file' => 'css/shCore.css']) => 'screen',
                $media->uri(['file' => 'css/shThemeKodoc.css']) => 'screen',
            ];

            // Add scripts
            $this->template->scripts = [
                $media->uri(['file' => 'js/jquery.min.js']),
                $media->uri(['file' => 'js/kodoc.js']),
                // Syntax Highlighter
                $media->uri(['file' => 'js/shCore.js']),
                $media->uri(['file' => 'js/shBrushPhp.js']),
            ];

            // Add languages
            $this->template->translations = Kohana::message('userguide', 'translations');
        }

        parent::after();
    }

    /**
     * Locates the appropriate Markdown file for a given guide page. Page URLS
     * can be specified in one of three forms:
     *
     *  * userguide/adding
     *  * userguide/adding.md
     *  * userguide/adding.markdown
     *
     * In every case, the user guide will search the cascading file system paths
     * for the file guide/userguide/adding.md.
     *
     * @param string $page The relative URL of the guide page
     * @return string
     */
    public function file(string $page): string
    {

        // Strip optional .md or .markdown suffix from the passed filename
        $info = pathinfo($page);
        if (isset($info['extension']) && (($info['extension'] === 'md') || ($info['extension'] === 'markdown'))) {
            $page = $info['dirname'] . DIRECTORY_SEPARATOR . $info['filename'];
        }
        return Kohana::find_file('guide', $page, 'md');
    }

    public function section($page): string
    {
        $markdown = $this->_get_all_menu_markdown();

        if (preg_match('~\*{2}(.+?)\*{2}[^*]+\[[^\]]+\]\(' . preg_quote($page) . '\)~mu', $markdown, $matches)) {
            return $matches[1];
        }

        return $page;
    }

    public function title($page): string
    {
        $markdown = $this->_get_all_menu_markdown();

        if (preg_match('~\[([^\]]+)\]\(' . preg_quote($page) . '\)~mu', $markdown, $matches)) {
            // Found a title for this link
            return $matches[1];
        }

        return $page;
    }

    protected function _get_all_menu_markdown(): string
    {
        // Only do this once per request...
        static $markdown = '';

        if (empty($markdown)) {
            // Get menu items
            $file = $this->file($this->request->param('module') . '/menu');

            if ($file && ($text = file_get_contents($file))) {
                // Add spans around non-link categories. This is a terrible hack.
                $text = preg_replace('/^(\s*[\-\*\+]\s*)([^\[\]]+)$/m', '$1<span>$2</span>', $text);
                $markdown .= $text;
            }
        }

        return $markdown;
    }

    /**
     * Get the list of modules from the config, and reverses it, so it displays in the order the modules are added, but
     * move Kohana to the top.
     *
     * @throws \Kohana\Exception
     */
    protected function _modules()
    {
        $modules = array_reverse(Kohana::$config->load('userguide.modules'));

        if (isset($modules['kohana'])) {
            $kohana = $modules['kohana'];
            unset($modules['kohana']);
            $modules = array_merge(['kohana' => $kohana], $modules);
        }

        // Remove modules that have been disabled via config
        foreach ($modules as $key => $value) {
            if (!Kohana::$config->load('userguide.modules.' . $key . '.enabled')) {
                unset($modules[$key]);
            }
        }

        return $modules;
    }

}

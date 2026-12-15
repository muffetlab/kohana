<?php

namespace Kohana\Unittest;

/**
 * PHPUnit testsuite for kohana application
 *
 * @package    Kohana/UnitTest
 * @author     Kohana Team
 * @author     BRMatt <matthew@sigswitch.com>
 * @author	   Paul Banks
 * @copyright  (c) 2008-2009 Kohana Team
 * @license    https://kohana.top/license
 */
class Tests
{
    static protected $cache = [];

    /**
     * Loads test files if they cannot be found by kohana
     * @param string $class
     */
    static function autoload(string $class)
    {
        $file = str_replace('_', '/', $class);

        if ($file = \Kohana\Kohana::find_file('tests', $file)) {
            require_once $file;
        }
    }

    /**
     * Configures the environment for testing
     *
     * Does the following:
     *
     * * Loads the phpunit framework (for the web ui)
     * * Restores exception phpunit error handlers (for cli)
     * * Registers an autoloader to load test files
     */
    static public function configure_environment()
    {
        restore_exception_handler();
        restore_error_handler();

        spl_autoload_register(['\Kohana\Unittest\Tests', 'autoload']);

        Tests::$cache = ($cache = \Kohana\Kohana::cache('unittest_whitelist_cache')) === null ? [] : $cache;
    }

    /**
     * Creates the test suite for kohana
     *
     * @return Unittest_TestSuite
     * @throws Kohana_Exception
     */
    static function suite()
    {
        static $suite = null;

        if ($suite instanceof \PHPUnit\Framework\TestSuite) {
            return $suite;
        }

        Tests::configure_environment();

        $suite = new TestSuite;

        // Load the whitelist and blacklist for code coverage
        $config = \Kohana\Kohana::$config->load('unittest');

        if ($config->use_whitelist) {
            Tests::whitelist(null, $suite);
        }

        if (count($config['blacklist'])) {
            Tests::blacklist($config->blacklist, $suite);
        }

        // Add tests
        $files = \Kohana\Kohana::list_files('tests');
        self::addTests($suite, $files);

        return $suite;
    }

    /**
     * Add files to test suite $suite
     *
     * Uses recursion to scan subdirectories
     *
     * @param Unittest_TestSuite  $suite   The test suite to add to
     * @param array                        $files   Array of files to test
     */
    static function addTests(TestSuite $suite, array $files)
    {

        foreach ($files as $path => $file) {
            if (is_array($file)) {
                if ($path !== 'tests' . DIRECTORY_SEPARATOR . 'test_data') {
                    self::addTests($suite, $file);
                }
            } else {
                // Make sure we only include php files
                if (is_file($file) && substr($file, -4) === '.php') {
                    // The default PHPUnit TestCase extension
                    if (!strpos($file, 'TestCase.php')) {
                        $suite->addTestFile($file);
                    } else {
                        require_once($file);
                    }

                    $suite->addFileToBlacklist($file);
                }
            }
        }
    }

    /**
     * Blacklist a set of files in PHPUnit code coverage
     *
     * @param array $blacklist_items A set of files to blacklist
     * @param Unittest_TestSuite|null $suite The test suite
     */
    static public function blacklist(array $blacklist_items, TestSuite $suite = null)
    {
        foreach ($blacklist_items as $item) {
            if (is_dir($item)) {
                $suite->addDirectoryToBlacklist($item);
            } else {
                $suite->addFileToBlacklist($item);
            }
        }
    }

    /**
     * Sets the whitelist
     *
     * If no directories are provided then the function will load the whitelist
     * set in the config file
     *
     * @param array|null $directories Optional directories to whitelist
     * @param Unittest_TestSuite|null $suite Suite to load the whitelist into
     */
    static public function whitelist(array $directories = null, TestSuite $suite = null)
    {
        if (empty($directories)) {
            $directories = self::get_config_whitelist();
        }

        if (count($directories)) {
            foreach ($directories as &$directory) {
                $directory = realpath($directory) . DIRECTORY_SEPARATOR;
            }
            unset($directory);

            // Only whitelist the "top" files in the PSR-4 roots
            self::set_whitelist(\Kohana\Kohana::psr4Files(), $suite, $directories);
        }
    }

    /**
     * Works out the whitelist from the config
     * Used only on the CLI
     *
     * @returns array Array of directories to whitelist
     */
    static protected function get_config_whitelist()
    {
        $config = \Kohana\Kohana::$config->load('unittest');
        $directories = [];

        if ($config->whitelist['app']) {
            $directories['k_app'] = APPPATH;
        }

        if ($modules = $config->whitelist['modules']) {
            $k_modules = \Kohana\Kohana::modules();

            // Have to do this because kohana merges config...
            // If you want to include all modules & override defaults then true must be the first
            // value in the modules array of your app/config/unittest file
            if (array_search(true, $modules, true) === count($modules) - 1) {
                $modules = $k_modules;
            } elseif (!in_array(false, $modules, true)) {
                $modules = array_intersect_key($k_modules, array_combine($modules, $modules));
            } else {
                // modules are disabled
                $modules = [];
            }

            $directories += $modules;
        }

        if ($config->whitelist['system']) {
            $directories['k_sys'] = SYSPATH;
        }

        return $directories;
    }

    /**
     * Whitelists the PHP files registered for the PSR-4 roots.
     *
     * @param array $files [class => file] map
     * @param Unittest_TestSuite|null $suite Suite to load the whitelist into
     * @param array|null $directories Optional directories to restrict the whitelist to
     */
    static protected function set_whitelist(array $files, TestSuite $suite = null, array $directories = null)
    {
        foreach ($files as $class => $file) {
            if ($directories !== null) {
                $inScope = false;

                foreach ($directories as $directory) {
                    if (strpos($file, $directory) === 0) {
                        $inScope = true;
                        break;
                    }
                }

                if (!$inScope) {
                    continue;
                }
            }

            if (!isset(Tests::$cache[$file])) {
                // The theory is that if this file is the one Composer resolves for the class then it's safe to
                // whitelist.
                $cascading_file = \Kohana\Kohana::$loader->findFile($class);
                Tests::$cache[$file] = $cascading_file !== false && realpath($cascading_file) === $file;
            }

            if (Tests::$cache[$file]) {
                if (isset($suite)) {
                    $suite->addFileToWhitelist($file);
                } else {
                    \PHPUnit_Util_Filter::addFileToWhitelist($file);
                }
            }
        }
    }

}

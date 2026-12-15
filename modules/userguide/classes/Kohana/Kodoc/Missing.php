<?php

namespace Kohana\Kodoc;

/**
 * Parent for classes that cannot be loaded while the API browser reflects them. Classes missing a parent will extend
 * this class and get a warning in the API browser.
 *
 * @package    Kohana/Userguide
 * @category   Base
 * @author     Kohana Team
 * @copyright  (c) 2008-2013 Kohana Team
 * @license    https://kohana.top/license
 * @since      3.0.7
 */
abstract class Missing
{
    /**
     * Declares a stub for a class that cannot be found.
     *
     *     Missing::create_class('Kohana\Uninstalled\Thing');
     *
     * [!!] All classes created will extend [\Kohana\Kodoc\Missing].
     *
     * @param string $class Fully qualified class name
     * @return bool Whether a stub was created
     * @since   3.0.7
     */
    public static function create_class(string $class): bool
    {
        $class = ltrim($class, '\\');

        if ($class === '' || class_exists($class, false) || interface_exists($class, false)
            || !preg_match('~^[A-Za-z_\x7f-\xff][A-Za-z0-9_\\\\\x7f-\xff]*$~', $class)) {
            return false;
        }

        $separator = strrpos($class, '\\');
        $namespace = $separator === false ? '' : substr($class, 0, $separator);
        $short = $separator === false ? $class : substr($class, $separator + 1);

        $declaration = 'class ' . $short . ' extends \\Kohana\\Kodoc\\Missing {}';

        eval($namespace === '' ? $declaration : 'namespace ' . $namespace . '; ' . $declaration);

        return true;
    }

}

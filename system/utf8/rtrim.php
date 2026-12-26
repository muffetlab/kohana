<?php

use Kohana\UTF8;

/**
 * \Kohana\UTF8::rtrim
 *
 * @package    Kohana
 * @author     Kohana Team
 * @copyright  (c) 2007-2012 Kohana Team
 * @copyright  (c) 2005 Harry Fuecks
 * @license    https://www.gnu.org/licenses/old-licenses/lgpl-2.1.txt
 */
function _rtrim($str, $characters = null)
{
    if ($characters === null)
        return rtrim($str);

    if (UTF8::is_ascii($characters))
        return rtrim($str, $characters);

    $characters = preg_replace('#[-\[\]:\\\\^/]#', '\\\\$0', $characters);

    return preg_replace('/[' . $characters . ']++$/uD', '', $str);
}

<?php

use Kohana\UTF8;

/**
 * \Kohana\UTF8::ltrim
 *
 * @package    Kohana
 * @author     Kohana Team
 * @copyright  (c) 2007-2012 Kohana Team
 * @copyright  (c) 2005 Harry Fuecks
 * @license    https://www.gnu.org/licenses/old-licenses/lgpl-2.1.txt
 */
function _ltrim($str, $characters = null)
{
    if ($characters === null)
        return ltrim($str);

    if (UTF8::is_ascii($characters))
        return ltrim($str, $characters);

    $characters = preg_replace('#[-\[\]:\\\\^/]#', '\\\\$0', $characters);

    return preg_replace('/^[' . $characters . ']+/u', '', $str);
}

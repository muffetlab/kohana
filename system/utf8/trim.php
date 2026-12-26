<?php

use Kohana\UTF8;

/**
 * \Kohana\UTF8::trim
 *
 * @package    Kohana
 * @author     Kohana Team
 * @copyright  (c) 2007-2012 Kohana Team
 * @copyright  (c) 2005 Harry Fuecks
 * @license    https://www.gnu.org/licenses/old-licenses/lgpl-2.1.txt
 */
function _trim($str, $characters = null): string
{
    if ($characters === null)
        return trim($str);

    return UTF8::ltrim(UTF8::rtrim($str, $characters), $characters);
}

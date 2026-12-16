<?php

/**
 * \Kohana\UTF8::ucfirst
 *
 * @package    Kohana
 * @author     Kohana Team
 * @copyright  (c) 2007-2012 Kohana Team
 * @copyright  (c) 2005 Harry Fuecks
 * @license    https://www.gnu.org/licenses/old-licenses/lgpl-2.1.txt
 */
function _ucfirst($str): string
{
    if (\Kohana\UTF8::is_ascii($str))
        return ucfirst($str);

    preg_match('/^(.?)(.*)$/us', $str, $matches);
    return \Kohana\UTF8::strtoupper($matches[1]) . $matches[2];
}

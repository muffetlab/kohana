<?php

namespace Kohana\Minion;

use Kohana\Exception as KohanaException;
use Throwable;

/**
 * Minion exception
 *
 * @package    Kohana
 * @category   Minion
 * @author     Kohana Team
 * @copyright  (c) 2009-2011 Kohana Team
 * @license    https://kohana.top/license
 */
class Exception extends \Kohana\Exception
{
    /**
     * Inline exception handler, displays the error message, source of the
     * exception, and the stack trace of the error.
     *
     * Should this display a stack trace? It's useful.
     *
     * @param Throwable $e
     * @return  void
     * @uses    KohanaException::text
     */
    public static function handler(\Throwable $e)
    {
        try {
            // Log the exception
            \Kohana\Exception::log($e);

            if ($e instanceof \Kohana\Minion\Exception) {
                echo $e->format_for_cli();
            } else {
                echo \Kohana\Exception::text($e);
            }

            $exit_code = $e->getCode();

            // Never exit "0" after an exception.
            if ($exit_code === 0) {
                $exit_code = 1;
            }

            exit($exit_code);
        } catch (\Exception $e) {
            // Clean the output buffer if one exists
            ob_get_level() and ob_clean();

            // Display the exception text
            echo \Kohana\Exception::text($e), "\n";

            // Exit with an error status
            exit(1);
        }
    }

    public function format_for_cli(): string
    {
        return \Kohana\Exception::text($this);
    }

}

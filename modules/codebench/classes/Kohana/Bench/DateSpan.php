<?php

namespace Kohana\Bench;

/**
 * @package    Kohana/Codebench
 * @category   Tests
 * @author     Woody Gilk <woody.gilk@kohanaphp.com>
 */
class DateSpan extends \Kohana\Codebench
{
    public $description = 'Optimization for <code>Date::span()</code>.';
    public $loops = 1000;
    public $subjects = [];

    public function __construct()
    {
        parent::__construct();

        $this->subjects = [
            time(),
            time() - \Kohana\Date::MONTH,
            time() - \Kohana\Date::YEAR,
            time() - \Kohana\Date::YEAR * 10,
        ];
    }

    // Original method
    public static function bench_span_original($remote, $local = null, $output = 'years,months,weeks,days,hours,minutes,seconds')
    {
        // Array with the output formats
        $output = preg_split('/[^a-z]+/', strtolower((string) $output));

        // Invalid output
        if (empty($output))
            return false;

        // Make the output values into keys
        extract(array_flip($output), EXTR_SKIP);

        if ($local === null) {
            // Calculate the span from the current time
            $local = time();
        }

        // Calculate timespan (seconds)
        $timespan = abs($remote - $local);

        if (isset($years)) {
            $timespan -= \Kohana\Date::YEAR * ($years = (int) floor($timespan / \Kohana\Date::YEAR));
        }

        if (isset($months)) {
            $timespan -= \Kohana\Date::MONTH * ($months = (int) floor($timespan / \Kohana\Date::MONTH));
        }

        if (isset($weeks)) {
            $timespan -= \Kohana\Date::WEEK * ($weeks = (int) floor($timespan / \Kohana\Date::WEEK));
        }

        if (isset($days)) {
            $timespan -= \Kohana\Date::DAY * ($days = (int) floor($timespan / \Kohana\Date::DAY));
        }

        if (isset($hours)) {
            $timespan -= \Kohana\Date::HOUR * ($hours = (int) floor($timespan / \Kohana\Date::HOUR));
        }

        if (isset($minutes)) {
            $timespan -= \Kohana\Date::MINUTE * ($minutes = (int) floor($timespan / \Kohana\Date::MINUTE));
        }

        // Seconds ago, 1
        if (isset($seconds)) {
            $seconds = $timespan;
        }

        // Remove the variables that cannot be accessed
        unset($timespan, $remote, $local);

        // Deny access to these variables
        $deny = array_flip(['deny', 'key', 'difference', 'output']);

        // Return the difference
        $difference = [];
        foreach ($output as $key) {
            if (isset($$key) && !isset($deny[$key])) {
                // Add requested key to the output
                $difference[$key] = $$key;
            }
        }

        // Invalid output formats string
        if (empty($difference))
            return false;

        // If only one output format was asked, don't put it in an array
        if (count($difference) === 1)
            return current($difference);

        // Return array
        return $difference;
    }

    // Using an array for the output
    public static function bench_span_use_array($remote, $local = null, $output = 'years,months,weeks,days,hours,minutes,seconds')
    {
        // Array with the output formats
        $output = preg_split('/[^a-z]+/', strtolower((string) $output));

        // Invalid output
        if (empty($output))
            return false;

        // Convert the list of outputs to an associative array
        $output = array_combine($output, array_fill(0, count($output), 0));

        // Make the output values into keys
        extract(array_flip($output), EXTR_SKIP);

        if ($local === null) {
            // Calculate the span from the current time
            $local = time();
        }

        // Calculate timespan (seconds)
        $timespan = abs($remote - $local);

        if (isset($output['years'])) {
            $timespan -= \Kohana\Date::YEAR * ($output['years'] = (int) floor($timespan / \Kohana\Date::YEAR));
        }

        if (isset($output['months'])) {
            $timespan -= \Kohana\Date::MONTH * ($output['months'] = (int) floor($timespan / \Kohana\Date::MONTH));
        }

        if (isset($output['weeks'])) {
            $timespan -= \Kohana\Date::WEEK * ($output['weeks'] = (int) floor($timespan / \Kohana\Date::WEEK));
        }

        if (isset($output['days'])) {
            $timespan -= \Kohana\Date::DAY * ($output['days'] = (int) floor($timespan / \Kohana\Date::DAY));
        }

        if (isset($output['hours'])) {
            $timespan -= \Kohana\Date::HOUR * ($output['hours'] = (int) floor($timespan / \Kohana\Date::HOUR));
        }

        if (isset($output['minutes'])) {
            $timespan -= \Kohana\Date::MINUTE * ($output['minutes'] = (int) floor($timespan / \Kohana\Date::MINUTE));
        }

        // Seconds ago, 1
        if (isset($output['seconds'])) {
            $output['seconds'] = $timespan;
        }

        if (count($output) === 1) {
            // Only a single output was requested, return it
            return array_pop($output);
        }

        // Return array
        return $output;
    }

}

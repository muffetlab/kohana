<?php

namespace Kohana\Unittest;

use PHPUnit\Framework\TestResult;

/**
 * A version of the stock PHPUnit testsuite that supports whitelisting and blacklisting for code coverage filter.
 *
 * @package    Kohana/UnitTest
 * @category   Base
 */
class TestSuite extends \PHPUnit\Framework\TestSuite
{
    /**
     * Holds the details of files that should be white and blacklisted for code coverage.
     *
     * Whitelist entries must be applied before blacklist entries: PHPUnit 9's Filter::excludeFile() only removes files
     * already present in the set.
     *
     * @var array
     */
    protected $_filter_calls = [
        'addFileToWhitelist' => [],
        'addFileToBlacklist' => [],
        'addDirectoryToBlacklist' => []
    ];

    /**
     * Maps the queued calls above to the SebastianBergmann\CodeCoverage\Filter API used by PHPUnit 9.
     *
     * @var array
     */
    protected $filterMethodMap = [
        'addFileToBlacklist' => 'excludeFile',
        'addDirectoryToBlacklist' => 'excludeDirectory',
        'addFileToWhitelist' => 'includeFile'
    ];

    /**
     * Runs the tests and collects their result in a TestResult.
     *
     * @param TestResult|null $result
     * @return TestResult
     */
    public function run(TestResult $result = null): TestResult
    {
        // Get the code coverage filter from the suite's result object
        $coverage = $result->getCodeCoverage();

        if ($coverage) {
            $coverage_filter = $coverage->filter();

            // Apply the whitelist and blacklist entries through the PHPUnit 9 filter API
            foreach ($this->_filter_calls as $method => $args) {
                $filterMethod = $this->filterMethodMap[$method];
                foreach ($args as $arg) {
                    $coverage_filter->$filterMethod($arg);
                }
            }
        }

        return parent::run($result);
    }

    /**
     * Queues a file to be added to the code coverage blacklist when the suite runs
     * @param string $file
     */
    public function addFileToBlacklist(string $file)
    {
        $this->_filter_calls['addFileToBlacklist'][] = $file;
    }

    /**
     * Queues a directory to be added to the code coverage blacklist when the suite runs
     * @param string $dir
     */
    public function addDirectoryToBlacklist(string $dir)
    {
        $this->_filter_calls['addDirectoryToBlacklist'][] = $dir;
    }

    /**
     * Queues a file to be added to the code coverage whitelist when the suite runs
     * @param string $file
     */
    public function addFileToWhitelist(string $file)
    {
        $this->_filter_calls['addFileToWhitelist'][] = $file;
    }

}

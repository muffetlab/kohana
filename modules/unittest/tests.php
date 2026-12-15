<?php

if (!class_exists(\Kohana\Kohana::class)) {
    die('Please include the kohana bootstrap file (see README.markdown)');
}

if (class_exists(\Kohana\Unittest\Tests::class)) {
    // PHPUnit requires a test suite class to be in this file,
    // so we create a faux one that uses the kohana base
    class TestSuite extends \Kohana\Unittest\Tests
    {
    }

} else {
    die('Could not include the test suite');
}

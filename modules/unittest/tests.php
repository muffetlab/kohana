<?php

use Kohana\Kohana;
use Kohana\Unittest\Tests;

if (!class_exists(Kohana::class)) {
    die('Please include the kohana bootstrap file (see README.markdown)');
}

if (!class_exists(Tests::class)) {
    die('Could not include the test suite');
}

// PHPUnit requires the suite class to be declared while loading this file.
require_once __DIR__ . '/classes/Unittest/TestSuite.php';

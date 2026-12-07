<?php

declare(strict_types=1);

const EXIT_SUCCESS = 0;
const EXIT_TEST_FAILURE = 1;
const EXIT_SETUP_FAILURE = 2;

if (PHP_SAPI !== "cli") {
    fwrite(STDERR, "Tests must be run from the command line.\n");
    exit(EXIT_SETUP_FAILURE);
}

$projectRoot = __DIR__;
$autoloadPath = $projectRoot.DIRECTORY_SEPARATOR."vendor".DIRECTORY_SEPARATOR."autoload.php";
$configurationPath = $projectRoot.DIRECTORY_SEPARATOR."unit-tests.xml";
$receiverPath = $projectRoot.DIRECTORY_SEPARATOR."receiver.php";
$runtimeDirectory = "";
$serverProcess = null;
$serverPipes = [];
$exitCode = EXIT_SETUP_FAILURE;

if (!is_readable($autoloadPath)) {
    fwrite(STDERR, "Install test dependencies with Composer first.\n");
    exit(EXIT_SETUP_FAILURE);
}

require_once __DIR__."/tests_dependencies/TestServer.php";
require_once __DIR__."/tests_dependencies/TestCertificates.php";
require_once __DIR__."/tests_dependencies/TestSuite.php";

$suite = new TestSuite($autoloadPath, $configurationPath, $receiverPath, $projectRoot, $argv);
exit($suite->getExitCode());

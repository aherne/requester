<?php

declare(strict_types=1);

use Test\Lucinda\URL\Support\TestSuite;

$exitSetupFailure = 2;

if (PHP_SAPI !== "cli") {
    fwrite(STDERR, "Tests must be run from the command line.\n");
    exit($exitSetupFailure);
}

$projectRoot = __DIR__;
$autoloadFolder = __DIR__;
while (!is_file($autoloadFolder . '/vendor/autoload.php')) {
    $parentFolder = dirname($autoloadFolder);
    if ($parentFolder === $autoloadFolder) {
        fwrite(STDERR, "Install test dependencies with Composer first.\n");
        exit(2);
    }
    $autoloadFolder = $parentFolder;
}
$autoloadPath = $autoloadFolder . '/vendor/autoload.php';
$configurationPath = $projectRoot . DIRECTORY_SEPARATOR
    . "tests_config/unit-tests.xml";
$receiverPath = $projectRoot . DIRECTORY_SEPARATOR
    . "tests_support/receiver.php";
$runtimeDirectory = "";
$serverProcess = null;
$serverPipes = [];
$exitCode = $exitSetupFailure;

if (!is_readable($autoloadPath)) {
    fwrite(STDERR, "Install test dependencies with Composer first.\n");
    exit($exitSetupFailure);
}

require_once __DIR__ . '/tests_support/TestServer.php';
require_once __DIR__ . '/tests_support/TestCertificates.php';
require_once __DIR__ . '/tests_support/TestSuite.php';

$suite = new TestSuite(
    $autoloadPath,
    $configurationPath,
    $receiverPath,
    $projectRoot,
    $argv
);
exit($suite->getExitCode());

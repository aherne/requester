<?php

use Lucinda\UnitTest\FixtureException;
use Lucinda\UnitTest\Configuration;
use Lucinda\UnitTest\Runner;

class TestSuite
{
    private int $exitCode = EXIT_SUCCESS;

    public function __construct(
        string $autoloadPath,
        string $configurationPath,
        string $receiverPath,
        string $projectRoot,
        array $argv
        )
    {
        $runtimeDirectory = "";
        $serverProcess = null;
        $serverPipes = [];
        $testServer = new TestServer();
        try {
            if (is_readable($autoloadPath)) {
                require $autoloadPath;
            }
            $testServer->assertPrerequisites(
                $autoloadPath, $configurationPath, $receiverPath
            );
            require_once __DIR__."/TestConsoleController.php";

            $arguments = $testServer->parseArguments($argv);
            if ($arguments["help"]) {
                $this->printUsage();
                return;
            }

            chdir($projectRoot);
            $runtimeDirectory = $testServer->createRuntimeDirectory();
            $this->copyReceiver($receiverPath, $runtimeDirectory);
            $certificates = (new TestCertificates())->generate($runtimeDirectory);

            $host = "127.0.0.1";
            $port = $testServer->findAvailablePort($host);
            [$serverProcess, $serverPipes] = $testServer->startServer($host, $port, $runtimeDirectory);

            $receiverHttp = "http://".$host.":".$port."/receiver.php";
            $testServer->waitForServer($receiverHttp, $serverProcess, $serverPipes);

            define("RECEIVER_HTTP", $receiverHttp);
            define("RECEIVER_FOLDER", $runtimeDirectory);
            define("TEST_CA_CERTIFICATE", $certificates["ca"]);
            define("TEST_CLIENT_CERTIFICATE", $certificates["certificate"]);
            define("TEST_CLIENT_PRIVATE_KEY", $certificates["private_key"]);
            define("TEST_CLIENT_PRIVATE_KEY_PASSWORD", $certificates["private_key_password"]);
            define(
                "RECEIVER_HTTPS",
                $this->getEnvironmentValue(
                    "REQUESTER_TEST_HTTPS_URL",
                    "https://www.lucinda-framework.com/public/receiver.php"
                )
            );

            $configuration = new Configuration($configurationPath, "local");
            $runner = new Runner($configuration, $arguments["class"]);
            $this->exitCode = $this->printResults($runner->getResults());
        } catch (Throwable $throwable) {
            fwrite(STDERR, "Test setup failed: ".$throwable->getMessage().PHP_EOL);
            $this->exitCode = EXIT_SETUP_FAILURE;
        } finally {
            $testServer->stopServer($serverProcess, $serverPipes);
            $testServer->removeRuntimeDirectory($runtimeDirectory);
        }
    }

    private function printUsage(): void
    {
        echo <<<'USAGE'
    Usage: php test.php [options]

    Options:
    --class=CLASS  Run one fully qualified test class (slashes are accepted)
    -h, --help     Show this help

    Environment:
    REQUESTER_TEST_HTTPS_URL  Override the HTTPS receiver URL
    OPENSSL_BINARY            Override the OpenSSL executable

    USAGE;
    }

    /**
     * @param UnitTest[] $results
     */
    private function printResults(array $results): int
    {
        (new TestConsoleController())->display($results);

        foreach ($results as $unitTest) {
            if ($unitTest->result === null || !$unitTest->result->hasPassed()) {
                return EXIT_TEST_FAILURE;
            }
        }

        return $results === [] ? EXIT_TEST_FAILURE : EXIT_SUCCESS;
    }

    private function copyReceiver(string $sourcePath, string $runtimeDirectory): void
    {
        $destinationPath = $runtimeDirectory.DIRECTORY_SEPARATOR."receiver.php";
        if (!copy($sourcePath, $destinationPath)) {
            throw new FixtureException("Unable to copy receiver fixture to: ".$destinationPath);
        }
    }

    private function getEnvironmentValue(string $name, string $default): string
    {
        $value = getenv($name);
        return $value === false || trim($value) === "" ? $default : trim($value);
    }

    public function getExitCode(): int
    {
        return $this->exitCode;
    }
}

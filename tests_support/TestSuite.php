<?php

namespace Test\Lucinda\URL\Support;

use Throwable;
use Lucinda\UnitTest\Exceptions\FixtureException;
use Lucinda\UnitTest\Configuration;
use Lucinda\UnitTest\Runner;

/**
 * Coordinates requester fixtures and displays their assertion results
 */
class TestSuite
{
    /** Successful execution of every selected assertion */
    private const EXIT_SUCCESS = 0;

    /** At least one selected assertion failed */
    private const EXIT_TEST_FAILURE = 1;

    /** Fixture or runner initialization failed */
    private const EXIT_SETUP_FAILURE = 2;

    /**
     * Process exit status associated with the console response
     */
    private int $exitCode = self::EXIT_SUCCESS;

    /**
     * Initializes the test suite fixture and its retained inputs
     *
     * @param string $autoloadPath Autoloader path loaded by the isolated
     * request receiver
     * @param string $configurationPath Unit-test XML configuration path
     * @param string $receiverPath PHP receiver script copied into the private
     * HTTP test directory
     * @param string $projectRoot Project directory supplying the requester test
     * receiver
     * @param array $argv Simulated command-line arguments used to construct the
     * request
     */
    public function __construct(
        string $autoloadPath,
        string $configurationPath,
        string $receiverPath,
        string $projectRoot,
        array $argv
    ) {
        $runtimeDirectory = "";
        $serverProcess = null;
        $serverPipes = [];
        $testServer = new TestServer();
        try {
            if (is_readable($autoloadPath)) {
                require $autoloadPath;
            }
            $testServer->assertPrerequisites(
                $autoloadPath,
                $configurationPath,
                $receiverPath
            );
            require_once __DIR__ . '/TestConsoleController.php';

            $arguments = $testServer->parseArguments($argv);
            if ($arguments["help"]) {
                $this->printUsage();
                return;
            }

            chdir($projectRoot);
            $runtimeDirectory = $testServer->createRuntimeDirectory();
            $this->copyReceiver($receiverPath, $runtimeDirectory);
            $certificates = (new TestCertificates())->generate(
                $runtimeDirectory
            );

            $host = "127.0.0.1";
            $port = $testServer->findAvailablePort($host);
            [
                $serverProcess,
                $serverPipes
            ] = $testServer->startServer($host, $port, $runtimeDirectory);

            $receiverHttp = "http://" . $host . ":" . $port . "/receiver.php";
            $testServer->waitForServer(
                $receiverHttp,
                $serverProcess,
                $serverPipes
            );

            define("RECEIVER_HTTP", $receiverHttp);
            define("RECEIVER_FOLDER", $runtimeDirectory);
            define("TEST_CA_CERTIFICATE", $certificates["ca"]);
            define("TEST_CLIENT_CERTIFICATE", $certificates["certificate"]);
            define("TEST_CLIENT_PRIVATE_KEY", $certificates["private_key"]);
            define(
                "TEST_CLIENT_PRIVATE_KEY_PASSWORD",
                $certificates["private_key_password"]
            );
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
            fwrite(
                STDERR,
                "Test setup failed: " . $throwable->getMessage() . PHP_EOL
            );
            $this->exitCode = self::EXIT_SETUP_FAILURE;
        } finally {
            $testServer->stopServer($serverProcess, $serverPipes);
            $testServer->removeRuntimeDirectory($runtimeDirectory);
        }
    }

    /**
     * Writes the requester test runner's supported command-line options
     *
     * @return void
     */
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
     * Displays assertion results and returns the runner's overall status
     *
     * @param UnitTest[] $results Assertions accumulated for the test scenario
     * @return int Resolved print results produced by this test suite
     */
    private function printResults(array $results): int
    {
        (new TestConsoleController())->display($results);

        foreach ($results as $unitTest) {
            if ($unitTest->result === null || !$unitTest->result->hasPassed()) {
                return self::EXIT_TEST_FAILURE;
            }
        }

        return $results === [] ? self::EXIT_TEST_FAILURE : self::EXIT_SUCCESS;
    }

    /**
     * Copies the controlled HTTP receiver into the private document root
     *
     * @param string $sourcePath Receiver source path copied into the isolated
     * HTTP test directory
     * @param string $runtimeDirectory Private directory owning generated
     * receiver and certificate files
     * @return void
     * @throws FixtureException If the isolated test fixture cannot be arranged
     * or completed
     */
    private function copyReceiver(
        string $sourcePath,
        string $runtimeDirectory
    ): void {
        $destinationPath = $runtimeDirectory . DIRECTORY_SEPARATOR
            . "receiver.php";
        if (!copy($sourcePath, $destinationPath)) {
            throw new FixtureException(
                "Unable to copy receiver fixture to: " . $destinationPath
            );
        }
    }

    /**
     * Returns the retained environment value
     *
     * @param string $name Name identifying the selected entry
     * @param string $default Fallback value used when the setting is
     * unavailable
     * @return string Environment name supplied to the isolated requester
     * fixture
     */
    private function getEnvironmentValue(string $name, string $default): string
    {
        $value = getenv($name);
        return $value === false || trim(
            $value
        ) === "" ? $default : trim($value);
    }

    /**
     * Returns the exit status retained by the console response or error handler
     *
     * @return int Process exit status associated with the console response
     */
    public function getExitCode(): int
    {
        return $this->exitCode;
    }
}

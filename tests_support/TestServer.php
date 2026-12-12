<?php

namespace Test\Lucinda\URL\Support;

use RecursiveIteratorIterator;
use RecursiveDirectoryIterator;
use FilesystemIterator;
use Lucinda\UnitTest\Exceptions\FixtureException;

/**
 * Owns the private HTTP process and temporary requester test directory
 */
class TestServer
{
    /**
     * Checks that the isolated requester fixture has its dependencies
     *
     * @param string $autoloadPath Autoloader path loaded by the isolated
     * request receiver
     * @param string $configurationPath Unit-test XML configuration path
     * @param string $receiverPath PHP receiver script copied into the private
     * HTTP test directory
     * @return void
     * @throws FixtureException If the isolated test fixture cannot be arranged
     * or completed
     */
    public function assertPrerequisites(
        string $autoloadPath,
        string $configurationPath,
        string $receiverPath
    ): void {
        if (!extension_loaded("curl")) {
            throw new FixtureException("The curl extension is required");
        }
        if (!extension_loaded("simplexml")) {
            throw new FixtureException("The SimpleXML extension is required");
        }
        if (!function_exists("proc_open")) {
            throw new FixtureException(
                "proc_open is required to launch the local test server"
            );
        }

        foreach (
            [$autoloadPath, $configurationPath, $receiverPath] as $requiredFile
        ) {
            if (!is_file($requiredFile) || !is_readable($requiredFile)) {
                throw new FixtureException(
                    "Required file is missing or unreadable: " . $requiredFile
                );
            }
        }
    }

    /**
     * Reads command-line settings for the isolated HTTP test process
     *
     * @return array{help: bool, class: ?string} Ordered values assembled by
     * this test server
     * @param array $arguments Command-line arguments used to configure the
     * isolated test server
     * @throws FixtureException If the isolated test fixture cannot be arranged
     * or completed
     */
    public function parseArguments(array $arguments): array
    {
        $result = ["help" => false, "class" => null];

        foreach (array_slice($arguments, 1) as $argument) {
            if ($argument === "--help" || $argument === "-h") {
                $result["help"] = true;
            } elseif (str_starts_with($argument, "--class=")) {
                $className = str_replace(
                    "/",
                    "\\",
                    trim(substr($argument, strlen("--class=")), "\\ ")
                );
                if ($className === "") {
                    throw new FixtureException(
                        "--class requires a fully qualified test class name"
                    );
                }
                $result["class"] = $className;
            } else {
                throw new FixtureException("Unknown argument: " . $argument);
            }
        }

        return $result;
    }

    /**
     * Creates the private directory owned by the HTTP test fixture
     *
     * @return string Resolved create runtime directory produced by this test
     * server
     * @throws FixtureException If the isolated test fixture cannot be arranged
     * or completed
     */
    public function createRuntimeDirectory(): string
    {
        $directory = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR
            . "lucinda-requester-" . getmypid() . "-" . bin2hex(
                random_bytes(4)
            );

        if (!mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new FixtureException(
                "Unable to create runtime directory: " . $directory
            );
        }

        return $directory;
    }

    /**
     * Selects a loopback port for the isolated HTTP test process
     *
     * @param string $host Server host name or address used for the connection
     * @return int Resolved find available port produced by this test server
     * @throws FixtureException If the isolated test fixture cannot be arranged
     * or completed
     */
    public function findAvailablePort(string $host): int
    {
        $errorCode = 0;
        $errorMessage = "";
        $socket = stream_socket_server(
            "tcp://" . $host . ":0",
            $errorCode,
            $errorMessage
        );
        if ($socket === false) {
            throw new FixtureException(
                "Unable to reserve a local port: " . $errorMessage,
                $errorCode
            );
        }

        $address = stream_socket_get_name($socket, false);
        fclose($socket);
        if (
            $address === false || !preg_match('/:(\d+)$/', $address, $matches)
        ) {
            throw new FixtureException(
                "Unable to determine the reserved local port"
            );
        }

        return (int) $matches[1];
    }

    /**
     * Starts the isolated PHP HTTP server with its private document root
     *
     * @return array{0: resource, 1: array<int, resource>} Ordered values
     * assembled by this test server
     * @param string $host Server host name or address used for the connection
     * @param int $port Port used to connect to the server
     * @param string $documentRoot Temporary document root served by the
     * isolated HTTP process
     * @throws FixtureException If the isolated test fixture cannot be arranged
     * or completed
     */
    public function startServer(
        string $host,
        int $port,
        string $documentRoot
    ): array {
        $descriptors = [
            0 => ["pipe", "r"],
            1 => ["pipe", "w"],
            2 => ["pipe", "w"]
        ];
        $command = [PHP_BINARY, "-S", $host . ":" . $port, "-t", $documentRoot];
        $pipes = [];
        $process = proc_open($command, $descriptors, $pipes, $documentRoot);
        if (!is_resource($process)) {
            throw new FixtureException(
                "Unable to launch the local test server"
            );
        }

        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        return [$process, $pipes];
    }

    /**
     * Waits for the owned HTTP process to accept loopback connections
     *
     * @param string $url Resource URL used for the outgoing request
     * @param resource $serverProcess Process handle owned by the isolated HTTP
     * test fixture
     * @param array<int, resource> $serverPipes Pipes owned by the isolated HTTP
     * test process
     * @throws FixtureException If the isolated test fixture cannot be arranged
     * or completed
     */
    public function waitForServer(
        string $url,
        $serverProcess,
        array $serverPipes
    ): void {
        $deadline = microtime(true) + 5;
        do {
            $status = proc_get_status($serverProcess);
            if (!$status["running"]) {
                throw new FixtureException(
                    "Local test server stopped unexpectedly"
                        . $this->getServerOutput(
                            $serverPipes
                        )
                );
            }

            $curl = curl_init($url);
            curl_setopt_array(
                $curl,
                [
                    CURLOPT_CONNECTTIMEOUT_MS => 200,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT_MS => 500
                ]
            );
            $response = curl_exec($curl);
            $statusCode = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
            $curl = null;

            if ($response !== false && $statusCode === 200) {
                return;
            }
            usleep(50000);
        } while (microtime(true) < $deadline);

        throw new FixtureException(
            "Local test server did not become ready" . $this->getServerOutput(
                $serverPipes
            )
        );
    }

    /**
     * Terminates the owned HTTP test process and closes its pipes
     *
     * @param resource | null $serverProcess Process handle owned by the
     * isolated HTTP test fixture
     * @param array<int, resource> $serverPipes Pipes owned by the isolated HTTP
     * test process
     */
    public function stopServer($serverProcess, array $serverPipes): void
    {
        foreach ($serverPipes as $pipe) {
            if (is_resource($pipe)) {
                fclose($pipe);
            }
        }

        if (is_resource($serverProcess)) {
            $status = proc_get_status($serverProcess);
            if ($status["running"]) {
                proc_terminate($serverProcess);
            }
            proc_close($serverProcess);
        }
    }

    /**
     * Removes resources created in the fixture's private directory
     *
     * @param string $directory Private temporary directory owned by this
     * fixture
     * @return void
     * @throws FixtureException If the isolated test fixture cannot be arranged
     * or completed
     */
    public function removeRuntimeDirectory(string $directory): void
    {
        if ($directory === "" || !is_dir($directory)) {
            return;
        }

        $expectedPrefix = rtrim(
            sys_get_temp_dir(),
            DIRECTORY_SEPARATOR
        ) . DIRECTORY_SEPARATOR . "lucinda-requester-";
        if (!str_starts_with($directory, $expectedPrefix)) {
            throw new FixtureException(
                "Refusing to remove unexpected runtime directory: " . $directory
            );
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(
                $directory,
                FilesystemIterator::SKIP_DOTS
            ),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            $item->isDir() ? rmdir(
                $item->getPathname()
            ) : unlink($item->getPathname());
        }
        rmdir($directory);
    }

    /**
     * Returns the retained server output
     *
     * @param array<int, resource> $serverPipes Pipes owned by the isolated HTTP
     * test process
     * @return string Captured output from the isolated HTTP test process
     */
    public function getServerOutput(array $serverPipes): string
    {
        $output = "";
        foreach ($serverPipes as $pipe) {
            if (is_resource($pipe)) {
                $output .= stream_get_contents($pipe);
            }
        }
        return trim($output) === "" ? "" : PHP_EOL . trim($output);
    }
}

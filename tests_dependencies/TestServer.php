<?php
class TestServer {
    public function assertPrerequisites(string $autoloadPath, string $configurationPath, string $receiverPath): void
    {
        if (!extension_loaded("curl")) {
            throw new RuntimeException("The curl extension is required");
        }
        if (!extension_loaded("simplexml")) {
            throw new RuntimeException("The SimpleXML extension is required");
        }
        if (!function_exists("proc_open")) {
            throw new RuntimeException("proc_open is required to launch the local test server");
        }

        foreach ([$autoloadPath, $configurationPath, $receiverPath] as $requiredFile) {
            if (!is_file($requiredFile) || !is_readable($requiredFile)) {
                throw new RuntimeException("Required file is missing or unreadable: ".$requiredFile);
            }
        }
    }

    /**
     * @return array{help: bool, class: ?string}
     */
    public function parseArguments(array $arguments): array
    {
        $result = ["help"=>false, "class"=>null];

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
                    throw new InvalidArgumentException("--class requires a fully qualified test class name");
                }
                $result["class"] = $className;
            } else {
                throw new InvalidArgumentException("Unknown argument: ".$argument);
            }
        }

        return $result;
    }

    public function createRuntimeDirectory(): string
    {
        $directory = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
            .DIRECTORY_SEPARATOR
            ."lucinda-requester-".getmypid()."-".bin2hex(random_bytes(4));

        if (!mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException("Unable to create runtime directory: ".$directory);
        }

        return $directory;
    }

    public function findAvailablePort(string $host): int
    {
        $errorCode = 0;
        $errorMessage = "";
        $socket = stream_socket_server("tcp://".$host.":0", $errorCode, $errorMessage);
        if ($socket === false) {
            throw new RuntimeException("Unable to reserve a local port: ".$errorMessage, $errorCode);
        }

        $address = stream_socket_get_name($socket, false);
        fclose($socket);
        if ($address === false || !preg_match('/:(\d+)$/', $address, $matches)) {
            throw new RuntimeException("Unable to determine the reserved local port");
        }

        return (int) $matches[1];
    }

    /**
     * @return array{0: resource, 1: array<int, resource>}
     */
    public function startServer(string $host, int $port, string $documentRoot): array
    {
        $descriptors = [
            0=>["pipe", "r"],
            1=>["pipe", "w"],
            2=>["pipe", "w"]
        ];
        $command = [PHP_BINARY, "-S", $host.":".$port, "-t", $documentRoot];
        $pipes = [];
        $process = proc_open($command, $descriptors, $pipes, $documentRoot);
        if (!is_resource($process)) {
            throw new RuntimeException("Unable to launch the local test server");
        }

        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        return [$process, $pipes];
    }

    /**
     * @param resource            $serverProcess
     * @param array<int, resource> $serverPipes
     */
    public function waitForServer(string $url, $serverProcess, array $serverPipes): void
    {
        $deadline = microtime(true)+5;
        do {
            $status = proc_get_status($serverProcess);
            if (!$status["running"]) {
                throw new RuntimeException("Local test server stopped unexpectedly".$this->getServerOutput($serverPipes));
            }

            $curl = curl_init($url);
            curl_setopt_array(
                $curl,
                [
                    CURLOPT_CONNECTTIMEOUT_MS=>200,
                    CURLOPT_RETURNTRANSFER=>true,
                    CURLOPT_TIMEOUT_MS=>500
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

        throw new RuntimeException("Local test server did not become ready".$this->getServerOutput($serverPipes));
    }

    /**
     * @param resource|null        $serverProcess
     * @param array<int, resource> $serverPipes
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

    public function removeRuntimeDirectory(string $directory): void
    {
        if ($directory === "" || !is_dir($directory)) {
            return;
        }

        $expectedPrefix = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR."lucinda-requester-";
        if (!str_starts_with($directory, $expectedPrefix)) {
            throw new RuntimeException("Refusing to remove unexpected runtime directory: ".$directory);
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($directory);
    }

    /**
     * @param array<int, resource> $serverPipes
     */
    public function getServerOutput(array $serverPipes): string
    {
        $output = "";
        foreach ($serverPipes as $pipe) {
            if (is_resource($pipe)) {
                $output .= stream_get_contents($pipe);
            }
        }
        return trim($output) === "" ? "" : PHP_EOL.trim($output);
    }
}

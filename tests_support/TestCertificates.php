<?php

namespace Test\Lucinda\URL\Support;

use Lucinda\UnitTest\Exceptions\FixtureException;

/**
 * Owns certificate generation for the private requester test server
 */
class TestCertificates
{
    private const PRIVATE_KEY_PASSWORD = "requester-test";

    /**
     * OpenSSL executable used to generate private test certificates
     */
    private string $opensslBinary;

    /**
     * Initializes the test certificates fixture and its retained inputs
     */
    public function __construct()
    {
        $configuredBinary = getenv("OPENSSL_BINARY");
        $this->opensslBinary = $configuredBinary === false || trim(
            $configuredBinary
        ) === ""
            ? "openssl"
            : trim($configuredBinary);

        $this->run([$this->opensslBinary, "version"]);
    }

    /**
     * Generates certificates inside the private requester test directory
     *
     * @return array{ca: string, certificate: string, private_key: string,
     * private_key_password: string} Ordered values assembled by this test
     * certificates
     * @param string $runtimeDirectory Private directory owning generated
     * receiver and certificate files
     * @throws FixtureException If the isolated test fixture cannot be arranged
     * or completed
     */
    public function generate(string $runtimeDirectory): array
    {
        $certificateDirectory = $runtimeDirectory . DIRECTORY_SEPARATOR
            . "certificates";
        if (
            !mkdir(
                $certificateDirectory,
                0700
            ) && !is_dir($certificateDirectory)
        ) {
            throw new FixtureException(
                "Unable to create certificate fixture directory"
            );
        }

        $caKeyPath = $certificateDirectory . DIRECTORY_SEPARATOR . "ca.key";
        $caCertificatePath = $certificateDirectory . DIRECTORY_SEPARATOR
            . "ca.crt";
        $clientKeyPath = $certificateDirectory . DIRECTORY_SEPARATOR
            . "client.key";
        $clientRequestPath = $certificateDirectory . DIRECTORY_SEPARATOR
            . "client.csr";
        $clientCertificatePath = $certificateDirectory
            . DIRECTORY_SEPARATOR . "client.crt";

        $this->run(
            [
                $this->opensslBinary,
                "req",
                "-x509",
                "-newkey",
                "rsa:2048",
                "-sha256",
                "-days",
                "1",
                "-nodes",
                "-keyout",
                $caKeyPath,
                "-out",
                $caCertificatePath,
                "-subj",
                "/CN=Lucinda Requester Test CA"
            ]
        );
        $this->run(
            [
                $this->opensslBinary,
                "genpkey",
                "-algorithm",
                "RSA",
                "-aes-256-cbc",
                "-pass",
                "pass:" . self::PRIVATE_KEY_PASSWORD,
                "-pkeyopt",
                "rsa_keygen_bits:2048",
                "-out",
                $clientKeyPath
            ]
        );
        $this->run(
            [
                $this->opensslBinary,
                "req",
                "-new",
                "-sha256",
                "-key",
                $clientKeyPath,
                "-passin",
                "pass:" . self::PRIVATE_KEY_PASSWORD,
                "-out",
                $clientRequestPath,
                "-subj",
                "/CN=Lucinda Requester Test Client"
            ]
        );
        $this->run(
            [
                $this->opensslBinary,
                "x509",
                "-req",
                "-sha256",
                "-days",
                "1",
                "-in",
                $clientRequestPath,
                "-CA",
                $caCertificatePath,
                "-CAkey",
                $caKeyPath,
                "-CAcreateserial",
                "-out",
                $clientCertificatePath
            ]
        );
        $this->run(
            [
                $this->opensslBinary,
                "verify",
                "-CAfile",
                $caCertificatePath,
                $clientCertificatePath
            ]
        );
        $this->run(
            [
                $this->opensslBinary,
                "pkey",
                "-check",
                "-noout",
                "-in",
                $clientKeyPath,
                "-passin",
                "pass:" . self::PRIVATE_KEY_PASSWORD
            ]
        );

        @chmod($caKeyPath, 0600);
        @chmod($clientKeyPath, 0600);

        foreach (
            [
                $caCertificatePath,
                $clientCertificatePath,
                $clientKeyPath
            ] as $path
        ) {
            if (!is_file($path) || filesize($path) === 0) {
                throw new FixtureException(
                    "OpenSSL did not generate expected fixture: " . $path
                );
            }
        }

        return [
            "ca" => $caCertificatePath,
            "certificate" => $clientCertificatePath,
            "private_key" => $clientKeyPath,
            "private_key_password" => self::PRIVATE_KEY_PASSWORD
        ];
    }

    /**
     * Executes OpenSSL and reports certificate-generation failures
     *
     * @param string[] $command Argument vector executed by the test-certificate
     * helper
     * @throws FixtureException If the isolated test fixture cannot be arranged
     * or completed
     */
    private function run(array $command): void
    {
        $pipes = [];
        $process = @proc_open(
            $command,
            [
                0 => ["pipe", "r"],
                1 => ["pipe", "w"],
                2 => ["pipe", "w"]
            ],
            $pipes
        );
        if (!is_resource($process)) {
            throw new FixtureException(
                "Unable to start OpenSSL executable: " . $this->opensslBinary
            );
        }

        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        if ($exitCode !== 0) {
            $details = trim($error !== "" ? $error : $output);
            throw new FixtureException(
                "OpenSSL command failed for " . $this->opensslBinary
                . ($details === "" ? "" : ": " . $details)
            );
        }
    }
}

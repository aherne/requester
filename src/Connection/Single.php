<?php

namespace Lucinda\URL\Connection;

use Lucinda\URL\Exceptions\Request\Exception as RequestException;
use Lucinda\URL\Exceptions\Response\Exception as ResponseException;

/**
 * Encapsulates a simple cURL connection (enveloping curl_* functions)
 */
final class Single
{
    /**
     * Native cURL handle owned by this connection wrapper
     */
    protected ?\CurlHandle $connection = null;

    /**
     * Initiates a new URL connection
     *
     * @throws RequestException If request settings or native transfer
     * processing are invalid
     */
    public function __construct()
    {
        $connection = \curl_init();
        if ($connection === false) {
            throw new RequestException("Unable to initialize cURL");
        }
        $this->connection = $connection;
    }

    /**
     * Automatically closes URL connection created
     */
    public function __destruct()
    {
        $this->connection = null;
    }

    /**
     * Sets connection option
     *
     * @param int $option CURLOPT_* constant
     * @param bool | int | string | callable | resource $value Value associated
     * with the selected entry
     */
    public function setOption(int $option, mixed $value): void
    {
        try {
            $success = \curl_setopt($this->connection, $option, $value);
        } catch (\TypeError | \ValueError $exception) {
            throw new RequestException(
                "Unable to set cURL option " . $option . ": "
                    . $exception->getMessage(),
                0,
                $exception
            );
        }

        if (!$success) {
            throw new RequestException(
                $this->getOptionError("Unable to set cURL option " . $option)
            );
        }
    }

    /**
     * Gets connection option
     *
     * @param int $option CURLINFO_* constant
     * @return mixed Native cURL option identifier selected for validation
     */
    public function getOption(int $option): mixed
    {
        return \curl_getinfo($this->connection, $option);
    }

    /**
     * (ONLY FOR INTERNAL USAGE!) Builds a CURLFile object to be sent in POST
     * requests based on arguments
     *
     * @param string $path Filesystem path inspected or loaded by this operation
     * @param string $name Name identifying the selected entry
     * @return \CURLFile Resolved create file produced by this single
     */
    public function createFile(string $path, string $name = ""): \CURLFile
    {
        return \curl_file_create($path, \mime_content_type($path), $name);
    }

    /**
     * Executes request and returns response body
     *
     * @throws ResponseException If request settings or native transfer
     * processing are invalid
     * @return string|bool Resolved execute produced by this single
     */
    public function execute(): string|bool
    {
        $body = curl_exec($this->connection);
        if ($body === false) {
            throw new ResponseException(
                curl_error($this->connection),
                curl_errno($this->connection)
            );
        }
        return $body;
    }

    /**
     * Uses the native cURL error text when available, otherwise the fallback
     *
     * @param string $fallback Diagnostic text used when the native client has
     * no error message
     * @return string Native client error text, or the supplied fallback
     */
    private function getOptionError(string $fallback): string
    {
        $message = \curl_error($this->connection);
        return $message === "" ? $fallback : $message;
    }

    /**
     * (ONLY FOR INTERNAL USAGE!) Gets curl driver underneath. Necessary only
     * for multiconnections!
     *
     * @return \CurlHandle Native cURL handle owned by this connection wrapper
     */
    public function getDriver(): \CurlHandle
    {
        return $this->connection;
    }
}

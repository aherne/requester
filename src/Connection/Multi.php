<?php

namespace Lucinda\URL\Connection;

use Lucinda\URL\Exceptions\Request\Exception as RequestException;
use Lucinda\URL\Exceptions\Response\Exception as ResponseException;

/**
 * Encapsulates a multi URL connection (enveloping curl_multi_* functions)
 */
final class Multi
{
    /**
     * Native cURL handle owned by this connection wrapper
     */
    private \CurlMultiHandle $connection;
    /**
     * Child request connections retained for coordinated execution
     *
     * @var array<int,\CurlHandle>
     */
    private array $children = [];
    /**
     * Whether execution returns the response body instead of emitting it
     */
    protected bool $returnTransfer = true;

    /**
     * Initiates a new URL multi-connection
     *
     * @throws RequestException If request settings or native transfer
     * processing are invalid
     */
    public function __construct()
    {
        $connection = \curl_multi_init();
        if ($connection === false) {
            throw new RequestException(
                "Unable to initialize cURL multi handle"
            );
        }
        $this->connection = $connection;
    }

    /**
     * Automatically closes URL multi-connection created
     */
    public function __destruct()
    {
        foreach ($this->children as $child) {
            \curl_multi_remove_handle($this->connection, $child);
        }
        \curl_multi_close($this->connection);
    }

    /**
     * Adds a simple connection to pool
     *
     * @param Single $connection Client connection retained for this operation
     * @throws RequestException If request settings or native transfer
     * processing are invalid
     */
    public function add(Single $connection): void
    {
        $driver = $connection->getDriver();
        $status = \curl_multi_add_handle($this->connection, $driver);
        if ($status !== CURLM_OK) {
            throw new RequestException(\curl_multi_strerror($status), $status);
        }
        $this->children[\spl_object_id($driver)] = $driver;
    }

    /**
     * Sets multi-connection option
     *
     * @param int $curlMultiOpt CURLMOPT_* constant
     * @param int|callable $value Value associated with the selected entry
     */
    public function setOption(int $curlMultiOpt, int|callable $value): void
    {
        try {
            $success = \curl_multi_setopt(
                $this->connection,
                $curlMultiOpt,
                $value
            );
        } catch (\TypeError | \ValueError $exception) {
            throw new RequestException(
                "Unable to set cURL multi option " . $curlMultiOpt . ": "
                    . $exception->getMessage(),
                0,
                $exception
            );
        }

        if (!$success) {
            $code = \curl_multi_errno($this->connection);
            $message = $code === CURLM_OK
                ? "Unable to set cURL multi option " . $curlMultiOpt
                : \curl_multi_strerror($code);
            throw new RequestException($message, $code);
        }
    }

    /**
     * Sets whether transfer should be returned (default is YES)
     *
     * @param bool $returnTransfer Whether execution returns the response body
     * instead of emitting it
     * @return void No return value
     */
    public function setReturnTransfer(bool $returnTransfer): void
    {
        $this->returnTransfer = $returnTransfer;
    }

    /**
     * Executes multi-connection and returns response body for each connection
     * pooled
     *
     * @throws ResponseException If request settings or native transfer
     * processing are invalid
     * @return array<int,string> Ordered values assembled by this multi
     */
    public function execute(): array
    {
        // executes multi handle
        $active = null;
        do {
            $status = curl_multi_exec($this->connection, $active);
            if ($status !== CURLM_OK) {
                throw new ResponseException(
                    curl_multi_strerror($status),
                    curl_multi_errno($this->connection)
                );
            }
            if ($active) {
                curl_multi_select($this->connection);
            }
        } while ($active);

        // get responses
        $responses = [];
        while ($info = curl_multi_info_read($this->connection)) {
            if ($info["result"] !== CURLE_OK) {
                throw new ResponseException(
                    curl_strerror($info["result"]),
                    $info["result"]
                );
            }
            $key = \spl_object_id($info['handle']);
            $responses[$key] = $this->returnTransfer ? curl_multi_getcontent(
                $this->children[$key]
            ) : "";
        }

        return $responses;
    }
}

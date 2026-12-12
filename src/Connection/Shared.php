<?php

namespace Lucinda\URL\Connection;

use Lucinda\URL\Exceptions\Request\Exception as RequestException;

/**
 * Encapsulates a shared URL connection (enveloping curl_share_* functions)
 */
final class Shared
{
    /**
     * Native cURL handle owned by this connection wrapper
     */
    private ?\CurlShareHandle $connection = null;

    /**
     * Initiates a shared URL connection
     *
     * @throws RequestException If request settings or native transfer
     * processing are invalid
     */
    public function __construct()
    {
        $connection = \curl_share_init();
        if ($connection === false) {
            throw new RequestException(
                "Unable to initialize cURL share handle"
            );
        }
        $this->connection = $connection;
    }

    /**
     * Automatically closes shared multi-connection created
     */
    public function __destruct()
    {
        $this->connection = null;
    }

    /**
     * Adds a simple connection to pool
     *
     * @param Single $connection Client connection retained for this operation
     */
    public function add(Single $connection): void
    {
        $connection->setOption(CURLOPT_SHARE, $this->connection);
    }

    /**
     * Sets cookie share option
     *
     * @param int $option CURLSHOPT_* constant
     * @param int $value Value associated with the selected entry
     */
    public function setOption(int $option, int $value): void
    {
        try {
            $success = \curl_share_setopt($this->connection, $option, $value);
        } catch (\TypeError | \ValueError $exception) {
            throw new RequestException(
                "Unable to set cURL share option " . $option . ": "
                    . $exception->getMessage(),
                0,
                $exception
            );
        }

        if (!$success) {
            $code = \curl_share_errno($this->connection);
            $message = $code === 0
                ? "Unable to set cURL share option " . $option
                : \curl_share_strerror($code);
            throw new RequestException($message, $code);
        }
    }
}

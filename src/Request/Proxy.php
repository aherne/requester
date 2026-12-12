<?php

namespace Lucinda\URL\Request;

use Lucinda\URL\Connection\Single as Connection;

/**
 * Encapsulates proxy ips and credentials
 */
final class Proxy
{
    /**
     * Client connection retained for this operation
     */
    private Connection $connection;

    /**
     * Sets connection to perform operations on.
     *
     * @param Connection $connection Client connection retained for this
     * operation
     */
    public function __construct(Connection $connection)
    {
        $this->connection = $connection;
    }

    /**
     * Sets proxy connection information
     *
     * @param string $ip Proxy server address used by the outgoing request
     * @param int $port Port used to connect to the server
     * @return void No return value
     */
    public function setHost(string $ip, int $port): void
    {
        $this->connection->setOption(CURLOPT_PROXY, $ip . ":" . $port);
    }

    /**
     * Set proxy authentication credentials
     *
     * @param string $username User name supplied for authentication
     * @param string $password Secret used to authenticate the connection
     * @return void No return value
     */
    public function setAuthentication(string $username, string $password): void
    {
        $this->connection->setOption(
            CURLOPT_PROXYUSERPWD,
            $username . ':' . $password
        );
    }
}

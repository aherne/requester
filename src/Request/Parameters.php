<?php

namespace Lucinda\URL\Request;

use Lucinda\URL\Exceptions\FileNotFoundException;
use Lucinda\URL\Connection\Single as Connection;

/**
 * Encapsulates POST parameters to send in request
 */
final class Parameters
{
    /**
     * Outgoing request values serialized into a query string or form body
     *
     * @var array<string,mixed>
     */
    private array $parameters = [];
    /**
     * Client connection retained for this operation
     */
    private Connection $connection;

    /**
     * Sets connection to perform operations on. Optionally includes key-value
     * set of POST parameters to add already.
     *
     * @param Connection $connection Client connection retained for this
     * operation
     * @param array<string, mixed> $parameters Outgoing request values
     * serialized into a query string or form body
     */
    public function __construct(Connection $connection, array $parameters = [])
    {
        $this->connection = $connection;
        if ($parameters) {
            $this->parameters = $parameters;
            $this->connection->setOption(CURLOPT_POSTFIELDS, $this->parameters);
        }
    }

    /**
     * Adds a POST parameter by key and value (to be accessible as $_POST in
     * response)
     *
     * @param string $key Lookup key used to select the stored entry
     * @param int | string | array<mixed> $value Value associated with the
     * selected entry
     */
    public function add(string $key, int|string|array $value): void
    {
        $this->parameters[$key] = $value;
        $this->connection->setOption(CURLOPT_POSTFIELDS, $this->parameters);
    }

    /**
     * Adds a POST parameter by key and file path/name (to be accessible as
     * $_FILES in response)
     *
     * @param string $key Lookup key used to select the stored entry
     * @param string $path Filesystem path inspected or loaded by this operation
     * @param string $name Name identifying the selected entry
     * @throws FileNotFoundException If the selected file is missing or cannot
     * be read
     */
    public function addFile(string $key, string $path, string $name = ""): void
    {
        if (!file_exists($path)) {
            throw new FileNotFoundException($path);
        }
        $this->parameters[$key] = $this->connection->createFile($path, $name);
        $this->connection->setOption(CURLOPT_POSTFIELDS, $this->parameters);
    }
}

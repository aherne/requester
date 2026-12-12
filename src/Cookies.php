<?php

namespace Lucinda\URL;

use Lucinda\URL\Exceptions\FileNotFoundException;
use Lucinda\URL\Connection\Single as Connection;
use Lucinda\URL\Cookies\Cookie;
use Lucinda\URL\Cookies\CookieFile;

/**
 * Encapsulates operations in working with request/response cookies
 */
final class Cookies
{
    /**
     * Client connection retained for this operation
     */
    private Connection $connection;
    /**
     * Cookie files queued for loading into the associated cURL connection
     *
     * @var string[]
     */
    private array $filesToRead = [];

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
     * Starts a new session cookie, ignoring that existing
     */
    public function startNewSession(): void
    {
        $this->connection->setOption(CURLOPT_COOKIESESSION, true);
    }

    /**
     * Sets file to read cookies from
     *
     * @param string $file File or stream selected for this operation
     * @throws FileNotFoundException If the selected file is missing or cannot
     * be read
     */
    public function setFileToRead(string $file): void
    {
        if (!file_exists($file)) {
            throw new FileNotFoundException($file);
        }
        if (!in_array($file, $this->filesToRead, true)) {
            $this->filesToRead[] = $file;
        }
        $this->connection->setOption(CURLOPT_COOKIEFILE, $file);
    }

    /**
     * Sets file to write cookies to automatically after Request is destructed
     *
     * @param string $file File or stream selected for this operation
     * @throws FileNotFoundException If the selected file is missing or cannot
     * be read
     */
    public function setFileToWrite(string $file): void
    {
        if (!file_exists($file)) {
            throw new FileNotFoundException($file);
        }
        $this->connection->setOption(CURLOPT_COOKIEJAR, $file);
    }

    /**
     * Adds cookie held in memory, to be written to container file identified by
     * setFileToWrite method
     *
     * @param Cookie $cookie Cookie value or definition being parsed, persisted
     * or serialized
     */
    public function write(Cookie $cookie): void
    {
        $cookieFile = new CookieFile();
        $this->connection->setOption(
            CURLOPT_COOKIELIST,
            $cookieFile->encrypt($cookie)
        );
    }

    /**
     * Gets all cookies in memory
     *
     * @return Cookie[] Whether all retained cookies or response-header blocks
     * are selected
     */
    public function getAll(): array
    {
        $temp = $this->connection->getOption(CURLINFO_COOKIELIST);
        $cookies = [];
        foreach ($temp as $cookie) {
            $cookieFile = new CookieFile();
            $cookies[] = $cookieFile->decrypt($cookie);
        }
        return $cookies;
    }

    /**
     * Writes all known cookies to container file identified by setFileToWrite
     * method
     */
    public function flushAll(): void
    {
        $this->connection->setOption(CURLOPT_COOKIELIST, "FLUSH");
    }

    /**
     * Reloads all cookies from container file identified by setFileToRead
     * method
     */
    public function reloadAll(): void
    {
        // Older libcurl versions discard the COOKIEFILE list after loading it.
        foreach ($this->filesToRead as $file) {
            $this->connection->setOption(CURLOPT_COOKIEFILE, $file);
        }
        $this->connection->setOption(CURLOPT_COOKIELIST, "RELOAD");
    }

    /**
     * Deletes only session cookies held in memory
     */
    public function deleteSession(): void
    {
        $this->connection->setOption(CURLOPT_COOKIELIST, "SESS");
    }

    /**
     * Deletes all cookies held in memory
     */
    public function deleteAll(): void
    {
        $this->connection->setOption(CURLOPT_COOKIELIST, "ALL");
    }
}

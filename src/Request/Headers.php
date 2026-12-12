<?php

namespace Lucinda\URL\Request;

use Lucinda\URL\Exceptions\Request\Exception;
use Lucinda\URL\Cookies\Cookie;
use Lucinda\URL\Connection\Single as Connection;

/**
 * Encapsulates HTTP request headers to send
 */
final class Headers
{
    private const COVERED_HEADERS = [
        "if-modified-since" => "setIfModifiedSince",
        "if-unmodified-since" => "setIfUnmodifiedSince",
        "user-agent" => "setUserAgent",
        "referer" => "setReferer",
        "cookie" => "addCookie",
    ];

    /**
     * Cookies available to the current request
     *
     * @var string[]
     */
    private array $cookies = [];
    /**
     * Header values outside the component's dedicated header fields
     *
     * @var array<string,string>
     */
    private array $customHeaders = [];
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
     * Compiles an If-Modified-Since header based on unix time received
     *
     * @param int $unixTime Absolute time expressed as Unix seconds
     */
    public function setIfModifiedSince(int $unixTime): void
    {
        $this->connection->setOption(
            CURLOPT_TIMECONDITION,
            CURL_TIMECOND_IFMODSINCE
        );
        $this->connection->setOption(CURLOPT_TIMEVALUE, $unixTime);
    }

    /**
     * Compiles an If-Unmodified-Since header based on unix time received
     *
     * @param int $unixTime Absolute time expressed as Unix seconds
     */
    public function setIfUnmodifiedSince(int $unixTime): void
    {
        $this->connection->setOption(
            CURLOPT_TIMECONDITION,
            CURL_TIMECOND_IFUNMODSINCE
        );
        $this->connection->setOption(CURLOPT_TIMEVALUE, $unixTime);
    }

    /**
     * Compiles an User-Agent header based on argument received
     *
     * @param string $userAgent User-agent identifier reported by the client
     */
    public function setUserAgent(string $userAgent): void
    {
        $this->connection->setOption(CURLOPT_USERAGENT, $userAgent);
    }

    /**
     * Compiles an Referer header based on argument received
     *
     * @param string $referer Referring URL sent with the outgoing request
     */
    public function setReferer(string $referer): void
    {
        $this->connection->setOption(CURLOPT_REFERER, $referer);
    }

    /**
     * Compiles a Cookie header based on argument received
     *
     * @param Cookie $cookie Cookie value or definition being parsed, persisted
     * or serialized
     */
    public function addCookie(Cookie $cookie): void
    {
        $this->cookies[] = $cookie->getName() . "=" . $cookie->getValue();
        $this->connection->setOption(
            CURLOPT_COOKIE,
            implode("; ", $this->cookies)
        );
    }

    /**
     * Adds a custom HTTP request header not covered already
     *
     * @param string $name Name identifying the selected entry
     * @param string $value Value associated with the selected entry
     * @throws Exception If header is already covered by one of specialized
     * class methodss
     */
    public function addCustomHeader(string $name, string $value): void
    {
        $lowerName = trim(strtolower($name));
        if (isset(self::COVERED_HEADERS[$lowerName])) {
            throw new Exception(
                "Header already covered by "
                    . self::COVERED_HEADERS[$lowerName] . " method!"
            );
        }
        $this->customHeaders[] = $name . ": " . $value;
        $this->connection->setOption(CURLOPT_HTTPHEADER, $this->customHeaders);
    }
}

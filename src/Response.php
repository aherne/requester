<?php

namespace Lucinda\URL;

use Lucinda\URL\Exceptions\Response\Exception as ResponseException;
use Lucinda\URL\Connection\Single as Connection;

/**
 * Encapsulates all information about response received
 */
final class Response
{
    private const COVERED_OPTIONS = [
        CURLINFO_TOTAL_TIME => "setDuration",
        CURLINFO_RESPONSE_CODE => "setStatusCode",
        CURLINFO_EFFECTIVE_URL => "setURL"
    ];

    /**
     * Executed connection retained for response metadata lookups
     */
    private Connection $connection;

    /**
     * Effective URL reported after request execution
     */
    private string $url;
    /**
     * Elapsed transfer duration reported by cURL
     */
    private int $duration;
    /**
     * HTTP status reported by the remote server
     */
    private int $responseCode;
    /**
     * Response bytes captured from request execution
     */
    private string $body;
    /**
     * Final response headers after redirect hops are discarded
     *
     * @var array<string,string|string[]>
     */
    private array $headers;

    /**
     * Sets basic information, response body and headers
     *
     * @param Connection $connection Client connection retained for this
     * operation
     * @param string $body Response body emitted to the caller
     * @param array<string, string | string[]> $headers Header values indexed by
     * name
     * @param float $duration Elapsed transfer duration reported by cURL, in
     * seconds
     */
    public function __construct(
        Connection $connection,
        string $body,
        array $headers,
        float $duration = 0
    ) {
        $this->connection = $connection;

        $this->setDuration($duration);
        $this->setStatusCode();
        $this->setURL();
        $this->setBody($body);
        $this->setHeaders($headers);
    }

    /**
     * Gets obscure CURLINFO not already covered by API.
     *
     * @param int $curlinfo Curlinfo option (eg: CURLINFO_PRIVATE)
     * @return mixed Additional cURL option retained for response metadata
     * access
     * @throws ResponseException If option already covered
     */
    public function getCustomOption(int $curlinfo): mixed
    {
        if (isset(self::COVERED_OPTIONS[$curlinfo])) {
            throw new ResponseException(
                "Option already covered by "
                    . self::COVERED_OPTIONS[$curlinfo] . " method!"
            );
        }
        return $this->connection->getOption($curlinfo);
    }

    /**
     * Sets total response duration in milliseconds
     *
     * @param float $duration Total duration calculated by PHP
     */
    private function setDuration(float $duration): void
    {
        if ($duration > 0) {
            $this->duration = (int) round($duration * 1000);
        } elseif (defined("CURLINFO_TOTAL_TIME_T")) {
            $this->duration = (int) round(
                $this->connection->getOption(CURLINFO_TOTAL_TIME_T) / 1000
            );
        } else {
            $this->duration = (int) round(
                $this->connection->getOption(CURLINFO_TOTAL_TIME) * 1000
            );
        }
    }

    /**
     * Gets total duration in milliseconds by whom response was received
     *
     * @return int Elapsed transfer duration reported by cURL
     */
    public function getDuration(): int
    {
        return $this->duration;
    }

    /**
     * Sets response HTTP status code
     */
    private function setStatusCode(): void
    {
        $this->responseCode = $this->connection->getOption(
            CURLINFO_RESPONSE_CODE
        );
    }

    /**
     * Gets response HTTP status code
     *
     * @return int HTTP status reported by the remote server
     */
    public function getStatusCode(): int
    {
        return $this->responseCode;
    }

    /**
     * Sets URL requested
     */
    private function setURL(): void
    {
        $this->url = $this->connection->getOption(CURLINFO_EFFECTIVE_URL);
    }

    /**
     * Gets url requested
     *
     * @return string Effective URL reported after request execution
     */
    public function getURL(): string
    {
        return $this->url;
    }

    /**
     * Sets response body
     *
     * @param string $body Response body emitted to the caller
     */
    private function setBody(string $body): void
    {
        $this->body = $body;
    }

    /**
     * Gets response body
     *
     * @return string Response bytes captured from request execution
     */
    public function getBody(): string
    {
        return $this->body;
    }

    /**
     * Sets response headers by name and value
     *
     * @param array<string, string | string[]> $headers Header values indexed by
     * name
     */
    private function setHeaders(array $headers): void
    {
        $this->headers = $headers;
    }

    /**
     * Gets response headers by name and value
     *
     * Headers occurring once are strings; repeated headers are ordered string
     * arrays.
     *
     * @return array<string, string | string[]> Final response headers after
     * redirect hops are discarded
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }
}

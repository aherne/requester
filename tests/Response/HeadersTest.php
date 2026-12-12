<?php

namespace Test\Lucinda\URL\Response;

use Lucinda\UnitTest\Result;
use Lucinda\URL\Response\Headers;

class HeadersTest
{
    private Headers $headers;
    private \CurlHandle $connection;

    public function __construct()
    {
        $this->headers = new Headers();
        $this->connection = curl_init();
    }

    public function handle()
    {
        $statusLength = $this->headers->handle(
            $this->connection,
            "HTTP/1.1 302 Found\r\n"
        );
        $this->headers->handle($this->connection, "X-Redirect-Hop: first\r\n");
        $this->headers->handle($this->connection, "HTTP/2 200 OK\r\n");
        $this->headers->handle($this->connection, "Warning: first\r\n");
        $this->headers->handle($this->connection, "warning: second\r\n");
        $this->headers->handle(
            $this->connection,
            "X-Value: part:with:colons \r\n"
        );
        $this->headers->handle($this->connection, "Malformed Header\r\n");
        return new Result(
            $statusLength === strlen("HTTP/1.1 302 Found\r\n"),
            "tested callback byte count"
        );
    }

    public function getAll()
    {
        $headers = $this->headers->getAll();
        return new Result(
            !isset($headers["X-Redirect-Hop"])
            && $headers["Warning"] === ["first", "second"]
            && $headers["X-Value"] === "part:with:colons"
            && !isset($headers["Malformed Header"])
        );
    }
}

<?php

namespace Test\Lucinda\URL\Connection;

use Lucinda\UnitTest\Result;
use Lucinda\URL\Connection\Single;
use Lucinda\URL\Exceptions\Request\Exception;

class SingleTest
{
    public function setOption()
    {
        try {
            (new Single())->setOption(PHP_INT_MAX, true);
            return new Result(false, "invalid option was accepted");
        } catch (Exception) {
            return new Result(true, "tested invalid option failure");
        }
    }


    public function getOption()
    {
        $connection = new Single();
        $connection->setOption(CURLOPT_PRIVATE, "single-test");
        return new Result(
            $connection->getOption(CURLINFO_PRIVATE) === "single-test",
            "tested cURL info retrieval"
        );
    }


    public function execute()
    {
        $connection = new Single();
        $connection->setOption(CURLOPT_URL, RECEIVER_HTTP);
        $connection->setOption(CURLOPT_RETURNTRANSFER, true);
        $payload = json_decode($connection->execute(), true);
        return new Result($payload["body"] === "OK", "tested direct execution");
    }

    public function getDriver()
    {
        return new Result(
            (new Single())->getDriver() instanceof \CurlHandle,
            "tested driver access"
        );
    }

    public function createFile()
    {
        $path = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . "composer.json";
        $file = (new Single())->createFile($path, "composer");
        return new Result(
            $file->getFilename() === $path
                && $file->getPostFilename() === "composer",
            "tested CURLFile creation"
        );
    }
}

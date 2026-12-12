<?php

namespace Test\Lucinda\URL\Connection;

use Lucinda\UnitTest\Result;
use Lucinda\URL\Connection\Shared;
use Lucinda\URL\Connection\Single;
use Lucinda\URL\Exceptions\Request\Exception;

class SharedTest
{
    public function setOption()
    {
        try {
            (new Shared())->setOption(PHP_INT_MAX, 1);
            return new Result(false, "invalid option was accepted");
        } catch (Exception) {
            return new Result(true, "tested invalid option failure");
        }
    }


    public function add()
    {
        $connection = new Single();
        $connection->setOption(CURLOPT_URL, RECEIVER_HTTP);
        $connection->setOption(CURLOPT_RETURNTRANSFER, true);
        $shared = new Shared();
        $shared->setOption(CURLSHOPT_SHARE, CURL_LOCK_DATA_COOKIE);
        $shared->add($connection);
        $payload = json_decode($connection->execute(), true);
        return new Result(
            $payload["body"] === "OK",
            "tested shared connection execution"
        );
    }
}

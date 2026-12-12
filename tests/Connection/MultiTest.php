<?php

namespace Test\Lucinda\URL\Connection;

use Lucinda\UnitTest\Result;
use Lucinda\URL\Connection\Multi;
use Lucinda\URL\Connection\Single;
use Lucinda\URL\Exceptions\Request\Exception;

class MultiTest
{
    public function add()
    {
        $connection = new Single();
        $connection->setOption(CURLOPT_URL, RECEIVER_HTTP);
        $connection->setOption(CURLOPT_RETURNTRANSFER, true);
        $multi = new Multi();
        $multi->add($connection);
        $responses = $multi->execute();
        return new Result(
            json_decode(array_values($responses)[0], true)["body"] === "OK",
            "tested added connection execution"
        );
    }

    public function setOption()
    {
        try {
            (new Multi())->setOption(PHP_INT_MAX, 1);
            return new Result(false, "invalid option was accepted");
        } catch (Exception) {
            return new Result(true, "tested invalid option failure");
        }
    }


    public function setReturnTransfer()
    {
        $connection = new Single();
        $connection->setOption(CURLOPT_URL, RECEIVER_HTTP);
        $connection->setOption(CURLOPT_RETURNTRANSFER, true);
        $multi = new Multi();
        $multi->add($connection);
        $multi->setReturnTransfer(false);
        ob_start();
        $responses = $multi->execute();
        ob_end_clean();
        return new Result(
            array_values($responses)[0] === "",
            "tested disabled returned content"
        );
    }


    public function execute()
    {
        $first = new Single();
        $first->setOption(CURLOPT_URL, RECEIVER_HTTP . "?multi=first");
        $first->setOption(CURLOPT_RETURNTRANSFER, true);
        $second = new Single();
        $second->setOption(CURLOPT_URL, RECEIVER_HTTP . "?multi=second");
        $second->setOption(CURLOPT_RETURNTRANSFER, true);
        $multi = new Multi();
        $multi->add($first);
        $multi->add($second);
        $responses = $multi->execute();
        return new Result(
            count($responses) === 2,
            "tested multiple connection execution"
        );
    }
}

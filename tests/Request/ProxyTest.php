<?php

namespace Test\Lucinda\URL\Request;

use Lucinda\UnitTest\Result;
use Lucinda\URL\Request;
use Lucinda\URL\Request\Proxy;

class ProxyTest
{
    private Proxy $proxy;

    public function __construct()
    {
        $this->proxy = (new Request(RECEIVER_HTTP))->setProxy();
    }

    public function setHost()
    {
        $this->proxy->setHost("127.0.0.1", 8080);
        return new Result(true, "tested proxy host option accepted");
    }

    public function setAuthentication()
    {
        $this->proxy->setAuthentication("username", "password");
        return new Result(true, "tested proxy authentication option accepted");
    }
}

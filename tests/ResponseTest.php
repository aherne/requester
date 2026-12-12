<?php

namespace Test\Lucinda\URL;

use Lucinda\URL\Request;
use Lucinda\UnitTest\Result;
use Lucinda\URL\Exceptions\Response\Exception as ResponseException;

class ResponseTest
{
    private $object;
    private $url;

    public function __construct()
    {
        $this->url = RECEIVER_HTTP . "?delay=20";
        $request = new Request($this->url);
        $this->object = $request->execute();
    }

    public function getCustomOption()
    {
        $output = [];
        $output[] = new Result(
            $this->object->getCustomOption(CURLINFO_NAMELOOKUP_TIME) > 0,
            "tested custom response option"
        );

        try {
            $this->object->getCustomOption(CURLINFO_RESPONSE_CODE);
            $output[] = new Result(
                false,
                "covered response option was accepted"
            );
        } catch (ResponseException) {
            $output[] = new Result(
                true,
                "tested covered response option rejection"
            );
        }
        return $output;
    }


    public function getDuration()
    {
        return new Result($this->object->getDuration() > 0);
    }


    public function getStatusCode()
    {
        return new Result($this->object->getStatusCode() == 200);
    }


    public function getURL()
    {
        return new Result($this->object->getURL() == $this->url);
    }


    public function getBody()
    {
        $response = json_decode($this->object->getBody(), true);
        return new Result($response["body"] == "OK");
    }

    public function getHeaders()
    {
        $headers = $this->object->getHeaders();
        $output = [];
        $output[] = new Result(
            !empty(
                $headers["Set-Cookie"]
            ) && strpos($headers["Set-Cookie"], "PHPSESSID=") === 0,
            "tested single header"
        );

        $request = new Request(
            RECEIVER_HTTP . "?redirect=1&duplicate_headers=1"
        );
        $responseHeaders = $request->execute(1)->getHeaders();
        $output[] = new Result(
            $responseHeaders["Warning"] === [
                "199 requester first",
                "299 requester second"
            ],
            "tested repeated headers"
        );
        $output[] = new Result(
            !isset($responseHeaders["X-Redirect-Hop"]),
            "tested final redirect block"
        );
        return $output;
    }
}

<?php

namespace Test\Lucinda\URL;

use Lucinda\URL\MultiRequest;
use Lucinda\URL\Request;
use Lucinda\URL\Exceptions\Request\Exception as RequestException;
use Lucinda\UnitTest\Result;

class MultiRequestTest
{
    public const URLS_TESTED = [
        "https://www.lucinda-framework.com/tutorials/application",
        "https://www.lucinda-framework.com/tutorials/mvc",
        "https://www.lucinda-framework.com/tutorials/event-listeners"
    ];
    private $object;

    public function __construct()
    {
        $this->object = new MultiRequest();
    }

    public function add()
    {
        foreach (self::URLS_TESTED as $url) {
            $this->object->add(new Request($url));
        }
        $property = new \ReflectionProperty(MultiRequest::class, "children");
        return new Result(
            count(
                $property->getValue($this->object)
            ) === count(self::URLS_TESTED)
        );
    }


    public function setCustomOption()
    {
        $output = [];
        $this->object->setCustomOption(CURLMOPT_MAXCONNECTS, 100);
        $output[] = new Result(true, "tested custom multi option");
        try {
            $this->object->setCustomOption(CURLMOPT_PIPELINING, 0);
            $output[] = new Result(false, "covered multi option was accepted");
        } catch (RequestException) {
            $output[] = new Result(
                true,
                "tested covered multi option rejection"
            );
        }
        return $output;
    }

    public function setReturnTransfer()
    {
        $this->object->setReturnTransfer(true);
        $property = new \ReflectionProperty(
            MultiRequest::class,
            "returnTransfer"
        );
        return new Result(
            $property->getValue($this->object) === true,
            "tested return-transfer state"
        );
    }


    public function execute()
    {
        $output = [];
        $results = $this->object->execute();

        $i = 0;
        foreach ($results as $response) {
            $output[] = new Result(
                $response->getStatusCode() == 200
                    && $response->getURL() == self::URLS_TESTED[$i]
            );
            $i++;
        }

        $durationRequest = new MultiRequest();
        $durationRequest->add(new Request(RECEIVER_HTTP . "?delay=20"));
        $durationResponse = array_values($durationRequest->execute())[0];
        $output[] = new Result(
            $durationResponse->getDuration() >= 20,
            "tested response duration"
        );

        $headerRequest = new MultiRequest();
        $headerRequest->add(
            new Request(RECEIVER_HTTP . "?redirect=1&duplicate_headers=1")
        );
        $headerResponse = array_values($headerRequest->execute(1))[0];
        $headers = $headerResponse->getHeaders();
        $output[] = new Result(
            $headers["Warning"] === [
                "199 requester first",
                "299 requester second"
            ]
            && !isset($headers["X-Redirect-Hop"]),
            "tested final repeated headers"
        );

        $emptyRequest = new MultiRequest();
        $output[] = new Result(
            $emptyRequest->execute() === [],
            "tested empty multi-request"
        );

        $noBodyRequest = new MultiRequest();
        $noBodyRequest->add(new Request(RECEIVER_HTTP));
        $noBodyRequest->setReturnTransfer(false);
        ob_start();
        $noBodyResponse = array_values($noBodyRequest->execute())[0];
        ob_end_clean();
        $output[] = new Result(
            $noBodyResponse->getStatusCode() === 200
            && $noBodyResponse->getBody() === ""
            && $noBodyResponse->getHeaders() === [],
            "tested multi-request without returned body"
        );

        try {
            $invalidRequest = new MultiRequest();
            $invalidRequest->add(new Request());
            $invalidRequest->execute();
            $output[] = new Result(false, "invalid child request was accepted");
        } catch (RequestException) {
            $output[] = new Result(
                true,
                "tested invalid child request rejection"
            );
        }
        return $output;
    }
}

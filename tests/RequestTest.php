<?php

namespace Test\Lucinda\URL;

use Lucinda\URL\Request;
use Lucinda\UnitTest\Result;
use Lucinda\URL\Request\Method;
use Lucinda\URL\Request\Proxy;
use Lucinda\URL\Cookies\Cookie;
use Lucinda\URL\Connection\Single as Connection;
use Lucinda\URL\Exceptions\Request\Exception as RequestException;
use Lucinda\URL\Exceptions\Response\Exception as ResponseException;
use Lucinda\URL\Request\SSL;

class RequestTest
{
    public function setURL()
    {
        $output = [];
        $request = new Request();
        $request->setURL(RECEIVER_HTTP);
        $response = $request->execute();
        $payload = json_decode($response->getBody(), true);
        $output[] = new Result(
            $response->getStatusCode() == 200 && $payload["body"] == "OK",
            "tested valid URL"
        );

        try {
            $request->setURL("not a URL");
            $output[] = new Result(false, "invalid URL was accepted");
        } catch (RequestException) {
            $output[] = new Result(true, "tested invalid URL rejection");
        }
        return $output;
    }


    public function setMethod()
    {
        $output = [];
        $request = new Request(RECEIVER_HTTP);
        $request->setMethod(Method::POST);
        $request->setParameters(["a" => "b", "c" => "d"]);
        $response = $request->execute();
        $payload = json_decode($response->getBody(), true);
        $output[] = new Result(
            $payload["server"]["REQUEST_METHOD"] == "POST",
            "tested POST"
        );

        $request->setMethod(Method::GET);
        $response = $request->execute();
        $payload = json_decode($response->getBody(), true);
        $output[] = new Result(
            $payload["server"]["REQUEST_METHOD"] == "GET"
                && $payload["request"] === [],
            "tested POST to GET reset"
        );

        $request->setMethod(Method::HEAD);
        $response = $request->execute();
        $output[] = new Result(
            $response->getStatusCode() === 200 && $response->getBody() === "",
            "tested HEAD"
        );

        $request->setMethod(Method::PATCH);
        $response = $request->execute();
        $payload = json_decode($response->getBody(), true);
        $output[] = new Result(
            $payload["server"]["REQUEST_METHOD"] === "PATCH",
            "tested custom method"
        );
        return $output;
    }


    public function setParameters()
    {
        $output = [];
        $parameters = ["a" => "b", "c" => "d"];
        $request = new Request(RECEIVER_HTTP);
        $request->setMethod(Method::POST);
        $request->setParameters($parameters);
        $response = $request->execute();
        $payload = json_decode($response->getBody(), true);
        $output[] = new Result(
            $payload["request"] == $parameters,
            "tested POST parameters"
        );

        try {
            $invalidRequest = new Request(RECEIVER_HTTP);
            $invalidRequest->setMethod(Method::POST);
            $invalidRequest->execute();
            $output[] = new Result(false, "parameterless POST was accepted");
        } catch (RequestException) {
            $output[] = new Result(true, "tested parameterless POST rejection");
        }

        try {
            $invalidRequest = new Request(RECEIVER_HTTP);
            $invalidRequest->setParameters($parameters);
            $invalidRequest->execute();
            $output[] = new Result(false, "GET parameters were accepted");
        } catch (RequestException) {
            $output[] = new Result(true, "tested parameters on GET rejection");
        }
        return $output;
    }

    public function setProxy()
    {
        return new Result(
            (new Request(RECEIVER_HTTP))->setProxy() instanceof Proxy,
            "tested proxy configurator creation"
        );
    }


    public function setRaw()
    {
        $output = [];
        $parameters = ["a" => "b", "c" => "d"];
        $request = new Request(RECEIVER_HTTP);
        $request->setMethod(Method::PUT);
        $request->setRaw(http_build_query($parameters));
        $response = $request->execute();
        $payload = json_decode($response->getBody(), true);
        $output[] = new Result(
            $payload["request"] == http_build_query($parameters),
            "tested PUT body"
        );

        try {
            $invalidRequest = new Request(RECEIVER_HTTP);
            $invalidRequest->setRaw("body");
            $invalidRequest->execute();
            $output[] = new Result(false, "raw GET body was accepted");
        } catch (RequestException) {
            $output[] = new Result(true, "tested raw GET body rejection");
        }
        return $output;
    }


    public function setHeaders()
    {
        $request = new Request(RECEIVER_HTTP);
        $headers = $request->setHeaders();
        $headers->addCookie(new Cookie("key", "value"));
        $headers->addCookie(new Cookie("second", "cookie"));
        $modifiedSince = time() + 10;
        $headers->setIfModifiedSince($modifiedSince);
        $headers->setReferer("http://www.example.com");
        $headers->setUserAgent("Google Chrome");
        $headers->addCustomHeader("Content-Type", "application/json");
        $headers->addCustomHeader("X-Requester-Test", "first");
        $response = $request->execute();
        $payload = json_decode($response->getBody(), true);
        $receivedHeaders = $payload["headers"];
        $output = [];
        $output[] = new Result(
            $receivedHeaders["Cookie"] == "key=value; second=cookie" &&
            strtotime(
                $receivedHeaders["If-Modified-Since"]
            ) == $modifiedSince &&
            $receivedHeaders["Referer"] == "http://www.example.com" &&
            $receivedHeaders["User-Agent"] == "Google Chrome" &&
            $receivedHeaders["Content-Type"] == "application/json" &&
            $receivedHeaders["X-Requester-Test"] == "first",
            "tested accumulated headers"
        );

        try {
            $headers->addCustomHeader(" User-Agent ", "other");
            $output[] = new Result(false, "covered header was accepted");
        } catch (RequestException) {
            $output[] = new Result(true, "tested covered header rejection");
        }
        return $output;
    }


    public function setSSL()
    {
        $output = [];
        $request = new Request(RECEIVER_HTTPS);
        $output[] = new Result(
            $request->setSSL(TEST_CA_CERTIFICATE) instanceof SSL,
            "tested CA bundle"
        );

        try {
            (new Request(
                RECEIVER_HTTPS
            ))->setSSL(RECEIVER_FOLDER . "/missing-ca.pem");
            $output[] = new Result(false, "missing CA bundle was accepted");
        } catch (\Lucinda\URL\Exceptions\FileNotFoundException) {
            $output[] = new Result(true, "tested missing CA bundle rejection");
        }

        try {
            $invalidRequest = new Request(RECEIVER_HTTP);
            $invalidRequest->setSSL(TEST_CA_CERTIFICATE);
            $invalidRequest->prepare();
            $output[] = new Result(
                false,
                "SSL configuration on HTTP was accepted"
            );
        } catch (RequestException) {
            $output[] = new Result(true, "tested SSL on HTTP rejection");
        }
        return $output;
    }


    public function setCustomOption()
    {
        $output = [];
        $request = new Request(RECEIVER_HTTP);
        $request->setCustomOption(CURLOPT_PRIVATE, "private data");
        $response = $request->execute();
        $output[] = new Result(
            $response->getCustomOption(CURLINFO_PRIVATE) == "private data",
            "tested custom option"
        );

        try {
            $request->setCustomOption(CURLOPT_URL, RECEIVER_HTTP);
            $output[] = new Result(false, "covered option was accepted");
        } catch (RequestException) {
            $output[] = new Result(true, "tested covered option rejection");
        }
        return $output;
    }

    public function getConnection()
    {
        $request = new Request(RECEIVER_HTTP);
        return new Result($request->getConnection() instanceof Connection);
    }


    public function prepare()
    {
        $output = [];
        $request = new Request(RECEIVER_HTTPS);
        $request->prepare();
        $property = new \ReflectionProperty(Request::class, "isSSL");
        $output[] = new Result(
            !$property->getValue($request),
            "tested system CA trust by default"
        );

        foreach (
            [
                [-1, 1000, "negative redirect limit"],
                [0, -1, "negative timeout"]
            ] as $scenario
        ) {
            try {
                (new Request(
                    RECEIVER_HTTP
                ))->prepare($scenario[0], $scenario[1]);
                $output[] = new Result(false, $scenario[2] . " was accepted");
            } catch (RequestException) {
                $output[] = new Result(
                    true,
                    "tested " . $scenario[2] . " rejection"
                );
            }
        }

        try {
            (new Request())->prepare();
            $output[] = new Result(false, "missing URL was accepted");
        } catch (RequestException) {
            $output[] = new Result(true, "tested missing URL rejection");
        }
        return $output;
    }

    public function setReturnTransfer()
    {
        $request = new Request(RECEIVER_HTTP);
        $request->setReturnTransfer(false);
        $property = new \ReflectionProperty(Request::class, "returnTransfer");
        return new Result(
            $property->getValue($request) === false,
            "tested return-transfer state"
        );
    }

    public function execute()
    {
        $output = [];

        // perform a HTTP request
        $request = new Request(RECEIVER_HTTP);
        $request->setReturnTransfer(true);
        $response = $request->execute();
        $payload = json_decode($response->getBody(), true);
        $output[] = new Result(
            $response->getStatusCode() == 200 && $payload["body"] == "OK",
            "tested HTTP"
        );

        // perform a HTTP request
        $request = new Request(RECEIVER_HTTP);
        $request->setReturnTransfer(false);
        ob_start();
        $response = $request->execute();
        ob_end_clean();
        $output[] = new Result(
            $response->getStatusCode() == 200 && $response->getBody() == "1",
            "tested HTTP no body"
        );

        // perform a HTTPs request
        $request = new Request(RECEIVER_HTTPS);
        $response = $request->execute();
        $payload = json_decode($response->getBody(), true);
        $output[] = new Result(
            $response->getStatusCode() == 200 && $payload["body"] == "OK",
            "tested HTTPS"
        );

        $request = new Request(RECEIVER_HTTP . "?redirect=1");
        $response = $request->execute();
        $output[] = new Result(
            $response->getStatusCode() === 302,
            "tested redirects disabled"
        );

        try {
            (new Request("http://127.0.0.1:1/"))->execute(0, 100);
            $output[] = new Result(false, "connection failure was ignored");
        } catch (ResponseException) {
            $output[] = new Result(true, "tested connection failure");
        }

        return $output;
    }
}

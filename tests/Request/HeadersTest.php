<?php

namespace Test\Lucinda\URL\Request;

use Lucinda\URL\Request;
use Lucinda\URL\Cookies\Cookie;
use Lucinda\UnitTest\Result;

class HeadersTest
{
    public function setIfModifiedSince()
    {
        $timestamp = time() + 60;
        $request = new Request(RECEIVER_HTTP);
        $request->setHeaders()->setIfModifiedSince($timestamp);
        $payload = json_decode($request->execute()->getBody(), true);
        return new Result(
            strtotime(
                $payload["headers"]["If-Modified-Since"] ?? ""
            ) === $timestamp,
            "tested If-Modified-Since header"
        );
    }


    public function setIfUnmodifiedSince()
    {
        $timestamp = time() + 60;
        $request = new Request(RECEIVER_HTTP);
        $request->setHeaders()->setIfUnmodifiedSince($timestamp);
        $payload = json_decode($request->execute()->getBody(), true);
        return new Result(
            strtotime(
                $payload["headers"]["If-Unmodified-Since"] ?? ""
            ) === $timestamp,
            "tested If-Unmodified-Since header"
        );
    }


    public function setUserAgent()
    {
        $request = new Request(RECEIVER_HTTP);
        $request->setHeaders()->setUserAgent("Requester Test");
        $payload = json_decode($request->execute()->getBody(), true);
        return new Result(
            $payload["headers"]["User-Agent"] === "Requester Test",
            "tested User-Agent header"
        );
    }


    public function setReferer()
    {
        $request = new Request(RECEIVER_HTTP);
        $request->setHeaders()->setReferer("https://example.com/source");
        $payload = json_decode($request->execute()->getBody(), true);
        return new Result(
            $payload["headers"]["Referer"] === "https://example.com/source",
            "tested Referer header"
        );
    }


    public function addCookie()
    {
        $request = new Request(RECEIVER_HTTP);
        $headers = $request->setHeaders();
        $headers->addCookie(new Cookie("first", "one"));
        $headers->addCookie(new Cookie("second", "two"));
        $payload = json_decode($request->execute()->getBody(), true);
        return new Result(
            $payload["headers"]["Cookie"] === "first=one; second=two",
            "tested Cookie header"
        );
    }


    public function addCustomHeader()
    {
        $request = new Request(RECEIVER_HTTP);
        $headers = $request->setHeaders();
        $headers->addCustomHeader("X-First", "one");
        $headers->addCustomHeader("X-Second", "two");
        $payload = json_decode($request->execute()->getBody(), true);
        return new Result(
            $payload["headers"]["X-First"] === "one"
                && $payload["headers"]["X-Second"] === "two",
            "tested accumulated custom headers"
        );
    }
}

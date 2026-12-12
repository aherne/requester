<?php

namespace Test\Lucinda\URL\Cookies;

use Lucinda\URL\Cookies\Cookie;
use Lucinda\UnitTest\Result;
use Lucinda\URL\Cookies\CookieHeader;

class CookieHeaderTest
{
    public function encrypt()
    {
        $cookie = new Cookie("name", "value");
        $cookie->setDomain("example.com");
        $cookie->setSubdomainsIncluded(true);
        $cookie->setPath("/");
        $cookie->setMaxAge(10);
        $cookie->setSecuredByHTTPheaders();
        $cookie->setSecuredByHTTPS();

        $cookieFile = new CookieHeader();
        return new Result(
            $cookieFile->encrypt(
                $cookie
            ) == "name=value; Domain=example.com; Path=/; " .
                "Max-Age=10; Secure; HttpOnly"
        );
    }


    public function decrypt()
    {
        $output = [];
        $cookieFile = new CookieHeader();
        $cookie = $cookieFile->decrypt(
            "__Secure-name=value; Domain=example.com; Path=/; " .
                "Max-Age=10; Secure; HttpOnly"
        );
        $output[] = new Result(
            $cookie->getName() == "__Secure-name" &&
            $cookie->getValue() == "value" &&
            $cookie->getDomain() == "example.com" &&
            $cookie->getPath() == "/" &&
            $cookie->getMaxAge() == 10 &&
            $cookie->isSecuredByHttpHeaders() == true &&
            $cookie->isSecuredByHttps() == true,
            "tested valid header"
        );

        $cookie = $cookieFile->decrypt(
            "token=a=b=c; SameSite=Lax; SECURE; HTTPONLY"
        );
        $output[] = new Result(
            $cookie->getValue() === "a=b=c"
            && $cookie->isSecuredByHttps()
            && $cookie->isSecuredByHttpHeaders(),
            "tested embedded equals and case-insensitive flags"
        );

        foreach (["missing-separator", "=value"] as $invalidCookie) {
            try {
                $cookieFile->decrypt($invalidCookie);
                $output[] = new Result(
                    false,
                    "malformed Set-Cookie header was accepted"
                );
            } catch (\Lucinda\URL\Exceptions\Cookies\CookieHeaderException) {
                $output[] = new Result(
                    true,
                    "tested malformed Set-Cookie rejection"
                );
            }
        }
        return $output;
    }
}

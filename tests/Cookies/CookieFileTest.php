<?php

namespace Test\Lucinda\URL\Cookies;

use Lucinda\URL\Cookies\CookieFile;
use Lucinda\URL\Cookies\Cookie;
use Lucinda\UnitTest\Result;

class CookieFileTest
{
    public function encrypt()
    {
        $cookie = new Cookie("name", "value");
        $cookie->setDomain("example.com");
        $cookie->setPath("/");
        $cookie->setMaxAge(10);
        $cookie->setSecuredByHTTPheaders();
        $cookie->setSecuredByHTTPS();
        $cookie->setSubdomainsIncluded(true);

        $cookieFile = new CookieFile();
        $parts = explode("\t", $cookieFile->encrypt($cookie));
        return new Result(
            $parts[0] == "#HttpOnly_example.com" &&
            $parts[1] == "TRUE" &&
            $parts[2] == "/" &&
            $parts[3] == "TRUE" &&
            (int) $parts[4] >= time() + 9 &&
            (int) $parts[4] <= time() + 10 &&
            $parts[5] == "name" &&
            $parts[6] == "value"
        );
    }


    public function decrypt()
    {
        $output = [];
        $cookieFile = new CookieFile();
        $cookie = $cookieFile->decrypt(
            "#HttpOnly_example.com	TRUE	/	TRUE	" . (time() + 10) . "	name	value"
        );
        $output[] = new Result(
            $cookie->getName() == "name" &&
            $cookie->getValue() == "value" &&
            $cookie->getDomain() == "example.com" &&
            $cookie->isSubdomainsIncluded() == true &&
            $cookie->getPath() == "/" &&
            $cookie->getMaxAge() >= 9 &&
            $cookie->getMaxAge() <= 10 &&
            $cookie->isSecuredByHttpHeaders() == true &&
            $cookie->isSecuredByHttps() == true,
            "tested valid Netscape entry"
        );

        try {
            $cookieFile->decrypt("invalid\tcookie");
            $output[] = new Result(
                false,
                "malformed Netscape entry was accepted"
            );
        } catch (\Lucinda\URL\Exceptions\Cookies\CookieFileException) {
            $output[] = new Result(
                true,
                "tested malformed Netscape entry rejection"
            );
        }
        return $output;
    }
}

<?php

namespace Test\Lucinda\URL;

use Lucinda\URL\Request;
use Lucinda\UnitTest\Result;
use Lucinda\URL\Cookies\Cookie;
use Lucinda\URL\Cookies;
use Lucinda\URL\Cookies\CookieFile;
use Lucinda\URL\Exceptions\FileNotFoundException;

class CookiesTest
{
    private $file;

    public function __construct()
    {
        $this->file = RECEIVER_FOLDER . "/cookies.txt";
    }

    public function startNewSession()
    {
        file_put_contents($this->file, "");

        $request = new Request(RECEIVER_HTTP);
        $cookies = new Cookies($request->getConnection());
        $cookies->setFileToRead($this->file);
        $cookies->setFileToWrite($this->file);
        $request->execute();
        $cookies1 = $cookies->getAll();
        $cookies->flushAll();

        $request = new Request(RECEIVER_HTTP);
        $cookies = new Cookies($request->getConnection());
        $cookies->startNewSession(); // simulates browser restart
        $cookies->setFileToRead($this->file);
        $cookies->setFileToWrite($this->file);
        $request->execute();
        $cookies2 = $cookies->getAll();
        $cookies->flushAll();

        unlink($this->file);

        $cookieFile = new CookieFile();
        return new Result(
            $cookieFile->encrypt(
                $cookies1[0]
            ) != $cookieFile->encrypt($cookies2[0])
        );
    }


    public function setFileToRead()
    {
        try {
            $request = new Request(RECEIVER_HTTP);
            (new Cookies(
                $request->getConnection()
            ))->setFileToRead(RECEIVER_FOLDER . "/missing-cookies.txt");
            return new Result(false, "missing cookie input file was accepted");
        } catch (FileNotFoundException) {
            return new Result(
                true,
                "tested missing cookie input file rejection"
            );
        }
    }


    public function setFileToWrite()
    {
        try {
            $request = new Request(RECEIVER_HTTP);
            (new Cookies(
                $request->getConnection()
            ))->setFileToWrite(RECEIVER_FOLDER . "/missing-cookie-jar.txt");
            return new Result(false, "missing cookie output file was accepted");
        } catch (FileNotFoundException) {
            return new Result(
                true,
                "tested missing cookie output file rejection"
            );
        }
    }

    public function write()
    {
        file_put_contents($this->file, "");

        $request = new Request(RECEIVER_HTTP);
        $cookies = new Cookies($request->getConnection());

        /* "test" is imported immediately via CURLOPT_COOKIELIST.  */
        $cookies->write(new Cookie("test", "me"));
        // The list of cookies in cookies.txt will not be imported until right
        // before a transfer is performed. Cookies in the list that have the
        // same hostname, path and name as in "test" are skipped. That is
        // because libcurl has already imported "test" and it's considered a
        // "live" cookie. A live cookie will not be replaced by one read from a
        // file.
        $cookies->setFileToRead($this->file);
        // Cookies are exported after curl_easy_cleanup is called. The server
        // may have added, deleted or modified cookies by then. The cookies that
        // were skipped on import are not exported.
        $cookies->setFileToWrite($this->file);
        /* cookies imported from cookies.txt */
        $response = $request->execute();
        /* cookies exported to cookies.txt */
        $cookies->flushAll();
        $cookies->reloadAll();
        $contents = file_get_contents($this->file);

        unlink($this->file);
        // && strpos($response->getBody(), '"Cookie":"test=me"')
        return new Result(strpos($contents, "test\tme"));
    }

    public function flushAll()
    {
        file_put_contents($this->file, "");
        $request = new Request(RECEIVER_HTTP);
        $cookies = new Cookies($request->getConnection());
        $cookies->setFileToWrite($this->file);
        $cookies->write(new Cookie("flush", "value"));
        $cookies->flushAll();
        $contents = file_get_contents($this->file);
        unlink($this->file);
        return new Result(
            strpos($contents, "flush\tvalue") !== false,
            "tested cookie-jar flush"
        );
    }

    public function reloadAll()
    {
        $initialCookie = new Cookie("initial", "value");
        $initialCookie->setDomain("127.0.0.1");
        $initialCookie->setMaxAge(3600);
        $cookieFile = new CookieFile();
        file_put_contents(
            $this->file,
            $cookieFile->encrypt($initialCookie) . PHP_EOL
        );

        $request = new Request(RECEIVER_HTTP);
        $cookies = new Cookies($request->getConnection());
        $cookies->setFileToRead($this->file);
        $request->execute();

        $reloadedCookie = new Cookie("reloaded", "value");
        $reloadedCookie->setDomain("127.0.0.1");
        $reloadedCookie->setMaxAge(3600);
        file_put_contents(
            $this->file,
            $cookieFile->encrypt($reloadedCookie) . PHP_EOL,
            FILE_APPEND
        );
        $cookies->reloadAll();
        $request->execute();
        $reloaded = $cookies->getAll();
        unlink($this->file);

        $reloadedNames = array_map(
            static fn (Cookie $item): string => $item->getName(),
            $reloaded
        );
        return new Result(
            in_array(
                "initial",
                $reloadedNames,
                true
            ) && in_array("reloaded", $reloadedNames, true),
            "tested cookie-file reload"
        );
    }

    public function deleteSession()
    {
        file_put_contents($this->file, "");

        $request = new Request(RECEIVER_HTTP);
        $cookies = new Cookies($request->getConnection());
        $cookies->setFileToRead($this->file);
        $cookies->setFileToWrite($this->file);
        $request->execute();
        $cookies1 = $cookies->getAll();
        $cookies->deleteSession();
        $cookies2 = $cookies->getAll();

        unlink($this->file);

        return new Result(empty($cookies2) && !empty($cookies1));
    }

    public function deleteAll()
    {
        file_put_contents($this->file, "");

        $request = new Request(RECEIVER_HTTP);
        $cookies = new Cookies($request->getConnection());
        $cookies->write(new Cookie("test", "me"));
        $cookies->setFileToRead($this->file);
        $cookies->setFileToWrite($this->file);
        $request->execute();
        $cookies1 = $cookies->getAll();
        $cookies->deleteAll();
        $cookies2 = $cookies->getAll();

        unlink($this->file);

        return new Result(empty($cookies2) && !empty($cookies1));
    }

    public function getAll()
    {
        file_put_contents($this->file, "");

        $request = new Request(RECEIVER_HTTP);
        $cookies = new Cookies($request->getConnection());
        $cookies->setFileToRead($this->file);
        $cookies->setFileToWrite($this->file);
        $request->execute();
        $cookies1 = $cookies->getAll();

        unlink($this->file);

        $cookieFile = new CookieFile();
        return new Result(
            !empty(
                $cookies1
            ) && str_contains($cookieFile->encrypt($cookies1[0]), "PHPSESSID")
        );
    }
}

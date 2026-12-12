<?php

namespace Test\Lucinda\URL;

use Lucinda\URL\SharedRequest;
use Lucinda\URL\Request;
use Lucinda\UnitTest\Result;
use Lucinda\URL\Cookies;
use Lucinda\URL\Cookies\CookieFile;

class SharedRequestTest
{
    public function add()
    {
        $cookieFilePath = RECEIVER_FOLDER . DIRECTORY_SEPARATOR
            . "shared-cookies.txt";
        file_put_contents($cookieFilePath, "");
        $sharedRequest = new SharedRequest();

        $request1 = new Request(RECEIVER_HTTP);
        $sharedRequest->add($request1);
        $cookies1 = new Cookies($request1->getConnection());
        $cookies1->setFileToRead($cookieFilePath);
        $request1->execute();

        $request2 = new Request(RECEIVER_HTTP);
        $sharedRequest->add($request2);
        $cookies2 = new Cookies($request2->getConnection());
        $cookies2->setFileToRead($cookieFilePath);
        $request2->execute();

        $firstRequestCookies = $cookies1->getAll();
        $secondRequestCookies = $cookies2->getAll();
        if ($firstRequestCookies === [] || $secondRequestCookies === []) {
            unlink($cookieFilePath);
            return new Result(false, "shared cookie list is empty");
        }

        $cookieFile = new CookieFile();
        $result = new Result(
            $cookieFile->encrypt(
                $firstRequestCookies[0]
            ) === $cookieFile->encrypt($secondRequestCookies[0])
        );
        unlink($cookieFilePath);
        return $result;
    }
}

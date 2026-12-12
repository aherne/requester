<?php

namespace Test\Lucinda\URL\Request;

use Lucinda\URL\Request;
use Lucinda\UnitTest\Result;
use Lucinda\URL\Exceptions\FileNotFoundException;

class SSLTest
{
    public function setCertificate()
    {
        $output = [];
        $request = new Request(RECEIVER_HTTPS);
        $ssl = $request->setSSL(TEST_CA_CERTIFICATE);
        $ssl->setCertificate(TEST_CLIENT_CERTIFICATE);
        $output[] = new Result(true, "tested certificate option accepted");

        try {
            $ssl->setCertificate(RECEIVER_FOLDER . "/missing-certificate.pem");
            $output[] = new Result(false, "missing certificate was accepted");
        } catch (FileNotFoundException) {
            $output[] = new Result(
                true,
                "tested missing certificate rejection"
            );
        }
        return $output;
    }


    public function setPrivateKey()
    {
        $output = [];
        $request = new Request(RECEIVER_HTTPS);
        $ssl = $request->setSSL(TEST_CA_CERTIFICATE);
        $ssl->setCertificate(TEST_CLIENT_CERTIFICATE);
        $ssl->setPrivateKey(
            TEST_CLIENT_PRIVATE_KEY,
            TEST_CLIENT_PRIVATE_KEY_PASSWORD
        );
        $output[] = new Result(true, "tested private-key option accepted");

        try {
            $ssl->setPrivateKey(RECEIVER_FOLDER . "/missing-private-key.pem");
            $output[] = new Result(false, "missing private key was accepted");
        } catch (FileNotFoundException) {
            $output[] = new Result(
                true,
                "tested missing private key rejection"
            );
        }
        return $output;
    }
}

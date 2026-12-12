<?php

namespace Test\Lucinda\URL\Request;

use Lucinda\URL\Request;
use Lucinda\URL\Request\Method;
use Lucinda\UnitTest\Result;
use Lucinda\URL\Exceptions\FileNotFoundException;

class ParametersTest
{
    public function add()
    {
        $request = new Request(RECEIVER_HTTP);
        $request->setMethod(Method::POST);
        $parameters = $request->setParameters();
        $parameters->add("a", "b");
        $parameters->add("c", "d");
        $response = $request->execute();
        $payload = json_decode($response->getBody(), true);
        return new Result($payload["request"] == ["a" => "b", "c" => "d"]);
    }


    public function addFile()
    {
        $output = [];
        $request = new Request(RECEIVER_HTTP);
        $request->setMethod(Method::POST);
        $parameters = $request->setParameters();
        $parameters->add("a", "b");
        $parameters->addFile(
            "c",
            dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . "composer.json",
            "composer"
        );
        $response = $request->execute();
        $payload = json_decode($response->getBody(), true);
        $output[] = new Result(
            isset(
                $payload["files"]["c"]["name"]
            ) && $payload["files"]["c"]["name"] == "composer",
            "tested file parameter"
        );

        try {
            $parameters->addFile(
                "missing",
                RECEIVER_FOLDER . "/missing-upload.txt"
            );
            $output[] = new Result(
                false,
                "missing parameter file was accepted"
            );
        } catch (FileNotFoundException) {
            $output[] = new Result(
                true,
                "tested missing parameter file rejection"
            );
        }
        return $output;
    }
}

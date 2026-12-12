<?php

namespace Test\Lucinda\URL;

use Test\Lucinda\URL\Support\FileTransferProgress;
use Lucinda\URL\FileUpload;
use Lucinda\URL\Exceptions\FileNotFoundException;
use Lucinda\URL\Connection\Single as Connection;
use Lucinda\URL\Request\Method;
use Lucinda\URL\Exceptions\Request\Exception as RequestException;
use Lucinda\URL\Request\Proxy;
use Lucinda\URL\Request\Headers;
use Lucinda\URL\Request\SSL;
use Lucinda\UnitTest\Result;

class FileUploadTest
{
    private $sourceFilePath;
    private $destinationFilePath;
    private $progressHandler;
    private $object;

    public function __construct()
    {
        $this->sourceFilePath = dirname(
            __DIR__
        ) . DIRECTORY_SEPARATOR . "composer.json";
        $this->destinationFilePath = RECEIVER_FOLDER . "/upload.json";
        $this->progressHandler = new FileTransferProgress();
        $this->object = new FileUpload(RECEIVER_HTTP);
    }

    public function setMethod()
    {
        $this->object->setMethod(Method::PUT);
        $property = new \ReflectionProperty(
            \Lucinda\URL\Request::class,
            "method"
        );
        $output = [
            new Result(
                $property->getValue($this->object) === Method::PUT,
                "tested PUT method state"
            )
        ];
        try {
            (new FileUpload(RECEIVER_HTTP))->setMethod(Method::GET);
            $output[] = new Result(
                false,
                "unsupported upload method was accepted"
            );
        } catch (RequestException) {
            $output[] = new Result(
                true,
                "tested unsupported upload method rejection"
            );
        }
        return $output;
    }


    public function setFile()
    {
        $this->object->setFile($this->sourceFilePath);
        $property = new \ReflectionProperty(FileUpload::class, "fileHandle");
        $output = [
            new Result(
                is_resource($property->getValue($this->object)),
                "tested upload source handle"
            )
        ];
        try {
            (new FileUpload(
                RECEIVER_HTTP
            ))->setFile(RECEIVER_FOLDER . "/missing-upload.txt");
            $output[] = new Result(false, "missing upload source was accepted");
        } catch (FileNotFoundException) {
            $output[] = new Result(
                true,
                "tested missing upload source rejection"
            );
        }
        return $output;
    }


    public function setParameters()
    {
        try {
            (new FileUpload(RECEIVER_HTTP))->setParameters(["a" => "b"]);
            return new Result(false, "upload parameters were accepted");
        } catch (RequestException) {
            return new Result(true, "tested upload parameter rejection");
        }
    }


    public function setRaw()
    {
        $object = new FileUpload(RECEIVER_HTTP);
        $object->setMethod(Method::POST);
        $object->setRaw(file_get_contents($this->sourceFilePath));
        $object->execute();
        $json = json_decode(
            file_get_contents($this->destinationFilePath),
            true
        );
        unlink($this->destinationFilePath);
        return new Result(
            $json["name"] == "lucinda/requester",
            "tested upload"
        );
    }


    public function setCustomOption()
    {
        try {
            $this->object->setCustomOption(CURLOPT_INFILESIZE, 1);
            return new Result(false, "covered upload option was accepted");
        } catch (RequestException) {
            return new Result(true, "tested covered upload option rejection");
        }
    }


    public function setProgressHandler()
    {
        $this->object->setProgressHandler($this->progressHandler);
        $upload = new FileUpload(RECEIVER_HTTP);
        $progress = new FileTransferProgress();
        $upload->setMethod(Method::PUT);
        $upload->setFile($this->sourceFilePath);
        $upload->setProgressHandler($progress);
        $upload->execute();
        unlink($this->destinationFilePath);
        return new Result(
            $progress->getChunks() !== [],
            "tested upload progress callback"
        );
    }


    public function prepare()
    {
        $this->object->prepare();
        $output = [new Result(true, "tested valid upload")];

        try {
            $upload = new FileUpload(RECEIVER_HTTP);
            $upload->setMethod(Method::PUT);
            $upload->prepare();
            $output[] = new Result(
                false,
                "PUT upload without source was accepted"
            );
        } catch (RequestException) {
            $output[] = new Result(true, "tested missing PUT source rejection");
        }

        try {
            $upload = new FileUpload(RECEIVER_HTTP);
            $upload->setMethod(Method::POST);
            $upload->setRaw("body");
            $upload->setFile($this->sourceFilePath);
            $upload->prepare();
            $output[] = new Result(
                false,
                "POST upload with file handle was accepted"
            );
        } catch (RequestException) {
            $output[] = new Result(
                true,
                "tested file handle on POST rejection"
            );
        }
        return $output;
    }


    public function setURL()
    {
        $upload = new FileUpload();
        $upload->setURL(RECEIVER_HTTP);
        $property = new \ReflectionProperty(\Lucinda\URL\Request::class, "url");
        return new Result(
            $property->getValue($upload) === RECEIVER_HTTP,
            "tested inherited URL state"
        );
    }

    public function setProxy()
    {
        return new Result(
            $this->object->setProxy() instanceof Proxy,
            "tested inherited proxy configurator"
        );
    }


    public function setHeaders()
    {
        return new Result(
            $this->object->setHeaders() instanceof Headers,
            "tested inherited header configurator"
        );
    }


    public function setSSL()
    {
        $upload = new FileUpload(RECEIVER_HTTPS);
        return new Result(
            $upload->setSSL(TEST_CA_CERTIFICATE) instanceof SSL,
            "tested inherited SSL configurator"
        );
    }

    public function setReturnTransfer()
    {
        $this->object->setReturnTransfer(true);
        $property = new \ReflectionProperty(
            \Lucinda\URL\Request::class,
            "returnTransfer"
        );
        return new Result(
            $property->getValue($this->object) === true,
            "tested inherited return-transfer state"
        );
    }

    public function execute()
    {
        $this->object->execute();
        $output = [];
        $output[] = new Result(
            sizeof($this->progressHandler->getChunks()) > 0,
            "tested progress handler"
        );
        $json = json_decode(
            file_get_contents($this->destinationFilePath),
            true
        );
        unlink($this->destinationFilePath);
        $output[] = new Result(
            $json["name"] == "lucinda/requester",
            "tested upload"
        );
        return $output;
    }


    public function getConnection()
    {
        return new Result(
            $this->object->getConnection() instanceof Connection,
            "tested inherited connection access"
        );
    }
}

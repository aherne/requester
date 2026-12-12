<?php

namespace Test\Lucinda\URL;

use Test\Lucinda\URL\Support\FileTransferProgress;
use Lucinda\UnitTest\Result;
use Lucinda\URL\FileDownload;
use Lucinda\URL\Connection\Single as Connection;
use Lucinda\URL\Request\Method;
use Lucinda\URL\Request\Proxy;
use Lucinda\URL\Request\Headers;
use Lucinda\URL\Request\SSL;
use Lucinda\URL\Exceptions\Request\Exception as RequestException;
use Lucinda\URL\Response\Progress;

class FileDownloadTest
{
    private $filePath;
    private $progressHandler;
    private $object;

    public function __construct()
    {
        $this->filePath = dirname(
            __DIR__
        ) . DIRECTORY_SEPARATOR . "download.json";
        $this->progressHandler = new FileTransferProgress();
        $this->object = new FileDownload(RECEIVER_HTTP);
    }

    public function setMethod()
    {
        $this->object->setMethod(Method::GET);
        $property = new \ReflectionProperty(
            \Lucinda\URL\Request::class,
            "method"
        );
        $output = [
            new Result(
                $property->getValue($this->object) === Method::GET,
                "tested GET method state"
            )
        ];
        try {
            (new FileDownload(RECEIVER_HTTP))->setMethod(Method::POST);
            $output[] = new Result(
                false,
                "unsupported download method was accepted"
            );
        } catch (RequestException) {
            $output[] = new Result(
                true,
                "tested unsupported download method rejection"
            );
        }
        return $output;
    }


    public function setFile()
    {
        $this->object->setFile($this->filePath);
        $property = new \ReflectionProperty(FileDownload::class, "fileHandle");
        return new Result(
            is_resource($property->getValue($this->object)),
            "tested download destination handle"
        );
    }


    public function setCustomOption()
    {
        try {
            $this->object->setCustomOption(CURLOPT_BUFFERSIZE, 1024);
            return new Result(false, "covered download option was accepted");
        } catch (RequestException) {
            return new Result(true, "tested covered download option rejection");
        }
    }


    public function setProgressHandler()
    {
        $this->object->setProgressHandler($this->progressHandler);
        $path = RECEIVER_FOLDER . DIRECTORY_SEPARATOR
            . "progress-download.json";
        $download = new FileDownload(RECEIVER_HTTP);
        $progress = new FileTransferProgress();
        $download->setFile($path);
        $download->setProgressHandler($progress);
        $download->execute();
        unlink($path);
        return new Result(
            $progress->getChunks() !== [],
            "tested download progress callback"
        );
    }


    public function prepare()
    {
        $this->object->prepare();
        $output = [new Result(true, "tested valid download")];
        try {
            (new FileDownload(RECEIVER_HTTP))->prepare();
            $output[] = new Result(
                false,
                "download without destination was accepted"
            );
        } catch (RequestException) {
            $output[] = new Result(
                true,
                "tested missing download destination rejection"
            );
        }
        return $output;
    }


    public function setURL()
    {
        $download = new FileDownload();
        $download->setURL(RECEIVER_HTTP);
        $property = new \ReflectionProperty(\Lucinda\URL\Request::class, "url");
        return new Result(
            $property->getValue($download) === RECEIVER_HTTP,
            "tested inherited URL state"
        );
    }


    public function setParameters()
    {
        try {
            (new FileDownload(RECEIVER_HTTP))->setParameters(["a" => "b"]);
            return new Result(false, "download parameters were accepted");
        } catch (RequestException) {
            return new Result(true, "tested download parameter rejection");
        }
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
        $download = new FileDownload(RECEIVER_HTTPS);
        return new Result(
            $download->setSSL(TEST_CA_CERTIFICATE) instanceof SSL,
            "tested inherited SSL configurator"
        );
    }


    public function setReturnTransfer()
    {
        $this->object->setReturnTransfer(false);
        $property = new \ReflectionProperty(
            \Lucinda\URL\Request::class,
            "returnTransfer"
        );
        return new Result(
            $property->getValue($this->object) === false,
            "tested inherited return-transfer state"
        );
    }


    public function execute()
    {
        $this->object->setURL(RECEIVER_HTTP . "?redirect=1");
        $response = $this->object->execute(1);
        $output = [];
        $output[] = new Result(
            sizeof($this->progressHandler->getChunks()) > 0,
            "tested progress handler"
        );
        $json = json_decode(file_get_contents($this->filePath), true);
        unlink($this->filePath);
        $output[] = new Result($json["body"] == "OK", "tested download");
        $output[] = new Result(
            $response->getStatusCode() == 200 && str_ends_with(
                $response->getURL(),
                "redirect=0"
            ),
            "tested redirects"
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

    public function setRaw()
    {
        $download = new FileDownload(RECEIVER_HTTP);
        $download->setRaw("ignored");
        $property = new \ReflectionProperty(
            \Lucinda\URL\Request::class,
            "isPOST"
        );
        return new Result(
            $property->getValue($download) === false,
            "tested raw body no-op"
        );
    }
}

<?php

namespace Lucinda\URL;

use Lucinda\URL\Exceptions\FileNotFoundException;
use Lucinda\URL\Exceptions\Request\Exception as RequestException;
use Lucinda\URL\Request\Method;
use Lucinda\URL\Response\Progress;
use Lucinda\URL\Request\Parameters;

/**
 * Encapsulates a file upload via a POST/PUT HTTP/HTTPS request
 */
final class FileUpload extends Request
{
    private const ADDITIONAL_COVERED_OPTIONS = [
        CURLOPT_INFILE => "setFile",
        CURLOPT_INFILESIZE => "setFile",
        CURLOPT_UPLOAD => "setMethod",
        CURLOPT_POSTFIELDS => "setRaw",
        CURLOPT_BUFFERSIZE => "setProgressHandler",
        CURLOPT_NOPROGRESS => "setProgressHandler",
        CURLOPT_PROGRESSFUNCTION => "setProgressHandler"
    ];
    /**
     * File stream retained during the upload or download lifecycle
     *
     * @var mixed
     */
    private mixed $fileHandle = null;

    /**
     * {@inheritDoc}
     *
     * @see \Lucinda\URL\Request::__destruct()
     */
    public function __destruct()
    {
        if ($this->fileHandle) {
            fclose($this->fileHandle);
        }
    }

    /**
     * {@inheritDoc}
     *
     * @throws RequestException
     * @see    \Lucinda\URL\Request::setMethod()
     */
    public function setMethod(Method $method): void
    {
        if (!in_array($method, [Method::POST, Method::PUT], true)) {
            throw new RequestException(
                "Unsupported request method: " . $method->value
            );
        }
        parent::setMethod($method);
    }

    /**
     * Sets location of file to be uploaded using PUT
     *
     * @param string $path Filesystem path inspected or loaded by this operation
     * @throws FileNotFoundException If the selected file is missing or cannot
     * be read
     */
    public function setFile(string $path): void
    {
        if (!file_exists($path)) {
            throw new FileNotFoundException($path);
        }
        $fileHandle = fopen($path, "r");
        if ($fileHandle === false) {
            throw new RequestException(
                "Unable to open upload source: " . $path
            );
        }
        $this->fileHandle = $fileHandle;
        $this->connection->setOption(CURLOPT_INFILE, $this->fileHandle);
        $this->connection->setOption(CURLOPT_INFILESIZE, filesize($path));
    }

    /**
     * {@inheritDoc}
     *
     * @throws RequestException
     * @see    \Lucinda\URL\Request::setParameters()
     */
    public function setParameters(array $parameters = []): Parameters
    {
        throw new RequestException(
            "Using POST parameters for file upload is not " .
                "allowed: please use setRaw method instead!"
        );
    }

    /**
     * {@inheritDoc}
     *
     * @see \Lucinda\URL\Request::setCustomOption()
     */
    public function setCustomOption(int $curlopt, $value): void
    {
        if ($this->isProgressFunctionOption($curlopt)) {
            throw new RequestException(
                "Option already covered by setProgressHandler method!"
            );
        } elseif (isset(self::ADDITIONAL_COVERED_OPTIONS[$curlopt])) {
            throw new RequestException(
                "Option already covered by "
                    . self::ADDITIONAL_COVERED_OPTIONS[$curlopt] . " method!"
            );
        } elseif (isset(self::COVERED_OPTIONS[$curlopt])) {
            throw new RequestException(
                "Option already covered by "
                    . self::COVERED_OPTIONS[$curlopt] . " method!"
            );
        }
        $this->connection->setOption($curlopt, $value);
    }

    /**
     * Sets handler that will be used in tracking upload progress
     *
     * @param Progress $progressHandler Observer receiving transfer-size and
     * processed-byte updates
     */
    public function setProgressHandler(Progress $progressHandler): void
    {
        $this->connection->setOption(
            CURLOPT_BUFFERSIZE,
            $progressHandler->getBufferSize()
        );
        $this->connection->setOption(CURLOPT_NOPROGRESS, false);
        $this->connection->setOption(
            $this->getProgressFunctionOption(),
            function (
                $curl,
                int $downloadSize,
                int $downloaded,
                int $uploadSize,
                int $uploaded
            ) use ($progressHandler) {
                $progressHandler->handle($uploadSize, $uploaded);
                return 0;
            }
        );
    }

    /**
     * Selects the progress callback option supported by this cURL version
     *
     * @return int Supported cURL progress-callback option identifier
     */
    private function getProgressFunctionOption(): int
    {
        return defined("CURLOPT_XFERINFOFUNCTION")
            ? constant("CURLOPT_XFERINFOFUNCTION")
            : CURLOPT_PROGRESSFUNCTION;
    }

    /**
     * Tests whether the option configures a cURL progress callback
     *
     * @param int $curlopt Native cURL option identifier being inspected or
     * assigned
     * @return bool True when the option installs a transfer progress callback
     */
    private function isProgressFunctionOption(int $curlopt): bool
    {
        return $curlopt === CURLOPT_PROGRESSFUNCTION
            || (defined(
                "CURLOPT_XFERINFOFUNCTION"
            ) && $curlopt === constant("CURLOPT_XFERINFOFUNCTION"));
    }

    /**
     * {@inheritDoc}
     *
     * @see \Lucinda\URL\Request::prepare()
     */
    public function prepare(
        int $maxRedirectionsAllowed = 0,
        int $timeout = 300000
    ): void {
        parent::prepare($maxRedirectionsAllowed, $timeout);

        // signals that an upload is pending
        if (!$this->isPOST) {
            $this->connection->setOption(CURLOPT_UPLOAD, true);
        }
    }

    /**
     * {@inheritDoc}
     *
     * @see \Lucinda\URL\Request::validate()
     */
    protected function validate(): void
    {
        parent::validate();

        // validate PUT transfer
        if ($this->method == Method::PUT && !$this->fileHandle) {
            throw new RequestException(
                "PUT requests require usage of setFile method"
            );
        }
        if ($this->method != Method::PUT && $this->fileHandle) {
            throw new RequestException(
                "File handle requires PUT request method"
            );
        }
    }
}

<?php

namespace Lucinda\URL;

use Lucinda\URL\Exceptions\Request\Exception as RequestException;
use Lucinda\URL\Request\Method;
use Lucinda\URL\Request\Parameters;
use Lucinda\URL\Response\Progress;

/**
 * Encapsulates a file download via a GET HTTP/HTTPS request
 */
final class FileDownload extends Request
{
    private const ADDITIONAL_COVERED_OPTIONS = [
        CURLOPT_FILE => "setFile",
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
     * @throws RequestException
     * @see    \Lucinda\URL\Request::setMethod()
     */
    public function setMethod(Method $method): void
    {
        if ($method != Method::GET) {
            throw new RequestException(
                "Unsupported request method: " . $method->value
            );
        }
        parent::setMethod($method);
    }

    /**
     * Sets location where file will be downloaded
     *
     * @param string $path Filesystem path inspected or loaded by this operation
     * @throws RequestException If request settings or native transfer
     * processing are invalid
     */
    public function setFile(string $path): void
    {
        $fileHandle = fopen($path, "w+");
        if ($fileHandle === false) {
            throw new RequestException(
                "Unable to open download destination: " . $path
            );
        }
        $this->fileHandle = $fileHandle;
        $this->connection->setOption(CURLOPT_FILE, $this->fileHandle);
    }

    /**
     * {@inheritDoc}
     *
     * @throws RequestException
     * @see \Lucinda\URL\Request::setParameters()
     */
    public function setParameters(array $parameters = []): Parameters
    {
        throw new RequestException(
            "Using POST parameters for file download is not allowed"
        );
    }

    /**
     * Sets raw (binary) content to be uploaded using POST
     *
     * @param string $body Response body emitted to the caller
     */
    public function setRaw(string $body): void
    {
        // method not applicable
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
     * Sets handler that will be used in tracking download progress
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
                $progressHandler->handle($downloadSize, $downloaded);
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
        $this->validate();
        $this->configureConnection($maxRedirectionsAllowed, $timeout, false);
    }

    /**
     * {@inheritDoc}
     *
     * @see \Lucinda\URL\Request::validate()
     */
    protected function validate(): void
    {
        // validate url
        if (!$this->url) {
            throw new RequestException("Setting a URL is mandatory!");
        }

        if (!$this->fileHandle) {
            throw new RequestException(
                "Download requests require usage of setFile method"
            );
        }

        // validate SSL and sets certificate if missing
        if (!$this->isHTTPS() && $this->isSSL) {
            throw new RequestException("URL requested doesn't require SSL!");
        }
    }

    /**
     * {@inheritDoc}
     *
     * @see \Lucinda\URL\Request::execute()
     */
    public function execute(
        int $maxRedirectionsAllowed = 0,
        int $timeout = 300000
    ): Response {
        try {
            return parent::execute($maxRedirectionsAllowed, $timeout);
        } finally {
            if (is_resource($this->fileHandle)) {
                fclose($this->fileHandle);
            }
            $this->fileHandle = null;
        }
    }
}

<?php

namespace Test\Lucinda\URL\Support;

use Lucinda\URL\Response\Progress;

/**
 * Records transferred byte chunks for progress-observer assertions
 */
class FileTransferProgress implements Progress
{
    /**
     * Downloaded byte chunks recorded by the progress-observer double
     */
    private $chunks = [];

    /**
     * Returns the retained buffer size
     *
     * @return int Maximum buffered byte count passed through progress
     * notifications
     */
    public function getBufferSize(): int
    {
        return 128;
    }

    /**
     * Captures one response-header line and resets state for a new HTTP
     * response
     *
     * @param int $totalSize Total transfer size reported by the native client
     * @param int $processedSize Bytes processed so far by the native client
     * @return void
     */
    public function handle(int $totalSize, int $processedSize): void
    {
        $this->chunks[] = [
            "processed" => $processedSize,
            "total" => $totalSize
        ];
    }

    /**
     * Returns the retained chunks
     *
     * @return array<array-key, mixed> Downloaded byte chunks recorded by the
     * progress-observer double
     */
    public function getChunks(): array
    {
        return $this->chunks;
    }
}

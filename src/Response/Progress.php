<?php

namespace Lucinda\URL\Response;

/**
 * Encapsulates operations to perform as file download/upload progresses
 */
interface Progress
{
    /**
     * Gets buffer interval by which handle is triggered
     *
     * @return int Maximum buffered byte count passed through progress
     * notifications
     */
    public function getBufferSize(): int;

    /**
     * Method to execute on each buffer download/upload interval
     *
     * @param int $totalSize Total transfer size reported by the native client
     * @param int $processedSize Bytes processed so far by the native client
     */
    public function handle(int $totalSize, int $processedSize): void;
}

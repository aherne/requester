<?php

namespace Lucinda\URL\Response;

/**
 * Collects headers from the final HTTP response block.
 */
final class Headers
{
    /**
     * @var array<string,array{name:string,values:string[]}>
     */
    private array $headers = [];

    public function handle(\CurlHandle $curl, string $header): int
    {
        if (preg_match('/^HTTP\/\S+\s+\d{3}\b/i', $header)) {
            $this->headers = [];
            return strlen($header);
        }

        $position = strpos($header, ":");
        if ($position === false) {
            return strlen($header);
        }

        $name = trim(substr($header, 0, $position));
        if ($name === "") {
            return strlen($header);
        }

        $normalizedName = strtolower($name);
        if (!isset($this->headers[$normalizedName])) {
            $this->headers[$normalizedName] = [
                "name"=>ucwords($normalizedName, "-"),
                "values"=>[]
            ];
        }
        $this->headers[$normalizedName]["values"][] = trim(substr($header, $position+1));

        return strlen($header);
    }

    /**
     * @return array<string,string|string[]>
     */
    public function getAll(): array
    {
        $output = [];
        foreach ($this->headers as $header) {
            $output[$header["name"]] = count($header["values"]) === 1
                ? $header["values"][0]
                : $header["values"];
        }
        return $output;
    }
}

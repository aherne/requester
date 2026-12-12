<?php

namespace Lucinda\URL\Cookies;

/**
 * Encapsulates HTTP cookie operations
 */
final class Cookie
{
    /**
     * Name identifying the selected entry
     */
    private string $name;
    /**
     * Value associated with the selected entry
     */
    private string $value;
    /**
     * Maximum cache lifetime in seconds
     */
    private int $maxAge = 0;
    /**
     * Filesystem path inspected or loaded by this operation
     */
    private string $path = "/";
    /**
     * Host scope used when sending or persisting this cookie
     */
    private string $domain = "";
    /**
     * Whether the cookie or transport policy also covers subdomains
     */
    private bool $includeSubdomains = false;
    /**
     * Whether the cookie is restricted to HTTPS requests
     */
    private bool $isSecuredByHttps = false;
    /**
     * Whether the cookie is hidden from browser script access
     */
    private bool $isSecuredByHttpHeaders = false;

    /**
     * Sets up cookie by name and value
     *
     * @param string $name Name identifying the selected entry
     * @param string $value Value associated with the selected entry
     */
    public function __construct(string $name, string $value)
    {
        $this->name = $name;
        $this->value = $value;
    }

    /**
     * Gets cookie name
     *
     * @return string Name identifying the selected entry
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Gets cookie value
     *
     * @return string Value associated with the selected entry
     */
    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * Sets path on the server in which the cookie will be available on.
     *
     * @param string $path Filesystem path inspected or loaded by this operation
     */
    public function setPath(string $path): void
    {
        $this->path = $path;
    }

    /**
     * Gets path on the server in which the cookie will be available on.
     *
     * @return string Filesystem path inspected or loaded by this operation
     */
    public function getPath(): string
    {
        return $this->path;
    }

    /**
     * Sets (sub)domain that the cookie is available to.
     *
     * @param string $domain Host scope used when sending or persisting this
     * cookie
     */
    public function setDomain(string $domain): void
    {
        $this->domain = $domain;
    }

    /**
     * Gets domain that the cookie is available to.
     *
     * @return string | NULL Host scope used when sending or persisting this
     * cookie
     */
    public function getDomain(): ?string
    {
        return $this->domain;
    }

    /**
     * Sets whether subdomains should be available
     *
     * @param bool $includeSubdomains Whether the cookie or transport policy
     * also covers subdomains
     * @return void No return value
     */
    public function setSubdomainsIncluded(bool $includeSubdomains): void
    {
        $this->includeSubdomains = $includeSubdomains;
    }

    /**
     * Gets whether subdomains should be available for cookie
     *
     * @return bool Whether the cookie or transport policy also covers
     * subdomains
     */
    public function isSubdomainsIncluded(): bool
    {
        return $this->includeSubdomains;
    }

    /**
     * Sets number of seconds by which cookie expires
     *
     * @param int $maxAge Maximum cache lifetime in seconds
     */
    public function setMaxAge(int $maxAge): void
    {
        $this->maxAge = $maxAge;
    }

    /**
     * Gets number of seconds by which cookie expires
     *
     * @return int Maximum cache lifetime in seconds
     */
    public function getMaxAge(): int
    {
        return $this->maxAge;
    }

    /**
     * Sets whether cookies are available only if protocol is Https
     */
    public function setSecuredByHttps(): void
    {
        $this->isSecuredByHttps = true;
    }

    /**
     * Gets whether cookies are available only if protocol is Https
     *
     * @return bool Whether the cookie is restricted to HTTPS requests
     */
    public function isSecuredByHttps(): bool
    {
        return $this->isSecuredByHttps;
    }

    /**
     * Sets whether cookies are not available to client via JavaScript
     */
    public function setSecuredByHttpHeaders(): void
    {
        $this->isSecuredByHttpHeaders = true;
    }

    /**
     * Gets whether cookies are not available to client via JavaScript
     *
     * @return bool Whether the cookie is hidden from browser script access
     */
    public function isSecuredByHttpHeaders(): bool
    {
        return $this->isSecuredByHttpHeaders;
    }
}

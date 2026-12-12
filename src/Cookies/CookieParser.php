<?php

namespace Lucinda\URL\Cookies;

/**
 * Defines a blueprint for encrypting/decrypting cookie info
 */
interface CookieParser
{
    /**
     * Encrypts cookie
     *
     * @param Cookie $cookie Cookie value or definition being parsed, persisted
     * or serialized
     * @return string Resolved encrypt produced by this cookie parser
     */
    public function encrypt(Cookie $cookie): string;

    /**
     * Decrypts cookie
     *
     * @param string $cookie Cookie value or definition being parsed, persisted
     * or serialized
     * @return Cookie Resolved decrypt produced by this cookie parser
     */
    public function decrypt(string $cookie): Cookie;
}

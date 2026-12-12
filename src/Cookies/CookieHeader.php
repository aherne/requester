<?php

namespace Lucinda\URL\Cookies;

use Lucinda\URL\Exceptions\Cookies\CookieHeaderException;

/**
 * Encapsulates cookie encryption/decryption for Set-Cookie HTTP headers
 */
final class CookieHeader implements CookieParser
{
    /**
     * {@inheritDoc}
     *
     * @see \Lucinda\URL\Cookies\CookieParser::encrypt()
     */
    public function encrypt(Cookie $cookie): string
    {
        $options = "";
        if ($domain = $cookie->getDomain()) {
            $options .= "Domain=" . $domain . "; ";
        }
        if ($path = $cookie->getPath()) {
            $options .= "Path=" . $path . "; ";
        }
        if ($maxAge = $cookie->getMaxAge()) {
            $options .= "Max-Age=" . $maxAge . "; ";
        }
        if ($cookie->isSecuredByHttps()) {
            $options .= "Secure; ";
        }
        if ($cookie->isSecuredByHttpHeaders()) {
            $options .= "HttpOnly; ";
        }
        return $cookie->getName() . "=" . $cookie->getValue()
            . ($options ? "; " . substr(
                $options,
                0,
                -2
            ) : "");
    }

    /**
     * {@inheritDoc}
     *
     * @see \Lucinda\URL\Cookies\CookieParser::decrypt()
     */
    public function decrypt(string $cookie): Cookie
    {
        $parts = array_map("trim", explode(";", $cookie));
        $nameValue = array_shift($parts);
        if ($nameValue === null || !str_contains($nameValue, "=")) {
            throw new CookieHeaderException("Invalid Set-Cookie header");
        }

        [$name, $value] = explode("=", $nameValue, 2);
        if ($name === "") {
            throw new CookieHeaderException("Invalid Set-Cookie header");
        }

        $cookieObject = new Cookie($name, $value);
        foreach ($parts as $part) {
            [
                $attribute,
                $attributeValue
            ] = array_pad(explode("=", $part, 2), 2, null);
            switch (strtolower(trim($attribute))) {
                case "domain":
                    $cookieObject->setDomain(trim((string) $attributeValue));
                    break;
                case "path":
                    $cookieObject->setPath(trim((string) $attributeValue));
                    break;
                case "max-age":
                    $cookieObject->setMaxAge(
                        (int) trim((string) $attributeValue)
                    );
                    break;
                case "secure":
                    $cookieObject->setSecuredByHTTPS();
                    break;
                case "httponly":
                    $cookieObject->setSecuredByHTTPheaders();
                    break;
            }
        }
        return $cookieObject;
    }
}

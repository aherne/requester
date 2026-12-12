<?php

namespace Lucinda\URL\Cookies;

use Lucinda\URL\Exceptions\Cookies\CookieFileException;

/**
 * Encapsulates cookie encryption/decryption for CURLOPT_COOKIEFILE and
 * CURLOPT_COOKIEJAR files
 */
final class CookieFile implements CookieParser
{
    /**
     * {@inheritDoc}
     *
     * @see \Lucinda\URL\Cookies\CookieParser::encrypt()
     */
    public function encrypt(Cookie $cookie): string
    {
        $domain = $cookie->getDomain() ?: "localhost";
        if ($cookie->isSecuredByHttpHeaders()) {
            $domain = "#HttpOnly_" . $domain;
        }

        $expiresAt = $cookie->getMaxAge() === 0 ? 0 : time() + $cookie
            ->getMaxAge();
        return implode(
            "\t",
            [
                $domain,
                $cookie->isSubdomainsIncluded() ? "TRUE" : "FALSE",
                $cookie->getPath(),
                $cookie->isSecuredByHttps() ? "TRUE" : "FALSE",
                $expiresAt,
                $cookie->getName(),
                $cookie->getValue()
            ]
        );
    }

    /**
     * {@inheritDoc}
     *
     * @see \Lucinda\URL\Cookies\CookieParser::decrypt()
     */
    public function decrypt(string $cookie): Cookie
    {
        $parts = explode("\t", $cookie);
        if (count($parts) !== 7) {
            throw new CookieFileException("Invalid Netscape cookie entry");
        }

        $domain = $parts[0];
        $isHttpOnly = str_starts_with($domain, "#HttpOnly_");
        if ($isHttpOnly) {
            $domain = substr($domain, strlen("#HttpOnly_"));
        }

        $cookieObject = new Cookie($parts[5], $parts[6]);
        $cookieObject->setDomain($domain);
        $cookieObject->setSubdomainsIncluded(strtoupper($parts[1]) === "TRUE");
        $cookieObject->setPath($parts[2]);
        if (strtoupper($parts[3]) === "TRUE") {
            $cookieObject->setSecuredByHTTPs();
        }
        if ($isHttpOnly) {
            $cookieObject->setSecuredByHTTPheaders();
        }

        $expiresAt = (int) $parts[4];
        $cookieObject->setMaxAge($expiresAt === 0 ? 0 : $expiresAt - time());
        return $cookieObject;
    }
}

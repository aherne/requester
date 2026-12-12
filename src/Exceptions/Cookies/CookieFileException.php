<?php

namespace Lucinda\URL\Exceptions\Cookies;

use Lucinda\URL\Cookies\Cookie;

/**
 * Reports a malformed Netscape cookie file entry.
 *
 * Retains the original failure as the previous exception when wrapping it.
 */
final class CookieFileException extends \InvalidArgumentException
{
}

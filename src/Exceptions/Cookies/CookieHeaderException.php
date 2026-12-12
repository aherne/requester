<?php

namespace Lucinda\URL\Exceptions\Cookies;

use Lucinda\URL\Cookies\Cookie;

/**
 * Reports a malformed Set-Cookie response header.
 *
 * Retains the original failure as the previous exception when wrapping it.
 */
final class CookieHeaderException extends \InvalidArgumentException
{
}

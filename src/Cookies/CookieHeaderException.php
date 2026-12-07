<?php

namespace Lucinda\URL\Cookies;

/**
 * Reports a malformed Set-Cookie response header.
 *
 * Retains the original failure as the previous exception when wrapping it.
 */
final class CookieHeaderException extends \InvalidArgumentException
{
}

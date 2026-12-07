<?php

namespace Lucinda\URL\Cookies;

/**
 * Reports a malformed Netscape cookie file entry.
 *
 * Retains the original failure as the previous exception when wrapping it.
 */
final class CookieFileException extends \InvalidArgumentException
{
}

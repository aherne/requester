<?php

namespace Test\Lucinda\URL\Exceptions\Cookies;

use Lucinda\URL\Exceptions\Cookies\CookieFileException;
use Lucinda\UnitTest\Validator\Booleans;
use Lucinda\UnitTest\Validator\Strings;

final class CookieFileExceptionTest
{
    public function preservesCatchContract(): array
    {
        $cause = new \RuntimeException('native failure');
        $error = new CookieFileException('storage failure', 7, $cause);
        return [
            (new Booleans($error instanceof \InvalidArgumentException))->assertTrue(),
            (new Booleans($error->getPrevious() === $cause))->assertTrue(),
            (new Strings($error->getMessage()))->assertEquals(
                'storage failure'
            ),
        ];
    }
}

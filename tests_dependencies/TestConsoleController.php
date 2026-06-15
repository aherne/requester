<?php

use Lucinda\UnitTest\ConsoleController;

class TestConsoleController extends ConsoleController
{
    public function __construct()
    {
    }

    public function display(array $results): void
    {
        parent::handle($results);
    }
}

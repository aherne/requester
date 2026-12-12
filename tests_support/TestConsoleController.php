<?php

namespace Test\Lucinda\URL\Support;

use Lucinda\UnitTest\ConsoleController;

/**
 * Displays assertion outcomes produced by the requester test runner
 */
class TestConsoleController extends ConsoleController
{
    /**
     * Initializes the test console controller fixture and its retained inputs
     */
    public function __construct()
    {
    }

    /**
     * Emits the rendered console body
     *
     * @param array $results Assertions accumulated for the test scenario
     * @return void
     */
    public function display(array $results): void
    {
        parent::handle($results);
    }
}

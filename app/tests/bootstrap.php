<?php
/**
 * Test runner bootstrap.
 *
 * Add additional configuration/setup your application needs when running
 * unit tests in this file.
 */
require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';

require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'bootstrap.php';

if (!function_exists('loadPHPUnitAliases')) {
    function loadPHPUnitAliases()
    {
        require_once __DIR__ . DIRECTORY_SEPARATOR . 'phpunit_aliases.php';
    }
}

$_SERVER['PHP_SELF'] = '/';

<?php

/**
 * PHPUnit bootstrap: load the composer autoloader and provide minimal
 * WordPress stubs so pure classes can be tested without a WordPress
 * runtime.
 *
 * The Team Tester can extend this file with additional stubs when the
 * test suite grows to cover more classes.
 */

require __DIR__ . '/../vendor/autoload.php';

// Minimal i18n stub: the tested classes should not use translations, but
// any accidental use should not fail the test run.
if (!function_exists('__')) {
    function __($text, $domain = 'default')
    {
        return $text;
    }
}

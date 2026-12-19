<?php
// Test harness: scripts\php.ps1 tests\run.php [filter]
// The filter matches part of a test name or test file name.
$root = getenv('WP_ROOT');
if (!$root) {
    fwrite(STDERR, "WP_ROOT is required; run this through scripts\\php.ps1\n");
    exit(1);
}
$_SERVER['HTTP_HOST'] = 'batik.local';
$_SERVER['REQUEST_URI'] = '/';
// WordPress's fatal error screen would hide which line broke a test run.
define('WP_DISABLE_FATAL_ERROR_HANDLER', true);
require $root . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

$batik_run = ['filter' => $argv[1] ?? '', 'file' => '', 'passed' => 0, 'failed' => 0, 'finished' => false];

// Code under test that calls exit must not end the run looking like a success.
register_shutdown_function(function () {
    global $batik_run;
    if (!$batik_run['finished']) {
        echo "\nTest run stopped early in {$batik_run['file']}\n";
        // The site hides PHP errors (WP_DEBUG_DISPLAY false), so print a fatal one here.
        $error = error_get_last();
        if ($error && $error['type'] === E_ERROR) {
            echo "{$error['message']}\n";
        }
        exit(1);
    }
});

function test(string $name, callable $fn): void
{
    global $batik_run;
    $filter = $batik_run['filter'];
    if ($filter !== '' && stripos($name, $filter) === false && stripos($batik_run['file'], $filter) === false) {
        return;
    }
    try {
        $fn();
        $batik_run['passed']++;
        echo "PASS $name\n";
    } catch (Throwable $e) {
        $batik_run['failed']++;
        // For a failed assert, point at the test line, not at the helper in this file.
        $at = $e->getFile() === __FILE__ ? $e->getTrace()[0] : ['file' => $e->getFile(), 'line' => $e->getLine()];
        echo "FAIL $name\n  {$e->getMessage()}\n  {$at['file']}:{$at['line']}\n";
    }
}

function assert_same(mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new Exception('Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

function assert_true(bool $value, string $message = ''): void
{
    if (!$value) {
        throw new Exception($message !== '' ? $message : 'Expected true, got false');
    }
}

foreach (glob(__DIR__ . '/test-*.php') as $batik_file) {
    $batik_run['file'] = basename($batik_file);
    require $batik_file;
}

$batik_run['finished'] = true;
echo "\n{$batik_run['passed']} passed, {$batik_run['failed']} failed\n";
// No tests run counts as a failure, so a mistyped filter cannot pass.
exit($batik_run['failed'] || !$batik_run['passed'] ? 1 : 0);

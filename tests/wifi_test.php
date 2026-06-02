<?php

declare(strict_types=1);

define('WIFI_TXPOWER_TEST_MODE', true);
define('WIFI_TXPOWER_STATE_FILE', __DIR__ . '/_wifi_test_state.json');
define('WIFI_AP_INTERFACE', 'wlan0');
define('WIFI_TXPOWER_MIN_CENTIDBM', 100);
define('WIFI_TXPOWER_MAX_CENTIDBM', 3100);

require_once __DIR__ . '/../wifi_txpower_restore.php';

function wifi_assert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function wifi_cleanup(): void
{
    $files = [
        __DIR__ . '/_wifi_test_state.json',
        __DIR__ . '/_wifi_test_exec.exe',
        __DIR__ . '/_wifi_test_exec2.exe',
    ];
    foreach ($files as $f) {
        if (file_exists($f)) {
            unlink($f);
        }
    }
}

function wifi_test_find_iw_when_available(): void
{
    $tmp = __DIR__ . '/_wifi_test_exec.exe';
    file_put_contents($tmp, 'MZ');

    $result = findExecutable([$tmp]);
    wifi_assert($result === $tmp, 'should find executable path');
    unlink($tmp);

    $notFound = findExecutable(['C:\\nonexistent\\path']);
    wifi_assert($notFound === null, 'should return null for missing path');
}

function wifi_test_find_executable_returns_first_match(): void
{
    $tmp1 = __DIR__ . '/_wifi_test_exec.exe';
    $tmp2 = __DIR__ . '/_wifi_test_exec2.exe';
    file_put_contents($tmp1, 'MZ');
    file_put_contents($tmp2, 'MZ');

    $result = findExecutable([$tmp1, $tmp2]);
    wifi_assert($result === $tmp1, 'should return first match');
    unlink($tmp1);
    unlink($tmp2);
}

function wifi_test_find_executable_returns_null_when_none_match(): void
{
    $result = findExecutable(['C:\\nonexistent\\path', 'C:\\missing\\file.bat']);
    wifi_assert($result === null, 'should return null for nonexistent paths');
}

function wifi_test_read_desired_txpower_from_primary_state(): void
{
    file_put_contents(WIFI_TXPOWER_STATE_FILE, json_encode(['centiDbm' => 2000]));

    $state = readDesiredTxPower();
    wifi_assert($state !== null, 'state should be returned');
    wifi_assert(($state['centiDbm'] ?? 0) === 2000, 'centiDbm should match');
    wifi_assert(($state['iface'] ?? '') === 'wlan0', 'iface should be wlan0');
    @unlink(WIFI_TXPOWER_STATE_FILE);
}

function wifi_test_read_desired_txpower_returns_null_when_no_state(): void
{
    @unlink(WIFI_TXPOWER_STATE_FILE);

    $state = readDesiredTxPower();
    wifi_assert($state === null, 'should return null when no state files exist');
}

function wifi_test_read_desired_txpower_rejects_out_of_range(): void
{
    file_put_contents(WIFI_TXPOWER_STATE_FILE, json_encode(['centiDbm' => 5000]));
    $state = readDesiredTxPower();
    wifi_assert($state === null, 'should reject centiDbm above max');
    @unlink(WIFI_TXPOWER_STATE_FILE);

    file_put_contents(WIFI_TXPOWER_STATE_FILE, json_encode(['centiDbm' => 50]));
    $state = readDesiredTxPower();
    wifi_assert($state === null, 'should reject centiDbm below min');
    @unlink(WIFI_TXPOWER_STATE_FILE);
}

$tests = [
    'find_iw_when_available' => 'wifi_test_find_iw_when_available',
    'find_executable_returns_first_match' => 'wifi_test_find_executable_returns_first_match',
    'find_executable_returns_null_when_none_match' => 'wifi_test_find_executable_returns_null_when_none_match',
    'read_desired_txpower_from_primary_state' => 'wifi_test_read_desired_txpower_from_primary_state',
    'read_desired_txpower_returns_null_when_no_state' => 'wifi_test_read_desired_txpower_returns_null_when_no_state',
    'read_desired_txpower_rejects_out_of_range' => 'wifi_test_read_desired_txpower_rejects_out_of_range',
];

$passed = 0;
$failed = 0;

foreach ($tests as $name => $fn) {
    try {
        $fn();
        $passed++;
        echo "[PASS] $name\n";
    } catch (Throwable $e) {
        $failed++;
        echo "[FAIL] $name: " . $e->getMessage() . "\n";
    }
}

wifi_cleanup();

echo "\nPassed: $passed\nFailed: $failed\n";
exit($failed === 0 ? 0 : 1);

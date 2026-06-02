<?php

declare(strict_types=1);

function cdsCheckHealth(string $binDir, string $envFile): array
{
    $cdssExists = is_dir($binDir) && glob($binDir . '/*') !== [];
    $envExists = is_file($envFile);
    return [
        'ok' => $cdssExists,
        'cdssInstalled' => $cdssExists,
        'environmentFileExists' => $envExists,
        'cdssBinDir' => $binDir,
        'environmentFilePath' => $envFile,
    ];
}

function health_assert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function health_setup(): void
{
    @mkdir(__DIR__ . '/_health_test_bin', 0777, true);
    @mkdir(__DIR__ . '/_health_test_empty', 0777, true);
}

function health_teardown(): void
{
    $files = [
        __DIR__ . '/_health_test_bin/distress',
        __DIR__ . '/_health_test_bin/mhddos',
        __DIR__ . '/_health_test_env',
        __DIR__ . '/_health_test_env2',
    ];
    foreach ($files as $f) {
        if (file_exists($f)) { unlink($f); }
    }
    $dirs = [
        __DIR__ . '/_health_test_bin',
        __DIR__ . '/_health_test_empty',
    ];
    foreach ($dirs as $d) {
        if (is_dir($d)) { rmdir($d); }
    }
}

function health_test_cdss_installed_detects_binaries(): void
{
    health_setup();
    touch(__DIR__ . '/_health_test_bin/distress');
    touch(__DIR__ . '/_health_test_bin/mhddos');

    $result = cdsCheckHealth(__DIR__ . '/_health_test_bin', __DIR__ . '/_health_test_env');
    health_assert(($result['ok'] ?? false) === true, 'cdssInstalled should be true when bin dir has files');
    health_assert(($result['cdssInstalled'] ?? false) === true, 'cdssInstalled flag should match');
    health_assert(($result['environmentFileExists'] ?? false) === false, 'env file should not exist');
    health_teardown();
}

function health_test_cdss_not_installed_when_bin_dir_missing(): void
{
    $result = cdsCheckHealth(__DIR__ . '/_nonexistent_dir', __DIR__ . '/_health_test_env');
    health_assert(($result['ok'] ?? true) === false, 'ok should be false when bin dir missing');
    health_assert(($result['cdssInstalled'] ?? true) === false, 'cdssInstalled should be false');
    health_teardown();
}

function health_test_cdss_not_installed_when_bin_dir_empty(): void
{
    health_setup();
    $result = cdsCheckHealth(__DIR__ . '/_health_test_empty', __DIR__ . '/_health_test_env');
    health_assert(($result['ok'] ?? true) === false, 'ok should be false when bin dir empty');
    health_assert(($result['cdssInstalled'] ?? true) === false, 'cdssInstalled should be false for empty dir');
    health_teardown();
}

function health_test_environment_file_detected(): void
{
    health_setup();
    touch(__DIR__ . '/_health_test_bin/distress');
    touch(__DIR__ . '/_health_test_env');

    $result = cdsCheckHealth(__DIR__ . '/_health_test_bin', __DIR__ . '/_health_test_env');
    health_assert(($result['ok'] ?? false) === true, 'ok should be true');
    health_assert(($result['environmentFileExists'] ?? false) === true, 'env file should be detected');
    health_teardown();
}

function health_test_environment_file_not_detected_when_missing(): void
{
    health_setup();
    touch(__DIR__ . '/_health_test_bin/distress');

    $result = cdsCheckHealth(__DIR__ . '/_health_test_bin', __DIR__ . '/_nonexistent_env');
    health_assert(($result['ok'] ?? false) === true, 'ok should still be true');
    health_assert(($result['environmentFileExists'] ?? false) === false, 'env file should be false when missing');
    health_teardown();
}

function health_test_paths_are_exposed_in_response(): void
{
    health_setup();
    touch(__DIR__ . '/_health_test_bin/distress');

    $result = cdsCheckHealth(__DIR__ . '/_health_test_bin', __DIR__ . '/_health_test_env');
    health_assert(($result['cdssBinDir'] ?? '') === __DIR__ . '/_health_test_bin', 'bin dir should be exposed');
    health_assert(($result['environmentFilePath'] ?? '') === __DIR__ . '/_health_test_env', 'env path should be exposed');
    health_teardown();
}

$tests = [
    'cdss_installed_detects_binaries' => 'health_test_cdss_installed_detects_binaries',
    'cdss_not_installed_when_bin_dir_missing' => 'health_test_cdss_not_installed_when_bin_dir_missing',
    'cdss_not_installed_when_bin_dir_empty' => 'health_test_cdss_not_installed_when_bin_dir_empty',
    'environment_file_detected' => 'health_test_environment_file_detected',
    'environment_file_not_detected_when_missing' => 'health_test_environment_file_not_detected_when_missing',
    'paths_are_exposed_in_response' => 'health_test_paths_are_exposed_in_response',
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

health_teardown();

echo "\nPassed: $passed\nFailed: $failed\n";
exit($failed === 0 ? 0 : 1);

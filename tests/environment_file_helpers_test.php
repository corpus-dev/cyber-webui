<?php

declare(strict_types=1);

function ensureParentDirectoryExists(string $path): bool
{
    return true;
}

require_once __DIR__ . '/../lib/environment_file_helpers.php';

$GLOBALS['envTest'] = [
    'writePath' => '',
    'writeOk' => true,
];

function env_assert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function env_test_parse_basic_sections(): void
{
    $content = "[distress]\nconcurrency=2048\nuse-tor=3\n\n[mhddos]\ntargets=100\n";
    $path = __DIR__ . '/_envtest_basic';
    file_put_contents($path, $content);
    $config = readEnvironmentFile($path);
    unlink($path);

    env_assert(isset($config['distress']), 'distress section should exist');
    env_assert(($config['distress']['concurrency'] ?? '') === '2048', 'distress concurrency should be parsed');
    env_assert(($config['distress']['use-tor'] ?? '') === '3', 'distress use-tor should be parsed');
    env_assert(($config['mhddos']['targets'] ?? '') === '100', 'mhddos targets should be parsed');
}

function env_test_parse_empty_file(): void
{
    $path = __DIR__ . '/_envtest_empty';
    file_put_contents($path, '');
    $config = readEnvironmentFile($path);
    unlink($path);
    env_assert($config === [], 'empty file should return empty array');
}

function env_test_parse_nonexistent_file(): void
{
    $config = readEnvironmentFile(__DIR__ . '/_envtest_nonexistent');
    env_assert($config === [], 'nonexistent file should return empty array');
}

function env_test_parse_skips_comments_and_blanks(): void
{
    $content = "# this is a comment\n[distress]\n# comment inside section\nconcurrency=4096\n\n\n[other]\nkey=value\n";
    $path = __DIR__ . '/_envtest_comments';
    file_put_contents($path, $content);
    $config = readEnvironmentFile($path);
    unlink($path);

    env_assert(isset($config['distress']), 'distress section should be parsed');
    env_assert(($config['distress']['concurrency'] ?? '') === '4096', 'concurrency should be parsed after comments');
    env_assert(isset($config['other']), 'other section should be parsed');
    env_assert(count($config) === 2, 'should have exactly 2 sections');
}

function env_test_get_section_and_value(): void
{
    $config = [
        'distress' => ['concurrency' => '2048', 'use-tor' => '5'],
        'mhddos' => ['targets' => '50'],
    ];

    $section = getEnvironmentFileSection($config, 'distress');
    env_assert(isset($section['concurrency']), 'distress section should be retrievable');
    env_assert(($section['concurrency'] ?? '') === '2048', 'distress concurrency should match');

    $val = getEnvironmentFileValue($config, 'distress', 'use-tor');
    env_assert($val === '5', 'getEnvironmentFileValue should return correct value');

    $default = getEnvironmentFileValue($config, 'nonexistent', 'key', 'default');
    env_assert($default === 'default', 'getEnvironmentFileValue should return default for missing section');
}

function env_test_set_value(): void
{
    $config = [];
    setEnvironmentFileValue($config, 'distress', 'concurrency', '4096');
    env_assert(($config['distress']['concurrency'] ?? '') === '4096', 'setEnvironmentFileValue should add value');

    setEnvironmentFileValue($config, 'distress', 'use-tor', '3');
    env_assert(($config['distress']['use-tor'] ?? '') === '3', 'setEnvironmentFileValue should add another value to same section');
    env_assert(count($config['distress']) === 2, 'section should contain 2 keys');
}

function env_test_write_and_reread(): void
{
    $path = __DIR__ . '/_envtest_write';
    $sections = [
        'distress' => ['concurrency' => '2048', 'use-tor' => '3'],
        'mhddos' => ['targets' => '100'],
    ];

    $result = writeEnvironmentFile($path, $sections);
    env_assert($result === true, 'writeEnvironmentFile should succeed');

    $config = readEnvironmentFile($path);
    unlink($path);

    env_assert(isset($config['distress']), 'written file should have distress section');
    env_assert(($config['distress']['concurrency'] ?? '') === '2048', 'written concurrency should match');
    env_assert(($config['distress']['use-tor'] ?? '') === '3', 'written use-tor should match');
    env_assert(($config['mhddos']['targets'] ?? '') === '100', 'written mhddos targets should match');
}

function env_test_write_empty_sections_skipped(): void
{
    $path = __DIR__ . '/_envtest_write_empty';
    $sections = [
        'distress' => ['concurrency' => '2048'],
        'empty' => [],
    ];

    $result = writeEnvironmentFile($path, $sections);
    env_assert($result === true, 'write with empty section should succeed');

    $content = file_get_contents($path);
    unlink($path);

    env_assert(str_contains($content, '[distress]'), 'file should contain distress section');
    env_assert(!str_contains($content, '[empty]'), 'file should not contain empty section header');
    env_assert(str_contains($content, 'concurrency=2048'), 'file should contain concurrency value');
}

$tests = [
    'parse_basic_sections' => 'env_test_parse_basic_sections',
    'parse_empty_file' => 'env_test_parse_empty_file',
    'parse_nonexistent_file' => 'env_test_parse_nonexistent_file',
    'parse_skips_comments_and_blanks' => 'env_test_parse_skips_comments_and_blanks',
    'get_section_and_value' => 'env_test_get_section_and_value',
    'set_value' => 'env_test_set_value',
    'write_and_reread' => 'env_test_write_and_reread',
    'write_empty_sections_skipped' => 'env_test_write_empty_sections_skipped',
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

echo "\nPassed: $passed\nFailed: $failed\n";
exit($failed === 0 ? 0 : 1);

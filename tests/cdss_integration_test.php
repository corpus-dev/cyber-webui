<?php

declare(strict_types=1);

const CDSS_TEST_ENV_FILE = __DIR__ . '/_cdss_test_EnvironmentFile';

function ensureParentDirectoryExists(string $path): bool
{
    return true;
}

function getCdsEnvironmentFilePath(): string
{
    return CDSS_TEST_ENV_FILE;
}

function root_helper_request(array $payload): array
{
    $action = (string)($payload['action'] ?? '');

    if ($action === 'cds_config_get') {
        $section = (string)($payload['section'] ?? '');
        $config = readEnvironmentFile(CDSS_TEST_ENV_FILE);
        $data = getEnvironmentFileSection($config, $section);
        return ['ok' => true, 'section' => $data];
    }

    if ($action === 'cds_config_set') {
        $section = (string)($payload['section'] ?? '');
        $params = $payload['params'] ?? [];
        $config = readEnvironmentFile(CDSS_TEST_ENV_FILE);
        if (!isset($config[$section])) {
            $config[$section] = [];
        }
        foreach ($params as $key => $value) {
            $config[$section][$key] = (string)$value;
        }
        return ['ok' => writeEnvironmentFile(CDSS_TEST_ENV_FILE, $config)];
    }

    return ['ok' => false, 'error' => 'unknown_action'];
}

require_once __DIR__ . '/../lib/environment_file_helpers.php';

function cds_assert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function cds_setup(): void
{
    @unlink(CDSS_TEST_ENV_FILE);
}

function cds_teardown(): void
{
    @unlink(CDSS_TEST_ENV_FILE);
}

function cds_test_read_full_environment_file(): void
{
    cds_setup();
    $content = implode("\n", [
        '[mhddos]',
        'user-id=12345',
        'lang=ua',
        'copies=auto',
        'threads=6500',
        '',
        '[distress]',
        'user-id=12345',
        'concurrency=2048',
        'use-tor=3',
        'proxies-path=/tmp/proxies.txt',
        '',
        '[x100]',
        'itArmyUserId=12345',
        'initialDistressScale=256',
        'ignoreBundledFreeVpn=0',
    ]);
    file_put_contents(CDSS_TEST_ENV_FILE, $content);

    $config = readCdsEnvironmentFile();
    cds_assert(isset($config['mhddos']), 'should parse mhddos section');
    cds_assert(isset($config['distress']), 'should parse distress section');
    cds_assert(isset($config['x100']), 'should parse x100 section');
    cds_assert(count($config) === 3, 'should have 3 sections');

    $mhddos = $config['mhddos'];
    cds_assert(($mhddos['user-id'] ?? '') === '12345', 'mhddos user-id');
    cds_assert(($mhddos['lang'] ?? '') === 'ua', 'mhddos lang');
    cds_assert(($mhddos['copies'] ?? '') === 'auto', 'mhddos copies');

    $distress = $config['distress'];
    cds_assert(($distress['concurrency'] ?? '') === '2048', 'distress concurrency');
    cds_assert(($distress['use-tor'] ?? '') === '3', 'distress use-tor');
    cds_assert(($distress['proxies-path'] ?? '') === '/tmp/proxies.txt', 'distress proxies-path');
    cds_teardown();
}

function cds_test_get_section_from_environment_file(): void
{
    cds_setup();
    $content = "[mhddos]\nuser-id=67890\nlang=en\ncopies=5\n";
    file_put_contents(CDSS_TEST_ENV_FILE, $content);

    $section = getCdsSection('mhddos');
    cds_assert(($section['user-id'] ?? '') === '67890', 'section user-id');
    cds_assert(($section['lang'] ?? '') === 'en', 'section lang');
    cds_assert(($section['copies'] ?? '') === '5', 'section copies');

    $empty = getCdsSection('distress');
    cds_assert($empty === [], 'missing section returns empty array');
    cds_teardown();
}

function cds_test_get_value_from_environment_file(): void
{
    cds_setup();
    $content = "[distress]\nconcurrency=4096\nuse-my-ip=13\n";
    file_put_contents(CDSS_TEST_ENV_FILE, $content);

    $concurrency = getCdsValue('distress', 'concurrency');
    cds_assert($concurrency === '4096', 'distress concurrency value');

    $useMyIp = getCdsValue('distress', 'use-my-ip');
    cds_assert($useMyIp === '13', 'distress use-my-ip value');

    $missing = getCdsValue('distress', 'nonexistent', 'default');
    cds_assert($missing === 'default', 'missing key returns default');

    $sectionMissing = getCdsValue('nonexistent', 'key', 'fallback');
    cds_assert($sectionMissing === 'fallback', 'missing section returns default');
    cds_teardown();
}

function cds_test_get_tool_params(): void
{
    cds_setup();
    $content = "[distress]\nconcurrency=2048\nuse-tor=5\nenable-icmp-flood=false\n";
    file_put_contents(CDSS_TEST_ENV_FILE, $content);

    $defaults = ['concurrency' => '4096', 'use-my-ip' => '0'];
    $params = getCdsToolParams('distress', $defaults);

    cds_assert(($params['concurrency'] ?? '') === '2048', 'tool params override defaults');
    cds_assert(($params['use-tor'] ?? '') === '5', 'tool params include use-tor');
    cds_assert(($params['use-my-ip'] ?? '') === '0', 'default preserved when not in env');
    cds_assert(($params['enable-icmp-flood'] ?? '') === 'false', 'env value for icmp-flood');

    $empty = getCdsToolParams('nonexistent', ['key' => 'val']);
    cds_assert(($empty['key'] ?? '') === 'val', 'missing tool returns defaults');
    cds_teardown();
}

function cds_test_get_tool_user_id(): void
{
    cds_setup();
    $content = "[mhddos]\nuser-id=11111\nlang=ua\n\n[distress]\nuser-id=22222\n\n[x100]\nitArmyUserId=33333\n";
    file_put_contents(CDSS_TEST_ENV_FILE, $content);

    $mhddosId = getCdsToolUserId('mhddos');
    cds_assert($mhddosId === '11111', 'mhddos user-id from env');

    $distressId = getCdsToolUserId('distress');
    cds_assert($distressId === '22222', 'distress user-id from env');

    $x100Id = getCdsToolUserId('x100');
    cds_assert($x100Id === '33333', 'x100 itArmyUserId from env');

    $missing = getCdsToolUserId('nonexistent');
    cds_assert($missing === '', 'missing tool returns empty user-id');
    cds_teardown();
}

function cds_test_write_section_to_environment_file(): void
{
    cds_setup();
    $sections = [
        'distress' => ['concurrency' => '2048', 'use-tor' => '3'],
        'mhddos' => ['user-id' => '12345', 'lang' => 'ua'],
    ];
    $result = writeEnvironmentFile(CDSS_TEST_ENV_FILE, $sections);
    cds_assert($result === true, 'write should succeed');

    $written = file_get_contents(CDSS_TEST_ENV_FILE);
    cds_assert(str_contains($written, '[distress]'), 'write contains distress section');
    cds_assert(str_contains($written, '[mhddos]'), 'write contains mhddos section');
    cds_assert(str_contains($written, 'concurrency=2048'), 'write contains concurrency');
    cds_assert(str_contains($written, 'user-id=12345'), 'write contains user-id');

    $config = readEnvironmentFile(CDSS_TEST_ENV_FILE);
    cds_assert(($config['distress']['concurrency'] ?? '') === '2048', 're-read distress concurrency');
    cds_assert(($config['mhddos']['lang'] ?? '') === 'ua', 're-read mhddos lang');

    $sections['distress']['concurrency'] = '4096';
    $sections['distress']['use-my-ip'] = '13';
    $result = writeEnvironmentFile(CDSS_TEST_ENV_FILE, $sections);
    cds_assert($result === true, 'overwrite should succeed');

    $config = readEnvironmentFile(CDSS_TEST_ENV_FILE);
    cds_assert(($config['distress']['concurrency'] ?? '') === '4096', 'updated concurrency');
    cds_assert(($config['distress']['use-my-ip'] ?? '') === '13', 'added use-my-ip');
    cds_teardown();
}

function cds_test_write_and_read_section_roundtrip(): void
{
    cds_setup();
    $sections = ['distress' => ['concurrency' => '2048', 'use-tor' => '5', 'proxies-path' => '/opt/cybercorps/proxies.txt']];
    $result = writeEnvironmentFile(CDSS_TEST_ENV_FILE, $sections);
    cds_assert($result === true, 'writeEnvironmentFile should succeed');

    $config = readEnvironmentFile(CDSS_TEST_ENV_FILE);
    cds_assert(isset($config['distress']), 'distress section exists');
    cds_assert(($config['distress']['concurrency'] ?? '') === '2048', 'roundtrip concurrency');
    cds_assert(($config['distress']['use-tor'] ?? '') === '5', 'roundtrip use-tor');
    cds_assert(($config['distress']['proxies-path'] ?? '') === '/opt/cybercorps/proxies.txt', 'roundtrip proxies-path');

    $sections['distress']['concurrency'] = '6144';
    $sections['distress']['use-my-ip'] = '10';
    $result = writeEnvironmentFile(CDSS_TEST_ENV_FILE, $sections);
    cds_assert($result === true, 'overwrite should succeed');

    $config = readEnvironmentFile(CDSS_TEST_ENV_FILE);
    cds_assert(($config['distress']['concurrency'] ?? '') === '6144', 'updated concurrency');
    cds_assert(($config['distress']['use-my-ip'] ?? '') === '10', 'new use-my-ip added');
    cds_assert(($config['distress']['use-tor'] ?? '') === '5', 'original use-tor preserved');
    cds_teardown();
}

function cds_test_write_preserves_other_sections(): void
{
    cds_setup();
    $sections = [
        'mhddos' => ['user-id' => '111', 'lang' => 'ua'],
        'distress' => ['user-id' => '222', 'concurrency' => '4096'],
    ];
    $result = writeEnvironmentFile(CDSS_TEST_ENV_FILE, $sections);
    cds_assert($result === true, 'write multiple sections');

    $config = readEnvironmentFile(CDSS_TEST_ENV_FILE);
    cds_assert(isset($config['mhddos']), 'mhddos section exists');
    cds_assert(isset($config['distress']), 'distress section exists');
    cds_assert(($config['mhddos']['user-id'] ?? '') === '111', 'mhddos user-id');
    cds_assert(($config['distress']['concurrency'] ?? '') === '4096', 'distress concurrency');

    $sections['distress']['concurrency'] = '8192';
    $result = writeEnvironmentFile(CDSS_TEST_ENV_FILE, $sections);
    cds_assert($result === true, 'update one section preserves others');

    $config = readEnvironmentFile(CDSS_TEST_ENV_FILE);
    cds_assert(($config['mhddos']['user-id'] ?? '') === '111', 'mhddos user-id preserved after update');
    cds_assert(($config['mhddos']['lang'] ?? '') === 'ua', 'mhddos lang preserved');
    cds_assert(($config['distress']['user-id'] ?? '') === '222', 'distress user-id preserved');
    cds_assert(($config['distress']['concurrency'] ?? '') === '8192', 'distress concurrency updated');
    cds_teardown();
}

function cds_test_root_helper_read_environment_section(): void
{
    cds_setup();
    $content = "[distress]\nconcurrency=2048\nuse-tor=3\n";
    file_put_contents(CDSS_TEST_ENV_FILE, $content);

    $response = root_helper_request([
        'action' => 'cds_config_get',
        'section' => 'distress',
    ]);
    cds_assert(($response['ok'] ?? false) === true, 'cds_config_get ok');
    cds_assert(($response['section']['concurrency'] ?? '') === '2048', 'root helper reads concurrency');
    cds_assert(($response['section']['use-tor'] ?? '') === '3', 'root helper reads use-tor');

    $missingResponse = root_helper_request([
        'action' => 'cds_config_get',
        'section' => 'nonexistent',
    ]);
    cds_assert(($missingResponse['section'] ?? []) === [], 'missing section returns empty');
    cds_teardown();
}

function cds_test_root_helper_write_environment_section(): void
{
    cds_setup();
    $response = root_helper_request([
        'action' => 'cds_config_set',
        'section' => 'mhddos',
        'params' => ['user-id' => '99999', 'lang' => 'en', 'threads' => '5000'],
    ]);
    cds_assert(($response['ok'] ?? false) === true, 'cds_config_set ok');

    $config = readEnvironmentFile(CDSS_TEST_ENV_FILE);
    cds_assert(isset($config['mhddos']), 'mhddos section created');
    cds_assert(($config['mhddos']['user-id'] ?? '') === '99999', 'written user-id');
    cds_assert(($config['mhddos']['lang'] ?? '') === 'en', 'written lang');
    cds_assert(($config['mhddos']['threads'] ?? '') === '5000', 'written threads');

    $getResponse = root_helper_request([
        'action' => 'cds_config_get',
        'section' => 'mhddos',
    ]);
    cds_assert(($getResponse['section']['user-id'] ?? '') === '99999', 'read back after write');
    cds_teardown();
}

function cds_test_root_helper_write_multiple_sections(): void
{
    cds_setup();
    root_helper_request([
        'action' => 'cds_config_set',
        'section' => 'distress',
        'params' => ['concurrency' => '4096', 'use-tor' => '0'],
    ]);
    root_helper_request([
        'action' => 'cds_config_set',
        'section' => 'x100',
        'params' => ['itArmyUserId' => '55555', 'initialDistressScale' => '512'],
    ]);

    $config = readEnvironmentFile(CDSS_TEST_ENV_FILE);
    cds_assert(isset($config['distress']), 'distress section exists');
    cds_assert(isset($config['x100']), 'x100 section exists');
    cds_assert(($config['distress']['concurrency'] ?? '') === '4096', 'distress concurrency');
    cds_assert(($config['x100']['itArmyUserId'] ?? '') === '55555', 'x100 user-id');
    cds_assert(($config['x100']['initialDistressScale'] ?? '') === '512', 'x100 scale');
    cds_teardown();
}

$tests = [
    'read_full_environment_file' => 'cds_test_read_full_environment_file',
    'get_section_from_environment_file' => 'cds_test_get_section_from_environment_file',
    'get_value_from_environment_file' => 'cds_test_get_value_from_environment_file',
    'get_tool_params' => 'cds_test_get_tool_params',
    'get_tool_user_id' => 'cds_test_get_tool_user_id',
    'write_section_to_environment_file' => 'cds_test_write_section_to_environment_file',
    'write_and_read_section_roundtrip' => 'cds_test_write_and_read_section_roundtrip',
    'write_preserves_other_sections' => 'cds_test_write_preserves_other_sections',
    'root_helper_read_environment_section' => 'cds_test_root_helper_read_environment_section',
    'root_helper_write_environment_section' => 'cds_test_root_helper_write_environment_section',
    'root_helper_write_multiple_sections' => 'cds_test_root_helper_write_multiple_sections',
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

cds_teardown();

echo "\nPassed: $passed\nFailed: $failed\n";
exit($failed === 0 ? 0 : 1);

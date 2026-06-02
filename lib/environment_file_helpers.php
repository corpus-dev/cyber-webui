<?php

declare(strict_types=1);

function readEnvironmentFile(string $path): array
{
    $raw = @file_get_contents($path);
    if (!is_string($raw) || $raw === '') {
        return [];
    }

    $config = [];
    $currentSection = null;
    $lines = preg_split('/\r\n|\r|\n/', $raw);

    foreach ($lines as $line) {
        $trimmed = trim($line);

        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }

        if (preg_match('/^\[(\w+)\]$/', $trimmed, $sectionMatch) === 1) {
            $currentSection = $sectionMatch[1];
            if (!isset($config[$currentSection])) {
                $config[$currentSection] = [];
            }
            continue;
        }

        if ($currentSection === null) {
            continue;
        }

        if (strpos($trimmed, '=') === false) {
            continue;
        }

        [$key, $value] = explode('=', $trimmed, 2);
        $key = trim($key);
        $value = trim($value);

        if ($key !== '') {
            $config[$currentSection][$key] = $value;
        }
    }

    return $config;
}

function writeEnvironmentFile(string $path, array $sections): bool
{
    $lines = [];
    foreach ($sections as $sectionName => $values) {
        if (!is_array($values) || $values === []) {
            continue;
        }

        if ($lines !== []) {
            $lines[] = '';
        }
        $lines[] = '[' . $sectionName . ']';

        foreach ($values as $key => $value) {
            if (is_bool($value)) {
                $value = $value ? '1' : '0';
            }
            $lines[] = $key . '=' . $value;
        }
    }

    $content = implode("\n", $lines) . "\n";

    if (!ensureParentDirectoryExists($path)) {
        return false;
    }

    $tmpPath = $path . '.tmp';
    if (@file_put_contents($tmpPath, $content) === false) {
        return false;
    }

    if (!@rename($tmpPath, $path)) {
        @unlink($tmpPath);
        return false;
    }

    return true;
}

function getEnvironmentFileSection(array $config, string $section): array
{
    return $config[$section] ?? [];
}

function getEnvironmentFileValue(array $config, string $section, string $key, string $default = ''): string
{
    return $config[$section][$key] ?? $default;
}

function setEnvironmentFileValue(array &$config, string $section, string $key, string $value): void
{
    if (!isset($config[$section])) {
        $config[$section] = [];
    }
    $config[$section][$key] = $value;
}

if (!function_exists('getCdsEnvironmentFilePath')) {
    function getCdsEnvironmentFilePath(): string
    {
        return '/opt/cybercorps/services/EnvironmentFile';
    }
}

if (!function_exists('readCdsEnvironmentFile')) {
    function readCdsEnvironmentFile(): array
    {
        return readEnvironmentFile(getCdsEnvironmentFilePath());
    }
}

if (!function_exists('getCdsSection')) {
    function getCdsSection(string $section): array
    {
        return getEnvironmentFileSection(readCdsEnvironmentFile(), $section);
    }
}

if (!function_exists('getCdsValue')) {
    function getCdsValue(string $section, string $key, string $default = ''): string
    {
        return getEnvironmentFileValue(readCdsEnvironmentFile(), $section, $key, $default);
    }
}

if (!function_exists('getCdsToolParams')) {
    function getCdsToolParams(string $tool, array $defaults = []): array
    {
        $section = getCdsSection($tool);
        if ($section === []) {
            return $defaults;
        }
        return array_merge($defaults, $section);
    }
}

if (!function_exists('getCdsToolUserId')) {
    function getCdsToolUserId(string $tool): string
    {
        $key = $tool === 'x100' ? 'itArmyUserId' : 'user-id';
        return getCdsValue($tool, $key);
    }
}

<?php

declare(strict_types=1);

require_once __DIR__ . '/autoload.php';

$envPath = dirname(__DIR__) . '/.env';

if (!is_file($envPath)) {
    throw new RuntimeException('Environment file not found');
}

$environment = parse_ini_file($envPath, false, INI_SCANNER_RAW);

if ($environment === false) {
    throw new RuntimeException('Unable to read environment file');
}

foreach ($environment as $key => $value) {
    if (!is_string($value)) {
        continue;
    }

    putenv("{$key}={$value}");
}

$pdo = require __DIR__ . '/database.php';

<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Pastikan direktori writable di /tmp tersedia pada environment serverless Vercel
$tmpDirs = [
    '/tmp/storage/app/public',
    '/tmp/storage/framework/cache/data',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/framework/testing',
    '/tmp/storage/framework/views',
    '/tmp/storage/logs',
    '/tmp/bootstrap/cache',
];
foreach ($tmpDirs as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
}

// Salin database SQLite & system_settings.json ke /tmp agar bisa dibaca & ditulis (filesystem /var/task bersifat read-only)
$sourceDb = __DIR__ . '/../database/Jalantakdir.sqlite';
$tmpDb = '/tmp/Jalantakdir.sqlite';
if (file_exists($sourceDb) && !file_exists($tmpDb)) {
    @copy($sourceDb, $tmpDb);
}

$sourceSettings = __DIR__ . '/../storage/app/system_settings.json';
$tmpSettings = '/tmp/storage/app/system_settings.json';
if (file_exists($sourceSettings) && !file_exists($tmpSettings)) {
    @copy($sourceSettings, $tmpSettings);
}

if (!getenv('DB_DATABASE') && file_exists($tmpDb)) {
    putenv("DB_DATABASE={$tmpDb}");
    $_ENV['DB_DATABASE'] = $tmpDb;
    $_SERVER['DB_DATABASE'] = $tmpDb;
}

// Pastikan path cache Laravel mengarah ke /tmp
$envDefaults = [
    'APP_CONFIG_CACHE' => '/tmp/bootstrap/cache/config.php',
    'APP_EVENTS_CACHE' => '/tmp/bootstrap/cache/events.php',
    'APP_PACKAGES_CACHE' => '/tmp/bootstrap/cache/packages.php',
    'APP_ROUTES_CACHE' => '/tmp/bootstrap/cache/routes-v7.php',
    'APP_SERVICES_CACHE' => '/tmp/bootstrap/cache/services.php',
    'VIEW_COMPILED_PATH' => '/tmp/storage/framework/views',
    'SESSION_DRIVER' => 'cookie',
    'CACHE_STORE' => 'array',
    'LOG_CHANNEL' => 'stderr',
];
foreach ($envDefaults as $key => $val) {
    if (!getenv($key)) {
        putenv("{$key}={$val}");
        $_ENV[$key] = $val;
        $_SERVER[$key] = $val;
    }
}

require __DIR__ . '/../vendor/autoload.php';

/** @var Application $app */
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->useStoragePath('/tmp/storage');

$app->handleRequest(Request::capture());

<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Vercel hanya mengizinkan tulis di /tmp
$storage = '/tmp/storage';
foreach (['framework/views', 'framework/cache/data', 'framework/sessions', 'logs'] as $dir) {
    if (!is_dir("$storage/$dir")) {
        mkdir("$storage/$dir", 0755, true);
    }
}

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->useStoragePath($storage);

$app->handleRequest(Request::capture());
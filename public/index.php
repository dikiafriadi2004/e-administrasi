<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// ── Auto-generate APP_KEY jika kosong ────────────────────────────────────────
// Mencegah 500 saat fresh install sebelum key:generate dijalankan
(function () {
    $envPath = __DIR__.'/../.env';
    if (! file_exists($envPath)) {
        // Coba copy dari .env.cpanel atau .env.example
        $sources = [
            __DIR__.'/../cpanel-setup/.env.cpanel',
            __DIR__.'/../.env.example',
        ];
        foreach ($sources as $src) {
            if (file_exists($src)) {
                @copy($src, $envPath);
                break;
            }
        }
    }

    if (file_exists($envPath)) {
        $content = file_get_contents($envPath);
        // Cek apakah APP_KEY kosong
        if (preg_match('/^APP_KEY=\s*$/m', $content) || preg_match('/^APP_KEY=""\s*$/m', $content)) {
            $key = 'base64:'.base64_encode(random_bytes(32));
            $content = preg_replace('/^APP_KEY=.*$/m', 'APP_KEY='.$key, $content);
            file_put_contents($envPath, $content);
        }
    }
})();

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());

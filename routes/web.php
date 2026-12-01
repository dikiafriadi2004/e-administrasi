<?php

use App\Http\Controllers\PreviewSuratController;
use Illuminate\Support\Facades\Route;

// ── Web Installer ──────────────────────────────────────────────────────────
// Menjalankan install.php sebagai subprocess PHP terpisah
// agar tidak ada konflik dengan Laravel bootstrap
Route::match(['GET', 'POST'], '/installer', function () {
    $installFile = public_path('install.php');
    if (! file_exists($installFile)) {
        return response('<h2 style="font-family:sans-serif;color:#dc2626;padding:40px">File install.php tidak ditemukan di public/.</h2>', 404);
    }

    $php = PHP_BINARY;

    // Bangun CLI command dengan environment dari request
    $method = request()->method();
    $queryString = http_build_query(request()->query());
    $postData = $method === 'POST' ? http_build_query(request()->post()) : '';

    // Buat script wrapper yang set superglobals lalu jalankan installer
    $wrapperScript = sys_get_temp_dir() . '/installer_wrapper_' . getmypid() . '.php';

    $wrapperContent = '<?php
// Set environment agar install.php berjalan standalone
$_GET = ' . var_export(request()->query(), true) . ';
$_POST = ' . var_export(request()->post(), true) . ';
$_SERVER[\'REQUEST_METHOD\'] = ' . var_export($method, true) . ';
$_SERVER[\'QUERY_STRING\'] = ' . var_export($queryString, true) . ';
$_SERVER[\'HTTP_HOST\'] = ' . var_export(request()->getHost(), true) . ';
$_SERVER[\'REQUEST_URI\'] = ' . var_export(request()->getRequestUri(), true) . ';
$_SESSION = ' . var_export(session()->all(), true) . ';
// Jalankan installer
require ' . var_export($installFile, true) . ';
';

    file_put_contents($wrapperScript, $wrapperContent);

    $output = '';
    $returnCode = 0;
    if (function_exists('exec')) {
        exec(escapeshellarg($php) . ' ' . escapeshellarg($wrapperScript) . ' 2>&1', $lines, $returnCode);
        $output = implode("\n", $lines);
    }

    @unlink($wrapperScript);

    if ($output) {
        return response($output);
    }

    // Fallback jika exec tidak tersedia — gunakan output buffer trick
    // dengan mendefinisikan konstanta sebelum include
    if (! defined('BASE_PATH')) {
        define('BASE_PATH', base_path());
    }
    if (! defined('ENV_PATH')) {
        define('ENV_PATH', base_path('.env'));
    }
    if (! defined('CPANEL_ENV_PATH')) {
        define('CPANEL_ENV_PATH', base_path('cpanel-setup/.env.cpanel'));
    }

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    require $installFile;
    exit;
})->withoutMiddleware([
    \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
    \App\Http\Middleware\EnsurePasswordChanged::class,
    \App\Http\Middleware\EnsureMahasiswa::class,
    \App\Http\Middleware\EnsureAdmin::class,
    \App\Http\Middleware\EnsureKaprodi::class,
]);

// Root: redirect ke dashboard role masing-masing atau ke login
Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route(auth()->user()->role.'.dashboard');
    }

    return redirect()->route('login');
});

// Preview surat — bisa diakses semua role yang sudah login
Route::middleware('auth')
    ->get('/preview-surat', PreviewSuratController::class)
    ->name('preview-surat');

// Mahasiswa routes
Route::middleware(['auth', 'mahasiswa', 'password.changed'])
    ->prefix('mahasiswa')
    ->name('mahasiswa.')
    ->group(base_path('routes/mahasiswa.php'));

// Admin routes
Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(base_path('routes/admin.php'));

// Kaprodi routes
Route::middleware(['auth', 'kaprodi'])
    ->prefix('kaprodi')
    ->name('kaprodi.')
    ->group(base_path('routes/kaprodi.php'));

require __DIR__.'/auth.php';

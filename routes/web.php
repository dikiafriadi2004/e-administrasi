<?php

use App\Http\Controllers\PreviewSuratController;
use Illuminate\Support\Facades\Route;

// ── Web Installer ──────────────────────────────────────────────────────────
Route::match(['GET', 'POST'], '/installer', function () {
    $installFile = public_path('install.php');
    if (! file_exists($installFile)) {
        return response('<h2 style="font-family:sans-serif;color:#dc2626;padding:40px">File install.php tidak ditemukan di public/.</h2>', 404);
    }

    // Cari PHP CLI binary yang benar (bukan FPM)
    $phpBinary = null;
    $candidates = [
        '/usr/bin/php',
        '/usr/local/bin/php',
        '/opt/homebrew/bin/php',
    ];

    // Tambahkan Herd PHP CLI dari PATH
    $herdBin = '/Users/'.get_current_user().'/Library/Application Support/Herd/bin';
    foreach (['php', 'php84', 'php83', 'php82'] as $bin) {
        $candidates[] = $herdBin.'/'.$bin;
    }

    // Tambahkan path eksplisit berdasarkan HOME
    $home = getenv('HOME') ?: ('/Users/'.get_current_user());
    $candidates[] = $home.'/Library/Application Support/Herd/bin/php';

    foreach ($candidates as $candidate) {
        if (file_exists($candidate) && is_executable($candidate)) {
            // Verifikasi ini adalah CLI bukan FPM
            $test = shell_exec(escapeshellarg($candidate).' -r "echo php_sapi_name();" 2>/dev/null');
            if ($test && str_contains(trim($test), 'cli')) {
                $phpBinary = $candidate;
                break;
            }
        }
    }

    // Fallback: gunakan `which php`
    if (! $phpBinary) {
        $which = trim(shell_exec('which php 2>/dev/null') ?? '');
        if ($which && file_exists($which)) {
            $phpBinary = $which;
        }
    }

    // Jika PHP CLI ditemukan, jalankan sebagai subprocess
    if ($phpBinary && function_exists('exec')) {
        $method = request()->method();
        $queryString = http_build_query(request()->query());

        $wrapperScript = sys_get_temp_dir().'/installer_'.getmypid().'.php';
        $wrapperContent = '<?php
$_GET = '.var_export(request()->query(), true).';
$_POST = '.var_export(request()->post(), true).';
$_SERVER[\'REQUEST_METHOD\'] = '.var_export($method, true).';
$_SERVER[\'QUERY_STRING\'] = '.var_export($queryString, true).';
$_SERVER[\'HTTP_HOST\'] = '.var_export(request()->getHost(), true).';
$_SERVER[\'REQUEST_URI\'] = '.var_export(request()->getRequestUri(), true).';
session_start();
$_SESSION = '.var_export(session()->all(), true).';
require '.var_export($installFile, true).';
';
        file_put_contents($wrapperScript, $wrapperContent);

        exec(escapeshellarg($phpBinary).' '.escapeshellarg($wrapperScript).' 2>&1', $lines, $code);
        @unlink($wrapperScript);

        return response(implode("\n", $lines));
    }

    // Fallback akhir — jalankan langsung (Plesk/Apache tidak butuh route ini)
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
        $role = auth()->user()->role;
        $route = $role === 'superadmin' ? 'superadmin.dashboard' : "{$role}.dashboard";

        return redirect()->route($route);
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

// Superadmin routes
Route::middleware(['auth', 'superadmin'])
    ->prefix('superadmin')
    ->name('superadmin.')
    ->group(base_path('routes/superadmin.php'));

require __DIR__.'/auth.php';

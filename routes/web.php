<?php

use App\Http\Controllers\PreviewSuratController;
use Illuminate\Support\Facades\Route;

// ── Web Installer ──────────────────────────────────────────────────────────
// Di Plesk/Apache: akses langsung via /install.php
// Di Herd/Nginx lokal: akses via /installer (route ini)
Route::match(['GET', 'POST'], '/installer', function () {
    $installFile = public_path('install.php');
    if (! file_exists($installFile)) {
        return response('<h2 style="font-family:sans-serif;color:#dc2626;padding:40px">File install.php tidak ditemukan di public/</h2>', 404);
    }
    // Hapus output buffering Laravel agar output installer bersih
    while (ob_get_level()) {
        ob_end_clean();
    }
    require $installFile;
    exit;
})->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class);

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

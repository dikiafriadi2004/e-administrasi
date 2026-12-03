<?php

use App\Http\Controllers\InstallerController;
use App\Http\Controllers\PreviewSuratController;
use Illuminate\Support\Facades\Route;

// ── Web Installer ──────────────────────────────────────────────────────────
Route::middleware(['web', 'installer.check'])->group(function () {
    Route::get('/installer', [InstallerController::class, 'index'])->name('installer.index');
    Route::post('/installer/database', [InstallerController::class, 'storeDatabase'])->name('installer.database');
    Route::post('/installer/setup', [InstallerController::class, 'runSetup'])->name('installer.setup');
    Route::post('/installer/prodi', [InstallerController::class, 'storeProdi'])->name('installer.prodi');
    Route::post('/installer/superadmin', [InstallerController::class, 'storeSuperadmin'])->name('installer.superadmin');
    Route::post('/installer/akun', [InstallerController::class, 'storeAkun'])->name('installer.akun');
});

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

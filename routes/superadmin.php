<?php

use App\Http\Controllers\Superadmin\DashboardController;
use App\Http\Controllers\Superadmin\ManualController;
use App\Http\Controllers\Superadmin\PenggunaProdiController;
use App\Http\Controllers\Superadmin\ProdiController;
use Illuminate\Support\Facades\Route;

Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

// Manual Book
Route::get('manual/download', [ManualController::class, 'download'])->name('manual.download');

// Prodi CRUD
Route::resource('prodis', ProdiController::class)->except('show');
Route::patch('prodis/{prodi}/toggle-aktif', [ProdiController::class, 'toggleAktif'])->name('prodis.toggleAktif');

// Pengguna per Prodi
Route::prefix('prodis/{prodi}/pengguna')->name('prodis.pengguna.')->group(function () {
    Route::get('/', [PenggunaProdiController::class, 'index'])->name('index');
    Route::post('/', [PenggunaProdiController::class, 'store'])->name('store');
    Route::delete('{user}', [PenggunaProdiController::class, 'destroy'])->name('destroy');
    Route::patch('{user}/reset-password', [PenggunaProdiController::class, 'resetPassword'])->name('resetPassword');
});

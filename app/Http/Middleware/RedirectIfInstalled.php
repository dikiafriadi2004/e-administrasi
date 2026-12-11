<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        // Cek marker file dulu (lebih cepat dari DB query)
        if (file_exists(storage_path('app/installed.lock'))) {
            return redirect()->route('login')->with('error', 'Aplikasi sudah terinstall.');
        }

        try {
            if (Schema::hasTable('users') &&
                User::where('role', 'superadmin')->exists()) {
                // Buat marker file jika belum ada
                @file_put_contents(storage_path('app/installed.lock'), now()->toISOString());

                return redirect()->route('login')
                    ->with('error', 'Aplikasi sudah terinstall.');
            }
        } catch (\Throwable $e) {
            // DB belum ada, installer boleh jalan
        }

        return $next($request);
    }
}

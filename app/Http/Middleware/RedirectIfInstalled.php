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
        try {
            if (Schema::hasTable('users') &&
                User::where('role', 'superadmin')->exists()) {
                return redirect()->route('login')
                    ->with('error', 'Aplikasi sudah terinstall.');
            }
        } catch (\Throwable $e) {
            // DB belum ada, installer boleh jalan
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        // Pastikan session fresh saat buka halaman login
        // agar CSRF token selalu valid dan tidak 419 saat submit
        if (! session()->has('_token')) {
            session()->regenerateToken();
        }

        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::user();

        $route = match ($user->role) {
            'superadmin' => 'superadmin.dashboard',
            'admin'      => 'admin.dashboard',
            'kaprodi'    => 'kaprodi.dashboard',
            default      => 'mahasiswa.dashboard',
        };

        return redirect()->intended(route($route));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}

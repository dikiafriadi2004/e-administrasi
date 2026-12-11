<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class PenggunaProdiController extends Controller
{
    public function index(Prodi $prodi): View
    {
        abort_unless(auth()->user()->isSuperadmin(), 403);

        $pengguna = $prodi->users()
            ->whereIn('role', ['admin', 'kaprodi'])
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        return view('superadmin.prodis.pengguna', compact('prodi', 'pengguna'));
    }

    public function store(Request $request, Prodi $prodi): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperadmin(), 403);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'role' => 'required|in:admin,kaprodi',
            'password' => 'required|string|min:8|confirmed',
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'prodi_id' => $prodi->id,
            'is_active' => true,
        ]);

        return back()->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function destroy(Prodi $prodi, User $user): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperadmin(), 403);
        abort_if($user->prodi_id !== $prodi->id, 403);

        Log::info('Superadmin deleted user', [
            'actor_id' => auth()->id(),
            'actor_name' => auth()->user()->name,
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_email' => $user->email,
            'user_role' => $user->role,
            'prodi_id' => $prodi->id,
        ]);

        $user->delete();

        return back()->with('success', 'Pengguna berhasil dihapus.');
    }

    public function resetPassword(Request $request, Prodi $prodi, User $user): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperadmin(), 403);
        abort_if($user->prodi_id !== $prodi->id, 403);

        $data = $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        Log::info('Superadmin reset password for user', [
            'actor_id' => auth()->id(),
            'actor_name' => auth()->user()->name,
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_email' => $user->email,
            'user_role' => $user->role,
            'prodi_id' => $prodi->id,
        ]);

        $user->update([
            'password' => Hash::make($data['password']),
            'password_changed_at' => null,
        ]);

        return back()->with('success', 'Password berhasil direset.');
    }
}

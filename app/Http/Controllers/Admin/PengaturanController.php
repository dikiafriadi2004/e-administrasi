<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    public function index(): View
    {
        $pengaturan = Pengaturan::orderBy('grup')->orderBy('key')->get()->groupBy('grup');

        return view('admin.pengaturan.index', compact('pengaturan'));
    }

    public function update(Request $request): RedirectResponse
    {
        $prodiId = auth()->user()->prodi_id;

        $allowedKeys = Pengaturan::withoutGlobalScopes()
            ->where('prodi_id', $prodiId)
            ->pluck('key')
            ->toArray();

        $rules = [];
        foreach ($allowedKeys as $key) {
            $rules[$key] = ['nullable', 'string', 'max:1000'];
        }
        $request->validate($rules);

        $data = $request->only($allowedKeys);

        foreach ($data as $key => $value) {
            // Hanya update key milik prodi yang sedang login
            if (Pengaturan::withoutGlobalScopes()
                ->where('key', $key)
                ->where('prodi_id', $prodiId)
                ->exists()) {
                Pengaturan::set($key, $value ?: null);
            }
        }

        Pengaturan::flushCache();

        Log::info('Admin updated system settings', [
            'actor_id' => auth()->id(),
            'actor_name' => auth()->user()->name,
            'prodi_id' => $prodiId,
            'keys_updated' => array_keys(array_filter($data, fn ($v) => $v !== null)),
        ]);

        return redirect()->route('admin.pengaturan.index')
            ->with('success', 'Pengaturan berhasil disimpan.');
    }
}

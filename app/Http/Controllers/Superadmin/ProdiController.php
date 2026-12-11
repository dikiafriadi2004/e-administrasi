<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Prodi;
use Database\Seeders\PengaturanSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProdiController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->isSuperadmin(), 403);

        $prodis = Prodi::withCount(['users', 'mahasiswas'])->orderBy('nama_prodi')->get();

        return view('superadmin.prodis.index', compact('prodis'));
    }

    public function create(): View
    {
        abort_unless(auth()->user()->isSuperadmin(), 403);

        return view('superadmin.prodis.create');
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperadmin(), 403);

        $data = $request->validate([
            'nama_prodi' => 'required|string|max:255',
            'kode_prodi' => 'required|string|max:50|unique:prodis,kode_prodi',
            'nama_fakultas' => 'nullable|string|max:255',
            'nama_universitas' => 'nullable|string|max:255',
            'alamat_prodi' => 'nullable|string|max:500',
            'kota_prodi' => 'nullable|string|max:100',
            'kode_institusi' => 'nullable|string|max:50',
            'logo' => 'nullable|image|max:2048',
            'is_aktif' => 'boolean',
        ]);

        if ($request->hasFile('logo')) {
            $data['logo'] = $request->file('logo')->store('logos', 'public');
        }

        $data['is_aktif'] = $request->boolean('is_aktif', true);

        $prodi = Prodi::create($data);

        // Seed pengaturan default lalu isi nilai dari form
        (new PengaturanSeeder)->run($prodi->id);

        $pengaturanMap = [
            'nama_prodi' => $request->nama_prodi,
            'nama_fakultas' => $request->nama_fakultas ?? '',
            'nama_universitas' => $request->nama_universitas ?? '',
            'kota_prodi' => $request->kota_prodi ?? '',
            'kode_prodi' => $request->kode_prodi,
            'kode_institusi' => $request->kode_institusi ?? '',
            'alamat_prodi' => $request->alamat_prodi ?? '',
        ];
        foreach ($pengaturanMap as $key => $value) {
            DB::table('pengaturan')
                ->where('key', $key)
                ->where('prodi_id', $prodi->id)
                ->update(['value' => $value]);
        }

        return redirect()->route('superadmin.prodis.index')
            ->with('success', 'Program studi berhasil ditambahkan.');
    }

    public function edit(Prodi $prodi): View
    {
        abort_unless(auth()->user()->isSuperadmin(), 403);

        return view('superadmin.prodis.edit', compact('prodi'));
    }

    public function update(Request $request, Prodi $prodi): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperadmin(), 403);

        $data = $request->validate([
            'nama_prodi' => 'required|string|max:255',
            'kode_prodi' => 'required|string|max:50|unique:prodis,kode_prodi,'.$prodi->id,
            'nama_fakultas' => 'nullable|string|max:255',
            'nama_universitas' => 'nullable|string|max:255',
            'alamat_prodi' => 'nullable|string|max:500',
            'kota_prodi' => 'nullable|string|max:100',
            'kode_institusi' => 'nullable|string|max:50',
            'logo' => 'nullable|image|max:2048',
            'is_aktif' => 'boolean',
        ]);

        if ($request->hasFile('logo')) {
            $data['logo'] = $request->file('logo')->store('logos', 'public');
        }

        $data['is_aktif'] = $request->boolean('is_aktif', true);

        $prodi->update($data);

        return redirect()->route('superadmin.prodis.index')
            ->with('success', 'Program studi berhasil diperbarui.');
    }

    public function destroy(Prodi $prodi): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperadmin(), 403);

        $prodi->delete();

        return redirect()->route('superadmin.prodis.index')
            ->with('success', 'Program studi berhasil dihapus.');
    }

    public function toggleAktif(Prodi $prodi): RedirectResponse
    {
        abort_unless(auth()->user()->isSuperadmin(), 403);

        $prodi->update(['is_aktif' => ! $prodi->is_aktif]);

        $status = $prodi->is_aktif ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Program studi berhasil {$status}.");
    }
}

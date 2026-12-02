<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Prodi;
use Database\Seeders\PengaturanSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProdiController extends Controller
{
    public function index(): View
    {
        $prodis = Prodi::withCount(['users', 'mahasiswas'])->orderBy('nama_prodi')->get();

        return view('superadmin.prodis.index', compact('prodis'));
    }

    public function create(): View
    {
        return view('superadmin.prodis.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_prodi'       => 'required|string|max:255',
            'kode_prodi'       => 'required|string|max:50|unique:prodis,kode_prodi',
            'nama_fakultas'    => 'nullable|string|max:255',
            'nama_universitas' => 'nullable|string|max:255',
            'alamat_prodi'     => 'nullable|string|max:500',
            'kota_prodi'       => 'nullable|string|max:100',
            'kode_institusi'   => 'nullable|string|max:50',
            'logo'             => 'nullable|image|max:2048',
            'is_aktif'         => 'boolean',
        ]);

        if ($request->hasFile('logo')) {
            $data['logo'] = $request->file('logo')->store('logos', 'public');
        }

        $data['is_aktif'] = $request->boolean('is_aktif', true);

        $prodi = Prodi::create($data);

        // Seed pengaturan default untuk prodi baru
        (new PengaturanSeeder())->run($prodi->id);

        return redirect()->route('superadmin.prodis.index')
            ->with('success', 'Program studi berhasil ditambahkan.');
    }

    public function edit(Prodi $prodi): View
    {
        return view('superadmin.prodis.edit', compact('prodi'));
    }

    public function update(Request $request, Prodi $prodi): RedirectResponse
    {
        $data = $request->validate([
            'nama_prodi'       => 'required|string|max:255',
            'kode_prodi'       => 'required|string|max:50|unique:prodis,kode_prodi,'.$prodi->id,
            'nama_fakultas'    => 'nullable|string|max:255',
            'nama_universitas' => 'nullable|string|max:255',
            'alamat_prodi'     => 'nullable|string|max:500',
            'kota_prodi'       => 'nullable|string|max:100',
            'kode_institusi'   => 'nullable|string|max:50',
            'logo'             => 'nullable|image|max:2048',
            'is_aktif'         => 'boolean',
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
        $prodi->delete();

        return redirect()->route('superadmin.prodis.index')
            ->with('success', 'Program studi berhasil dihapus.');
    }

    public function toggleAktif(Prodi $prodi): RedirectResponse
    {
        $prodi->update(['is_aktif' => ! $prodi->is_aktif]);

        $status = $prodi->is_aktif ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Program studi berhasil {$status}.");
    }
}

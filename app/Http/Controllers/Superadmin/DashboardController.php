<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\PengajuanJudul;
use App\Models\PengajuanSurat;
use App\Models\Prodi;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->isSuperadmin(), 403);

        $totalProdis = Prodi::count();
        $totalMahasiswas = Mahasiswa::withoutGlobalScope('prodi')->count();
        $totalPengajuanSurat = PengajuanSurat::withoutGlobalScope('prodi')->count();
        $totalPengajuanJudul = PengajuanJudul::withoutGlobalScope('prodi')->count();

        $ringkasanProdis = Prodi::withCount([
            'users',
            'mahasiswas',
            'pengajuanSurat',
            'pengajuanJudul',
        ])->orderBy('nama_prodi')->get();

        return view('superadmin.dashboard', compact(
            'totalProdis',
            'totalMahasiswas',
            'totalPengajuanSurat',
            'totalPengajuanJudul',
            'ringkasanProdis',
        ));
    }
}

<x-layouts.superadmin :title="'Dashboard Superadmin'">

    {{-- Stat Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4 mb-8">

        <div class="rounded-2xl border border-gray-800 bg-gray-900 p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-slate-400 uppercase tracking-wider">Total Prodi</p>
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-900/60">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-indigo-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>
                    </svg>
                </div>
            </div>
            <p class="mt-3 text-3xl font-bold text-white">{{ $totalProdis }}</p>
            <p class="mt-1 text-xs text-slate-500">Program studi terdaftar</p>
        </div>

        <div class="rounded-2xl border border-gray-800 bg-gray-900 p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-slate-400 uppercase tracking-wider">Total Mahasiswa</p>
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-sky-900/60">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-sky-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                </div>
            </div>
            <p class="mt-3 text-3xl font-bold text-white">{{ $totalMahasiswas }}</p>
            <p class="mt-1 text-xs text-slate-500">Di semua prodi</p>
        </div>

        <div class="rounded-2xl border border-gray-800 bg-gray-900 p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-slate-400 uppercase tracking-wider">Pengajuan Surat</p>
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-900/60">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" x2="8" y1="13" y2="13"/><line x1="16" x2="8" y1="17" y2="17"/><polyline points="10 9 9 9 8 9"/>
                    </svg>
                </div>
            </div>
            <p class="mt-3 text-3xl font-bold text-white">{{ $totalPengajuanSurat }}</p>
            <p class="mt-1 text-xs text-slate-500">Total semua waktu</p>
        </div>

        <div class="rounded-2xl border border-gray-800 bg-gray-900 p-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-slate-400 uppercase tracking-wider">Pengajuan Judul</p>
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-violet-900/60">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-violet-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                    </svg>
                </div>
            </div>
            <p class="mt-3 text-3xl font-bold text-white">{{ $totalPengajuanJudul }}</p>
            <p class="mt-1 text-xs text-slate-500">Total semua waktu</p>
        </div>
    </div>

    {{-- Ringkasan Per Prodi --}}
    <div class="rounded-2xl border border-gray-800 bg-gray-900 overflow-hidden">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-800">
            <h2 class="text-sm font-semibold text-slate-100">Ringkasan Per Program Studi</h2>
            <a href="{{ route('superadmin.prodis.create') }}"
               class="flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-indigo-500 transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 12h14"/><path d="M12 5v14"/>
                </svg>
                Tambah Prodi
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-800">
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-400">Program Studi</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-400">Kode</th>
                        <th class="px-6 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-400">Pengguna</th>
                        <th class="px-6 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-400">Mahasiswa</th>
                        <th class="px-6 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-400">Pengajuan Surat</th>
                        <th class="px-6 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-400">Pengajuan Judul</th>
                        <th class="px-6 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-400">Status</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-800">
                    @forelse ($ringkasanProdis as $prodi)
                        <tr class="hover:bg-gray-800/50 transition-colors">
                            <td class="px-6 py-4">
                                <p class="font-medium text-slate-100">{{ $prodi->nama_prodi }}</p>
                                <p class="text-xs text-slate-500">{{ $prodi->nama_universitas }}</p>
                            </td>
                            <td class="px-6 py-4">
                                <span class="rounded-md bg-gray-800 px-2 py-0.5 font-mono text-xs text-slate-300">{{ $prodi->kode_prodi }}</span>
                            </td>
                            <td class="px-6 py-4 text-center text-slate-300">{{ $prodi->users_count }}</td>
                            <td class="px-6 py-4 text-center text-slate-300">{{ $prodi->mahasiswas_count }}</td>
                            <td class="px-6 py-4 text-center text-slate-300">{{ $prodi->pengajuan_surat_count }}</td>
                            <td class="px-6 py-4 text-center text-slate-300">{{ $prodi->pengajuan_judul_count }}</td>
                            <td class="px-6 py-4 text-center">
                                @if ($prodi->is_aktif)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-900/60 px-2.5 py-0.5 text-xs font-medium text-emerald-400">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-gray-800 px-2.5 py-0.5 text-xs font-medium text-slate-400">
                                        <span class="h-1.5 w-1.5 rounded-full bg-slate-500"></span>
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('superadmin.prodis.pengguna.index', $prodi) }}"
                                   class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-xs font-medium text-indigo-400 hover:bg-indigo-900/50 transition-colors">
                                    Kelola
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-sm text-slate-500">
                                Belum ada program studi. <a href="{{ route('superadmin.prodis.create') }}" class="text-indigo-400 hover:underline">Tambah sekarang</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</x-layouts.superadmin>

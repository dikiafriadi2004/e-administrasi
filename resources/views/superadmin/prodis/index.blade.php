<x-layouts.superadmin :title="'Program Studi'">

    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-white">Program Studi</h1>
            <p class="text-sm text-slate-400 mt-0.5">Kelola semua program studi dalam sistem</p>
        </div>
        <a href="{{ route('superadmin.prodis.create') }}"
           class="flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 transition-colors shadow-lg shadow-indigo-900/50">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M5 12h14"/><path d="M12 5v14"/>
            </svg>
            Tambah Prodi
        </a>
    </div>

    <div class="rounded-2xl border border-gray-800 bg-gray-900 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-800">
                        <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-400">Program Studi</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-400">Kode</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-400">Universitas</th>
                        <th class="px-6 py-3.5 text-center text-xs font-semibold uppercase tracking-wider text-slate-400">Pengguna</th>
                        <th class="px-6 py-3.5 text-center text-xs font-semibold uppercase tracking-wider text-slate-400">Mahasiswa</th>
                        <th class="px-6 py-3.5 text-center text-xs font-semibold uppercase tracking-wider text-slate-400">Status</th>
                        <th class="px-6 py-3.5 text-right text-xs font-semibold uppercase tracking-wider text-slate-400">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-800">
                    @forelse ($prodis as $prodi)
                        <tr class="hover:bg-gray-800/50 transition-colors">
                            <td class="px-6 py-4">
                                <p class="font-semibold text-slate-100">{{ $prodi->nama_prodi }}</p>
                                <p class="text-xs text-slate-500">{{ $prodi->nama_fakultas }}</p>
                            </td>
                            <td class="px-6 py-4">
                                <span class="rounded-md bg-gray-800 px-2 py-0.5 font-mono text-xs text-slate-300">{{ $prodi->kode_prodi }}</span>
                            </td>
                            <td class="px-6 py-4 text-slate-300">{{ $prodi->nama_universitas ?? '—' }}</td>
                            <td class="px-6 py-4 text-center text-slate-300">{{ $prodi->users_count }}</td>
                            <td class="px-6 py-4 text-center text-slate-300">{{ $prodi->mahasiswas_count }}</td>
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
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('superadmin.prodis.pengguna.index', $prodi) }}"
                                       class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-sky-400 hover:bg-sky-900/40 transition-colors"
                                       title="Kelola pengguna">Pengguna</a>
                                    <a href="{{ route('superadmin.prodis.edit', $prodi) }}"
                                       class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-indigo-400 hover:bg-indigo-900/40 transition-colors"
                                       title="Edit">Edit</a>
                                    <form method="POST" action="{{ route('superadmin.prodis.toggleAktif', $prodi) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit"
                                                class="rounded-lg px-2.5 py-1.5 text-xs font-medium transition-colors {{ $prodi->is_aktif ? 'text-amber-400 hover:bg-amber-900/40' : 'text-emerald-400 hover:bg-emerald-900/40' }}">
                                            {{ $prodi->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('superadmin.prodis.destroy', $prodi) }}"
                                          onsubmit="return confirm('Hapus prodi {{ $prodi->nama_prodi }}? Tindakan ini tidak dapat dibatalkan.')">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                                class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-red-400 hover:bg-red-900/40 transition-colors">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-16 text-center text-sm text-slate-500">
                                Belum ada program studi.
                                <a href="{{ route('superadmin.prodis.create') }}" class="text-indigo-400 hover:underline">Tambah sekarang</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</x-layouts.superadmin>

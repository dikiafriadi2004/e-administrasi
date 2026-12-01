<x-layouts.superadmin :title="'Pengguna — ' . $prodi->nama_prodi">

    <div class="mb-6">
        <a href="{{ route('superadmin.prodis.index') }}"
           class="inline-flex items-center gap-1.5 text-sm text-indigo-400 hover:text-indigo-300 transition-colors">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>
            </svg>
            Kembali ke daftar prodi
        </a>
        <div class="mt-3 flex items-start justify-between">
            <div>
                <h1 class="text-xl font-bold text-white">{{ $prodi->nama_prodi }}</h1>
                <p class="text-sm text-slate-400 mt-0.5">Kelola admin dan kaprodi untuk prodi ini</p>
            </div>
            <span class="{{ $prodi->is_aktif ? 'bg-emerald-900/60 text-emerald-400' : 'bg-gray-800 text-slate-400' }} inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium">
                <span class="h-1.5 w-1.5 rounded-full {{ $prodi->is_aktif ? 'bg-emerald-400' : 'bg-slate-500' }}"></span>
                {{ $prodi->is_aktif ? 'Aktif' : 'Nonaktif' }}
            </span>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-5">

        {{-- Daftar Pengguna --}}
        <div class="lg:col-span-3">
            <div class="rounded-2xl border border-gray-800 bg-gray-900 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-800">
                    <h2 class="text-sm font-semibold text-slate-100">Daftar Pengguna</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-800">
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-400">Nama</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-400">Role</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-slate-400">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-800">
                            @forelse ($pengguna as $user)
                                <tr class="hover:bg-gray-800/50 transition-colors">
                                    <td class="px-6 py-4">
                                        <p class="font-medium text-slate-100">{{ $user->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $user->email }}</p>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="{{ $user->role === 'admin' ? 'bg-sky-900/60 text-sky-400' : 'bg-violet-900/60 text-violet-400' }} rounded-full px-2.5 py-0.5 text-xs font-medium capitalize">
                                            {{ $user->role }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center justify-end gap-1" x-data="{ openReset: false }">
                                            {{-- Reset password inline --}}
                                            <button @click="openReset = !openReset"
                                                    class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-amber-400 hover:bg-amber-900/40 transition-colors">
                                                Reset Password
                                            </button>

                                            <form method="POST" action="{{ route('superadmin.prodis.pengguna.destroy', [$prodi, $user]) }}"
                                                  onsubmit="return confirm('Hapus pengguna {{ $user->name }}?')">
                                                @csrf @method('DELETE')
                                                <button type="submit"
                                                        class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-red-400 hover:bg-red-900/40 transition-colors">
                                                    Hapus
                                                </button>
                                            </form>

                                            {{-- Reset password form --}}
                                            <div x-show="openReset" @click.outside="openReset = false"
                                                 x-transition class="absolute right-6 mt-24 z-10 w-72 rounded-2xl border border-gray-700 bg-gray-900 p-4 shadow-xl">
                                                <p class="text-xs font-semibold text-slate-300 mb-3">Reset password untuk {{ $user->name }}</p>
                                                <form method="POST" action="{{ route('superadmin.prodis.pengguna.resetPassword', [$prodi, $user]) }}">
                                                    @csrf @method('PATCH')
                                                    <div class="space-y-2.5">
                                                        <input type="password" name="password" placeholder="Password baru (min. 8)"
                                                               class="w-full rounded-xl border border-gray-700 bg-gray-800 px-3 py-2 text-xs text-slate-100 placeholder-slate-500 focus:border-indigo-500 focus:outline-none">
                                                        <input type="password" name="password_confirmation" placeholder="Konfirmasi password"
                                                               class="w-full rounded-xl border border-gray-700 bg-gray-800 px-3 py-2 text-xs text-slate-100 placeholder-slate-500 focus:border-indigo-500 focus:outline-none">
                                                        <button type="submit"
                                                                class="w-full rounded-xl bg-indigo-600 py-2 text-xs font-semibold text-white hover:bg-indigo-500 transition-colors">
                                                            Simpan Password Baru
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-6 py-12 text-center text-sm text-slate-500">
                                        Belum ada pengguna untuk prodi ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Tambah Pengguna --}}
        <div class="lg:col-span-2">
            <div class="rounded-2xl border border-gray-800 bg-gray-900 p-6">
                <h2 class="text-sm font-semibold text-slate-100 mb-5">Tambah Pengguna Baru</h2>
                <form method="POST" action="{{ route('superadmin.prodis.pengguna.store', $prodi) }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1.5">Nama Lengkap <span class="text-red-400">*</span></label>
                        <input type="text" name="name" value="{{ old('name') }}"
                               class="w-full rounded-xl border border-gray-700 bg-gray-800 px-3.5 py-2.5 text-sm text-slate-100 placeholder-slate-500 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                               placeholder="Nama pengguna">
                        @error('name') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1.5">Email <span class="text-red-400">*</span></label>
                        <input type="email" name="email" value="{{ old('email') }}"
                               class="w-full rounded-xl border border-gray-700 bg-gray-800 px-3.5 py-2.5 text-sm text-slate-100 placeholder-slate-500 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                               placeholder="email@contoh.com">
                        @error('email') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1.5">Role <span class="text-red-400">*</span></label>
                        <select name="role"
                                class="w-full rounded-xl border border-gray-700 bg-gray-800 px-3.5 py-2.5 text-sm text-slate-100 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                            <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                            <option value="kaprodi" {{ old('role') === 'kaprodi' ? 'selected' : '' }}>Kaprodi</option>
                        </select>
                        @error('role') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1.5">Password <span class="text-red-400">*</span></label>
                        <input type="password" name="password"
                               class="w-full rounded-xl border border-gray-700 bg-gray-800 px-3.5 py-2.5 text-sm text-slate-100 placeholder-slate-500 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                               placeholder="Min. 8 karakter">
                        @error('password') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1.5">Konfirmasi Password <span class="text-red-400">*</span></label>
                        <input type="password" name="password_confirmation"
                               class="w-full rounded-xl border border-gray-700 bg-gray-800 px-3.5 py-2.5 text-sm text-slate-100 placeholder-slate-500 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                               placeholder="Ulangi password">
                    </div>

                    <button type="submit"
                            class="w-full rounded-xl bg-indigo-600 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 transition-colors shadow-lg shadow-indigo-900/50">
                        Tambah Pengguna
                    </button>
                </form>
            </div>
        </div>
    </div>

</x-layouts.superadmin>

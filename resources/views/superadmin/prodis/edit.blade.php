<x-layouts.superadmin :title="'Edit Program Studi'">

    <div class="mb-6">
        <a href="{{ route('superadmin.prodis.index') }}"
           class="inline-flex items-center gap-1.5 text-sm text-indigo-400 hover:text-indigo-300 transition-colors">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>
            </svg>
            Kembali ke daftar prodi
        </a>
        <h1 class="mt-3 text-xl font-bold text-white">Edit — {{ $prodi->nama_prodi }}</h1>
    </div>

    <div class="max-w-2xl">
        <form method="POST" action="{{ route('superadmin.prodis.update', $prodi) }}" enctype="multipart/form-data">
            @csrf @method('PUT')

            <div class="rounded-2xl border border-gray-800 bg-gray-900 divide-y divide-gray-800">

                <div class="px-6 py-5 space-y-5">
                    <h2 class="text-sm font-semibold text-slate-300">Informasi Dasar</h2>

                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1.5">Nama Program Studi <span class="text-red-400">*</span></label>
                        <input type="text" name="nama_prodi" value="{{ old('nama_prodi', $prodi->nama_prodi) }}"
                               class="w-full rounded-xl border border-gray-700 bg-gray-800 px-3.5 py-2.5 text-sm text-slate-100 placeholder-slate-500 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                        @error('nama_prodi') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1.5">Kode Prodi <span class="text-red-400">*</span></label>
                        <input type="text" name="kode_prodi" value="{{ old('kode_prodi', $prodi->kode_prodi) }}"
                               class="w-full rounded-xl border border-gray-700 bg-gray-800 px-3.5 py-2.5 text-sm text-slate-100 placeholder-slate-500 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                        @error('kode_prodi') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1.5">Nama Fakultas</label>
                        <input type="text" name="nama_fakultas" value="{{ old('nama_fakultas', $prodi->nama_fakultas) }}"
                               class="w-full rounded-xl border border-gray-700 bg-gray-800 px-3.5 py-2.5 text-sm text-slate-100 placeholder-slate-500 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                        @error('nama_fakultas') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1.5">Nama Universitas</label>
                        <input type="text" name="nama_universitas" value="{{ old('nama_universitas', $prodi->nama_universitas) }}"
                               class="w-full rounded-xl border border-gray-700 bg-gray-800 px-3.5 py-2.5 text-sm text-slate-100 placeholder-slate-500 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                        @error('nama_universitas') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="px-6 py-5 space-y-5">
                    <h2 class="text-sm font-semibold text-slate-300">Lokasi & Identitas</h2>

                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1.5">Alamat Prodi</label>
                        <input type="text" name="alamat_prodi" value="{{ old('alamat_prodi', $prodi->alamat_prodi) }}"
                               class="w-full rounded-xl border border-gray-700 bg-gray-800 px-3.5 py-2.5 text-sm text-slate-100 placeholder-slate-500 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                        @error('alamat_prodi') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1.5">Kota</label>
                        <input type="text" name="kota_prodi" value="{{ old('kota_prodi', $prodi->kota_prodi) }}"
                               class="w-full rounded-xl border border-gray-700 bg-gray-800 px-3.5 py-2.5 text-sm text-slate-100 placeholder-slate-500 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                        @error('kota_prodi') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1.5">Kode Institusi</label>
                        <input type="text" name="kode_institusi" value="{{ old('kode_institusi', $prodi->kode_institusi) }}"
                               class="w-full rounded-xl border border-gray-700 bg-gray-800 px-3.5 py-2.5 text-sm text-slate-100 placeholder-slate-500 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                        @error('kode_institusi') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-400 mb-1.5">Logo (kosongkan jika tidak diganti)</label>
                        @if ($prodi->logo)
                            <div class="mb-2">
                                <img src="{{ asset('storage/'.$prodi->logo) }}" alt="Logo" class="h-12 w-12 rounded-lg object-contain bg-gray-800 p-1">
                            </div>
                        @endif
                        <input type="file" name="logo" accept="image/*"
                               class="w-full rounded-xl border border-gray-700 bg-gray-800 px-3.5 py-2.5 text-sm text-slate-400 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-1 file:text-xs file:font-medium file:text-white hover:file:bg-indigo-500">
                        @error('logo') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="px-6 py-5">
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="hidden" name="is_aktif" value="0">
                        <input type="checkbox" name="is_aktif" value="1" {{ old('is_aktif', $prodi->is_aktif) ? 'checked' : '' }}
                               class="h-4 w-4 rounded border-gray-700 bg-gray-800 text-indigo-600 focus:ring-indigo-500 focus:ring-offset-gray-900">
                        <span class="text-sm font-medium text-slate-300">Prodi aktif</span>
                    </label>
                </div>
            </div>

            <div class="mt-6 flex items-center gap-3">
                <button type="submit"
                        class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 transition-colors shadow-lg shadow-indigo-900/50">
                    Simpan Perubahan
                </button>
                <a href="{{ route('superadmin.prodis.index') }}"
                   class="rounded-xl border border-gray-700 px-5 py-2.5 text-sm font-medium text-slate-300 hover:bg-gray-800 transition-colors">
                    Batal
                </a>
            </div>
        </form>
    </div>

</x-layouts.superadmin>

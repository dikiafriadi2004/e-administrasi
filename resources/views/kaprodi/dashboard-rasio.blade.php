<x-app-layout>
    <x-slot name="title">Rasio Dosen</x-slot>

    <div class="space-y-4">

        {{-- Header + filter tahun --}}
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold text-slate-800">Dashboard Rasio Dosen</h2>
                <p class="text-sm text-slate-500">
                    Bimbingan aktif (lintas tahun) &amp; penugasan penguji tahun akademik
                    <span class="font-semibold text-slate-700">{{ $tahunDipilih }}</span>.
                    @if ($tahunDipilih !== $tahunAktif)
                        <span class="ml-1 inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-700">
                            <x-icon name="clock" class="h-3 w-3" /> Data historis
                        </span>
                    @else
                        <span class="ml-1 inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-700">
                            <x-icon name="check-circle" class="h-3 w-3" /> Tahun aktif
                        </span>
                    @endif
                </p>
            </div>

            {{-- Dropdown pilih tahun --}}
            <form method="GET" action="" class="flex items-center gap-2">
                <label class="text-xs font-medium text-slate-500">Tahun Akademik:</label>
                <select name="tahun" onchange="this.form.submit()"
                    class="rounded-lg border-slate-200 py-1.5 pl-3 pr-8 text-sm shadow-sm focus:border-brand-400 focus:ring-brand-400">
                    @foreach ($tahunTersedia as $ta)
                        <option value="{{ $ta }}" {{ $ta === $tahunDipilih ? 'selected' : '' }}>
                            {{ $ta }}{{ $ta === $tahunAktif ? ' (Aktif)' : '' }}
                        </option>
                    @endforeach
                    {{-- Jika belum ada data sama sekali --}}
                    @if (empty($tahunTersedia))
                        <option value="{{ $tahunAktif }}" selected>{{ $tahunAktif }} (Aktif)</option>
                    @endif
                </select>

                <label class="text-xs font-medium text-slate-500 ml-3">Bulan:</label>
                <select name="bulan" onchange="this.form.submit()"
                    class="rounded-lg border-slate-200 py-1.5 pl-3 pr-8 text-sm shadow-sm focus:border-brand-400 focus:ring-brand-400">
                    <option value="">Semua Bulan</option>
                    <option value="8" {{ $bulan === 8 ? 'selected' : '' }}>Agustus</option>
                    <option value="9" {{ $bulan === 9 ? 'selected' : '' }}>September</option>
                    <option value="10" {{ $bulan === 10 ? 'selected' : '' }}>Oktober</option>
                    <option value="11" {{ $bulan === 11 ? 'selected' : '' }}>November</option>
                    <option value="12" {{ $bulan === 12 ? 'selected' : '' }}>Desember</option>
                    <option value="1" {{ $bulan === 1 ? 'selected' : '' }}>Januari</option>
                    <option value="2" {{ $bulan === 2 ? 'selected' : '' }}>Februari</option>
                    <option value="3" {{ $bulan === 3 ? 'selected' : '' }}>Maret</option>
                    <option value="4" {{ $bulan === 4 ? 'selected' : '' }}>April</option>
                    <option value="5" {{ $bulan === 5 ? 'selected' : '' }}>Mei</option>
                    <option value="6" {{ $bulan === 6 ? 'selected' : '' }}>Juni</option>
                    <option value="7" {{ $bulan === 7 ? 'selected' : '' }}>Juli</option>
                </select>
            </form>
        </div>

        {{-- Info reset tahunan --}}
        <div class="rounded-xl border border-blue-100 bg-blue-50 px-4 py-3 text-xs text-blue-700">
            <span class="font-semibold">Info:</span>
            <strong>Bimbingan Aktif</strong> = mahasiswa yang judulnya disetujui dan belum ada sidang skripsi berstatus selesai.
            <strong>Bimbingan Selesai</strong> = mahasiswa yang sudah sidang skripsi selesai/wisuda.
            Kedua hitungan ini <em>tanpa batas tahun akademik</em> — mahasiswa yang mengajukan judul tahun lalu tetap terhitung.
            @if ($bulan)
                <strong>Penguji I &amp; II</strong> dihitung dari event seminar/sidang pada bulan
                <span class="font-semibold">{{ $namaBulan }} {{ $bulan >= 8 ? explode('/', $tahunDipilih)[0] : (explode('/', $tahunDipilih)[1] ?? (explode('/', $tahunDipilih)[0]+1)) }}</span>
                dalam tahun akademik <span class="font-semibold">{{ $tahunDipilih }}</span>.
            @else
                <strong>Penguji I &amp; II</strong> dihitung dari event seminar/sidang dalam tahun akademik
                <span class="font-semibold">{{ $tahunDipilih }}</span>
                (Agustus {{ explode('/', $tahunDipilih)[0] }} – Juli {{ explode('/', $tahunDipilih)[1] ?? (explode('/', $tahunDipilih)[0]+1) }}).
            @endif
        </div>

        {{-- Chart Bar Rasio Dosen --}}
        @if ($rasio->isNotEmpty())
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="mb-4 flex items-center justify-between gap-3">
                <h3 class="text-sm font-semibold text-slate-700">Visualisasi Beban per Dosen</h3>
                <div class="flex items-center gap-3 text-xs text-slate-400">
                    <span class="flex items-center gap-1.5"><span class="inline-block h-2.5 w-2.5 rounded-sm bg-teal-500"></span>Bimbingan Aktif</span>
                    <span class="flex items-center gap-1.5"><span class="inline-block h-2.5 w-2.5 rounded-sm bg-slate-400"></span>Bimbingan Selesai</span>
                    <span class="flex items-center gap-1.5"><span class="inline-block h-2.5 w-2.5 rounded-sm bg-sky-400"></span>Penguji I</span>
                    <span class="flex items-center gap-1.5"><span class="inline-block h-2.5 w-2.5 rounded-sm bg-violet-400"></span>Penguji II</span>
                </div>
            </div>
            <div style="position:relative; height:280px;">
                <canvas id="rasioChart"></canvas>
            </div>
        </div>
        @endif

        {{-- Tabel rasio --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 text-left">Nama Dosen</th>
                        <th class="px-5 py-3 text-left">NIP</th>
                        <th class="px-5 py-3 text-center" title="Mahasiswa yang judulnya disetujui dan belum sidang selesai">Bimbingan Aktif</th>
                        <th class="px-5 py-3 text-center" title="Mahasiswa yang sudah sidang skripsi selesai/wisuda">Bimbingan Selesai</th>
                        <th class="px-5 py-3 text-center" title="Total bimbingan aktif + selesai">Total Bimbingan</th>
                        <th class="px-5 py-3 text-center" title="Jumlah mahasiswa yang diuji sebagai Penguji I pada tahun akademik ini">Penguji I{{ $bulan ? ' ('.$namaBulan.')' : '' }}</th>
                        <th class="px-5 py-3 text-center" title="Jumlah mahasiswa yang diuji sebagai Penguji II pada tahun akademik ini">Penguji II{{ $bulan ? ' ('.$namaBulan.')' : '' }}</th>
                        <th class="px-5 py-3 text-center">Total Penguji</th>
                        <th class="px-5 py-3 text-center">Kapasitas Maks</th>
                        <th class="px-5 py-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rasio as $dosen)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-5 py-3 font-medium text-slate-800">{{ $dosen->nama }}</td>
                            <td class="px-5 py-3 font-mono text-xs text-slate-500">{{ $dosen->nip }}</td>
                            <td class="px-5 py-3 text-center">
                                <span class="font-bold {{ $dosen->bimbingan_aktif > 0 ? 'text-teal-600' : 'text-slate-300' }}">
                                    {{ $dosen->bimbingan_aktif }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-center">
                                <span class="inline-flex items-center gap-1 font-bold {{ $dosen->bimbingan_selesai > 0 ? 'text-slate-600' : 'text-slate-300' }}">
                                    {{ $dosen->bimbingan_selesai }}
                                    @if($dosen->bimbingan_selesai > 0)
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                    @endif
                                </span>
                            </td>
                            <td class="px-5 py-3 text-center">
                                <span class="font-bold {{ $dosen->jumlah_bimbingan > 0 ? 'text-brand-600' : 'text-slate-300' }}">
                                    {{ $dosen->jumlah_bimbingan }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-center">
                                <span class="font-bold {{ $dosen->jumlah_penguji_1 > 0 ? 'text-sky-600' : 'text-slate-300' }}">
                                    {{ $dosen->jumlah_penguji_1 }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-center">
                                <span class="font-bold {{ $dosen->jumlah_penguji_2 > 0 ? 'text-violet-600' : 'text-slate-300' }}">
                                    {{ $dosen->jumlah_penguji_2 }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-center">
                                <span class="font-bold {{ $dosen->jumlah_pengujian > 0 ? 'text-indigo-600' : 'text-slate-300' }}">
                                    {{ $dosen->jumlah_pengujian }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-center text-slate-500">{{ $dosen->kapasitas_maksimal ?? '∞' }}</td>
                            <td class="px-5 py-3 text-center">
                                @if ($dosen->isKapasitasPenuh())
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-medium text-red-700 ring-1 ring-inset ring-red-200">
                                        <span class="h-1.5 w-1.5 rounded-full bg-red-400 shrink-0"></span>Penuh
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-200">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 shrink-0"></span>Tersedia
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-5 py-10 text-center">
                                <div class="flex flex-col items-center gap-2 text-slate-400">
                                    <x-icon name="users" class="h-8 w-8" />
                                    <p class="text-sm">Belum ada data dosen untuk tahun akademik {{ $tahunDipilih }}.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($rasio->isNotEmpty())
                    <tfoot class="border-t bg-slate-50 text-xs font-semibold text-slate-500">
                        <tr>
                            <td colspan="2" class="px-5 py-2.5 text-right">Total</td>
                            <td class="px-5 py-2.5 text-center text-teal-600">{{ $rasio->sum('bimbingan_aktif') }}</td>
                            <td class="px-5 py-2.5 text-center text-slate-600">{{ $rasio->sum('bimbingan_selesai') }}</td>
                            <td class="px-5 py-2.5 text-center text-brand-600">{{ $rasio->sum('jumlah_bimbingan') }}</td>
                            <td class="px-5 py-2.5 text-center text-sky-600">{{ $rasio->sum('jumlah_penguji_1') }}</td>
                            <td class="px-5 py-2.5 text-center text-violet-600">{{ $rasio->sum('jumlah_penguji_2') }}</td>
                            <td class="px-5 py-2.5 text-center text-indigo-600">{{ $rasio->sum('jumlah_pengujian') }}</td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

    </div>
</x-app-layout>
@if ($rasio->isNotEmpty())
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('rasioChart');
    if (!ctx) return;

    const fullNames = @json($rasio->pluck('nama')->values());
    const labels    = fullNames.map(n => n.length > 22 ? n.substring(0, 22) + '\u2026' : n);
    const bimbAktif  = @json($rasio->pluck('bimbingan_aktif')->values());
    const bimbSelesai = @json($rasio->pluck('bimbingan_selesai')->values());
    const penguji1  = @json($rasio->pluck('jumlah_penguji_1')->values());
    const penguji2  = @json($rasio->pluck('jumlah_penguji_2')->values());

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels,
            datasets: [
                { label: 'Bimbingan Aktif',   data: bimbAktif,   backgroundColor: 'rgba(20,184,166,0.85)',  borderColor: 'rgba(15,118,110,1)',  borderWidth:1, borderRadius:4 },
                { label: 'Bimbingan Selesai', data: bimbSelesai, backgroundColor: 'rgba(148,163,184,0.85)', borderColor: 'rgba(100,116,139,1)', borderWidth:1, borderRadius:4 },
                { label: 'Penguji I',         data: penguji1,    backgroundColor: 'rgba(56,189,248,0.85)',  borderColor: 'rgba(14,165,233,1)',  borderWidth:1, borderRadius:4 },
                { label: 'Penguji II',        data: penguji2,    backgroundColor: 'rgba(167,139,250,0.85)', borderColor: 'rgba(139,92,246,1)',  borderWidth:1, borderRadius:4 },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        title: (items) => fullNames[items[0].dataIndex] ?? items[0].label,
                        label: (item)  => ` ${item.dataset.label}: ${item.raw} mahasiswa`,
                    },
                },
            },
            scales: {
                x: { grid: { display: false }, ticks: { font: { size:11 }, maxRotation:30, color:'#64748b' } },
                y: { beginAtZero: true, ticks: { stepSize:1, precision:0, color:'#64748b', font:{size:11} }, grid: { color:'rgba(0,0,0,0.05)' } },
            },
        },
    });
});
</script>
@endpush
@endif

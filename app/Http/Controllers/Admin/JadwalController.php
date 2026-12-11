<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\InvalidStateTransitionException;
use App\Exceptions\SuratGenerationException;
use App\Http\Controllers\Controller;
use App\Models\BerkasPengajuan;
use App\Models\PengajuanSurat;
use App\Models\StatusHistory;
use App\Services\NomorSuratService;
use App\Services\PengajuanStateService;
use App\Services\SuratGeneratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin: lihat semua jadwal yang sudah ditetapkan kaprodi (seminar & sidang)
 * dan generate surat undangan + upload scan ke masing-masing mahasiswa.
 */
class JadwalController extends Controller
{
    public function __construct(
        private readonly SuratGeneratorService $generator,
        private readonly PengajuanStateService $stateService,
        private readonly NomorSuratService $nomorService,
    ) {}

    /** Daftar semua pengajuan seminar & sidang yang sudah disetujui Kaprodi */
    public function index(): View
    {
        $perPage = (int) min(max((int) request('perPage', 10), 5), 100);

        // Sudah ada jadwal — tampil di tabel utama
        $jadwal = PengajuanSurat::whereIn('jenis_surat', ['seminar_proposal', 'sidang_skripsi'])
            ->whereNotNull('tanggal_jadwal')
            ->with([
                'mahasiswa.user',
                'pengajuanJudul.dosenPembimbing',
                'dosenPenguji',
                'dosenPenguji2',
            ])
            ->orderBy('tanggal_jadwal')
            ->paginate($perPage, ['*'], 'jadwal')
            ->withQueryString();

        // Disetujui Kaprodi tapi jadwal BELUM ditetapkan Admin — perlu tindakan
        $menungguJadwal = PengajuanSurat::whereIn('jenis_surat', ['seminar_proposal', 'sidang_skripsi'])
            ->where('status', 'disetujui')
            ->whereNull('tanggal_jadwal')
            ->with(['mahasiswa.user', 'dosenPenguji', 'dosenPenguji2'])
            ->orderBy('updated_at')
            ->paginate($perPage, ['*'], 'menunggu')
            ->withQueryString();

        // Sidang baru diajukan — perlu verifikasi berkas Admin
        $sidangPerluVerifikasi = PengajuanSurat::where('jenis_surat', 'sidang_skripsi')
            ->where('status', 'diajukan')
            ->with(['mahasiswa.user', 'pengajuanJudul', 'berkas'])
            ->orderBy('created_at')
            ->paginate($perPage, ['*'], 'verifikasi')
            ->withQueryString();

        // Seminar baru diajukan — perlu verifikasi berkas Admin sebelum ke Kaprodi
        $seminarPerluVerifikasi = PengajuanSurat::where('jenis_surat', 'seminar_proposal')
            ->where('status', 'diajukan')
            ->with(['mahasiswa.user', 'pengajuanJudul', 'berkas'])
            ->orderBy('created_at')
            ->paginate($perPage, ['*'], 'seminar_verif')
            ->withQueryString();

        return view('admin.jadwal.index', compact('jadwal', 'menungguJadwal', 'sidangPerluVerifikasi', 'seminarPerluVerifikasi', 'perPage'));
    }

    /** Detail satu jadwal */
    public function show(PengajuanSurat $pengajuan): View
    {
        $pengajuan->load([
            'mahasiswa.user',
            'pengajuanJudul.dosenPembimbing',
            'pengajuanJudul.dosenPembimbing2',
            'dosenPenguji',
            'dosenPenguji2',
            'berkas',
            'statusHistories.changedBy',
        ]);

        return view('admin.jadwal.show', [
            'pengajuan' => $pengajuan,
            'nomorSuffix' => $this->nomorService->getSuffix(),
        ]);
    }

    /**
     * Admin verifikasi berkas seminar proposal — diteruskan ke Kaprodi.
     * Transisi: diajukan → diverifikasi_admin
     */
    public function verifikasiSeminar(Request $request, PengajuanSurat $pengajuan): RedirectResponse
    {
        abort_unless($pengajuan->jenis_surat === 'seminar_proposal', 404);
        abort_unless($pengajuan->status === 'diajukan', 403, 'Hanya bisa verifikasi seminar berstatus diajukan.');

        try {
            $this->stateService->verifikasiSeminar($pengajuan, auth()->user());
        } catch (InvalidStateTransitionException $e) {
            return back()->with('error', 'Gagal verifikasi: '.$e->getMessage());
        }

        return back()->with('success', 'Berkas seminar dinyatakan lengkap. Diteruskan ke Kaprodi untuk penentuan penguji.');
    }

    /**
     * Admin verifikasi berkas sidang skripsi.
     * Jika berkas kurang → kembalikan dengan catatan ke mahasiswa.
     * Jika berkas OK → tandai terverifikasi, Kaprodi bisa ACC.
     */
    public function verifikasiBerkas(Request $request, PengajuanSurat $pengajuan): RedirectResponse
    {
        abort_unless($pengajuan->jenis_surat === 'sidang_skripsi', 404);
        abort_unless($pengajuan->status === 'diajukan', 403, 'Hanya bisa verifikasi pengajuan berstatus diajukan.');

        $request->validate([
            'keputusan' => ['required', 'in:lulus,kembalikan'],
            'catatan' => ['required_if:keputusan,kembalikan', 'nullable', 'string', 'max:1000'],
        ], [
            'keputusan.required' => 'Pilih keputusan verifikasi.',
            'catatan.required_if' => 'Catatan wajib diisi jika berkas dikembalikan.',
        ]);

        $lulus = $request->keputusan === 'lulus';
        $catatan = $request->catatan ?? '';

        try {
            $this->stateService->verifikasiBerkas($pengajuan, auth()->user(), $catatan, $lulus);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($lulus) {
            return back()->with('success', 'Berkas dinyatakan lengkap. Pengajuan sudah bisa di-ACC oleh Kaprodi.');
        }

        return back()->with('warning', 'Berkas dikembalikan ke mahasiswa dengan catatan: '.$catatan);
    }

    /**
     * Admin tetapkan jadwal (tanggal/waktu/tempat) untuk seminar atau sidang
     * yang sudah disetujui Kaprodi (penguji sudah ditetapkan, jadwal belum).
     */
    public function tetapkanJadwal(Request $request, PengajuanSurat $pengajuan): RedirectResponse
    {
        abort_unless(
            in_array($pengajuan->jenis_surat, ['seminar_proposal', 'sidang_skripsi']),
            404
        );
        abort_unless($pengajuan->status === 'disetujui', 403, 'Jadwal hanya bisa ditetapkan pada pengajuan berstatus disetujui.');

        $jenisLabel = $pengajuan->jenis_surat === 'seminar_proposal' ? 'Seminar Proposal' : 'Sidang Skripsi';

        $request->validate([
            'tanggal_jadwal' => ['required', 'date'],
            'waktu_jadwal' => ['required', 'string', 'max:50'],
            'tempat_jadwal' => ['required', 'string', 'max:255'],
        ], [
            'tanggal_jadwal.required' => 'Tanggal jadwal wajib diisi.',
            'waktu_jadwal.required' => 'Waktu jadwal wajib diisi.',
            'tempat_jadwal.required' => 'Tempat / ruangan wajib diisi.',
        ]);

        $pengajuan->update([
            'tanggal_jadwal' => $request->tanggal_jadwal,
            'waktu_jadwal' => $request->waktu_jadwal,
            'tempat_jadwal' => $request->tempat_jadwal,
        ]);

        StatusHistory::create([
            'model_type' => PengajuanSurat::class,
            'model_id' => $pengajuan->id,
            'status_lama' => 'disetujui',
            'status_baru' => 'disetujui',
            'catatan' => "Jadwal {$jenisLabel} ditetapkan oleh admin: "
                ."{$request->tanggal_jadwal}, {$request->waktu_jadwal}, {$request->tempat_jadwal}.",
            'changed_by' => auth()->id(),
            'created_at' => now(),
        ]);

        return back()->with('success', "Jadwal {$jenisLabel} berhasil ditetapkan. Silakan generate surat undangan.");
    }

    /**
     * Generate DOCX surat undangan seminar/sidang.
     * Admin input angka urutan, suffix otomatis dari Pengaturan.
     */
    public function generateUndangan(Request $request, PengajuanSurat $pengajuan): RedirectResponse
    {
        $request->validate([
            'nomor_urutan' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-\/\.]+$/'],
        ], [
            'nomor_urutan.required' => 'Nomor urutan surat wajib diisi sebelum generate.',
            'nomor_urutan.regex' => 'Nomor urutan hanya boleh huruf, angka, strip, titik, dan garis miring.',
        ]);

        // Simpan nomor_urut saja ke database
        $nomorSurat = trim($request->nomor_urutan);
        $pengajuan->update(['nomor_surat' => $nomorSurat]);
        $pengajuan->refresh();

        try {
            $this->generator->generate($pengajuan);

            // Ubah status disetujui → menunggu_ttd
            if ($pengajuan->status === 'disetujui') {
                $pengajuan->update(['status' => 'menunggu_ttd']);

                StatusHistory::create([
                    'model_type' => PengajuanSurat::class,
                    'model_id' => $pengajuan->id,
                    'status_lama' => 'disetujui',
                    'status_baru' => 'menunggu_ttd',
                    'catatan' => 'Surat undangan digenerate oleh admin, menunggu tanda tangan Kaprodi.',
                    'changed_by' => auth()->id(),
                    'created_at' => now(),
                ]);
            }

            return back()->with('success', 'Surat undangan berhasil dibuat (DOCX). Unduh, cetak, dan minta tanda tangan Kaprodi, kemudian upload scan.');
        } catch (SuratGenerationException $e) {
            Log::error('Generate undangan gagal', [
                'pengajuan_id' => $pengajuan->id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Download DOCX surat undangan untuk dicetak.
     */
    public function downloadUndangan(PengajuanSurat $pengajuan): mixed
    {
        // Defense-in-depth: validasi prodi_id eksplisit
        abort_unless($pengajuan->prodi_id === auth()->user()->prodi_id, 403, 'Akses ditolak.');

        // Route ini hanya untuk admin — diproteksi via middleware
        // Prioritas: scan (sudah TTD) → docx (belum TTD)
        $path = $pengajuan->file_scan ?? $pengajuan->file_docx;
        abort_if(! $path, 404, 'Surat undangan belum tersedia.');
        abort_unless(Storage::disk('private')->exists($path), 404, 'File tidak ditemukan.');
        $this->validateStoragePath($path);

        $ext = $pengajuan->file_scan ? 'pdf' : 'docx';
        $nama = PengajuanSurat::namaFileDownload($pengajuan, $ext);

        return Storage::disk('private')->download($path, $nama);
    }

    /**
     * Upload surat undangan (hasil scan TTD kaprodi) ke pengajuan mahasiswa.
     * File ini akan bisa didownload mahasiswa dari dashboard.
     */
    public function uploadUndangan(Request $request, PengajuanSurat $pengajuan): RedirectResponse
    {
        $request->validate([
            'file_undangan' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:10240'],
        ], [
            'file_undangan.required' => 'File undangan wajib diupload.',
            'file_undangan.mimes' => 'File harus berformat PDF.',
            'file_undangan.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $pengajuan->loadMissing('mahasiswa');
        $nim = $pengajuan->mahasiswa?->nim ?? 'unknown';

        // Hapus file undangan lama jika ada
        if ($pengajuan->file_scan) {
            Storage::disk('private')->delete($pengajuan->file_scan);
        }

        $path = $request->file('file_undangan')->storeAs(
            "undangan/{$nim}/{$pengajuan->jenis_surat}",
            'undangan_'.now()->format('Ymd_His').'.pdf',
            'private'
        );

        // Simpan status lama SEBELUM update agar StatusHistory akurat
        $statusLama = $pengajuan->status;

        $pengajuan->update([
            'file_scan' => $path,
            'status' => 'sudah_ditandatangani',
        ]);

        StatusHistory::create([
            'model_type' => PengajuanSurat::class,
            'model_id' => $pengajuan->id,
            'status_lama' => $statusLama,
            'status_baru' => 'sudah_ditandatangani',
            'catatan' => 'Surat undangan diupload oleh admin. Mahasiswa dapat mengunduh.',
            'changed_by' => auth()->id(),
            'created_at' => now(),
        ]);

        return back()->with('success', 'Surat undangan berhasil diupload. Mahasiswa kini dapat mengunduhnya.');
    }

    /** Download berkas syarat mahasiswa (untuk admin) */
    public function downloadBerkas(BerkasPengajuan $berkas): StreamedResponse
    {
        // Defense-in-depth: validasi prodi_id eksplisit melalui relasi pengajuan
        // Treat a missing/null relation as a denial — orphaned rows must not bypass the check.
        $berkas->load('pengajuan');
        abort_unless(
            $berkas->pengajuan && $berkas->pengajuan->prodi_id === auth()->user()->prodi_id,
            403,
            'Akses ditolak.'
        );

        // Route ini hanya untuk admin/kaprodi — diproteksi via middleware
        abort_unless(Storage::disk('private')->exists($berkas->path_file), 404, 'File tidak ditemukan.');
        $this->validateStoragePath($berkas->path_file);

        return Storage::disk('private')->download($berkas->path_file, $berkas->nama_asli);
    }

    /**
     * Upload absensi seminar proposal (oleh admin setelah seminar selesai).
     * File ini menjadi syarat mahasiswa untuk mengajukan izin penelitian.
     * Hanya berlaku untuk jenis_surat = seminar_proposal.
     */
    public function uploadAbsensi(Request $request, PengajuanSurat $pengajuan): RedirectResponse
    {
        abort_unless($pengajuan->jenis_surat === 'seminar_proposal', 404, 'Hanya untuk seminar proposal.');

        $request->validate([
            'file_absensi' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ], [
            'file_absensi.required' => 'File absensi wajib diupload.',
            'file_absensi.mimes' => 'File harus berformat PDF, JPG, atau PNG.',
            'file_absensi.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        // Hapus file absensi lama jika ada
        if ($pengajuan->file_absensi_seminar) {
            Storage::disk('private')->delete($pengajuan->file_absensi_seminar);
        }

        $pengajuan->loadMissing('mahasiswa');
        $nim = $pengajuan->mahasiswa?->nim ?? 'unknown';
        $ext = $request->file('file_absensi')->getClientOriginalExtension();
        $path = $request->file('file_absensi')->storeAs(
            "absensi/{$nim}",
            'absensi_'.now()->format('Ymd_His').'.'.$ext,
            'private'
        );

        $pengajuan->update(['file_absensi_seminar' => $path]);

        return back()->with('success', 'Absensi seminar berhasil diupload. Mahasiswa kini dapat melihatnya.');
    }

    /**
     * Upload berkas post-sidang (absensi sidang, lembar penilaian, berita acara).
     * Dilakukan Admin setelah sidang selesai.
     */
    public function uploadPostSidang(Request $request, PengajuanSurat $pengajuan): RedirectResponse
    {
        abort_unless($pengajuan->jenis_surat === 'sidang_skripsi', 404);

        $request->validate([
            'jenis' => ['required', 'in:absensi_sidang,lembar_penilaian,berita_acara'],
            'file_berkas' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ], [
            'jenis.required' => 'Jenis berkas wajib dipilih.',
            'file_berkas.required' => 'File wajib diupload.',
            'file_berkas.mimes' => 'File harus berformat PDF, JPG, atau PNG.',
            'file_berkas.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $pengajuan->loadMissing('mahasiswa');
        $nim = $pengajuan->mahasiswa?->nim ?? 'unknown';
        $jenis = $request->jenis;
        $ext = $request->file('file_berkas')->getClientOriginalExtension();

        $kolom = match ($jenis) {
            'absensi_sidang' => 'file_absensi_sidang',
            'lembar_penilaian' => 'file_lembar_penilaian',
            'berita_acara' => 'file_berita_acara',
        };

        // Hapus file lama jika ada
        if ($pengajuan->$kolom) {
            Storage::disk('private')->delete($pengajuan->$kolom);
        }

        $path = $request->file('file_berkas')->storeAs(
            "post_sidang/{$nim}",
            "{$jenis}_".now()->format('Ymd_His').'.'.$ext,
            'private'
        );

        $pengajuan->update([$kolom => $path]);

        $labelMap = [
            'absensi_sidang' => 'Absensi Sidang',
            'lembar_penilaian' => 'Lembar Penilaian',
            'berita_acara' => 'Berita Acara Sidang',
        ];

        StatusHistory::create([
            'model_type' => PengajuanSurat::class,
            'model_id' => $pengajuan->id,
            'status_lama' => $pengajuan->status,
            'status_baru' => $pengajuan->status,
            'catatan' => "{$labelMap[$jenis]} diupload oleh admin.",
            'changed_by' => auth()->id(),
            'created_at' => now(),
        ]);

        return back()->with('success', "{$labelMap[$jenis]} berhasil diupload.");
    }

    /**
     * Download berkas post-sidang.
     */
    public function downloadPostSidang(PengajuanSurat $pengajuan, string $jenis): StreamedResponse
    {
        // Defense-in-depth: validasi prodi_id eksplisit
        abort_unless($pengajuan->prodi_id === auth()->user()->prodi_id, 403, 'Akses ditolak.');

        abort_unless($pengajuan->jenis_surat === 'sidang_skripsi', 404);

        $kolom = match ($jenis) {
            'absensi_sidang' => 'file_absensi_sidang',
            'lembar_penilaian' => 'file_lembar_penilaian',
            'berita_acara' => 'file_berita_acara',
            default => null,
        };

        abort_if(! $kolom || ! $pengajuan->$kolom, 404, 'File tidak tersedia.');
        abort_unless(Storage::disk('private')->exists($pengajuan->$kolom), 404, 'File tidak ditemukan.');
        $this->validateStoragePath($pengajuan->$kolom);

        $pengajuan->loadMissing('mahasiswa');
        $nim = $pengajuan->mahasiswa?->nim ?? 'unknown';
        $ext = pathinfo($pengajuan->$kolom, PATHINFO_EXTENSION);
        $namaFile = "{$jenis}_{$nim}.{$ext}";

        return Storage::disk('private')->download($pengajuan->$kolom, $namaFile);
    }

    public function downloadAbsensi(PengajuanSurat $pengajuan): StreamedResponse
    {
        // Defense-in-depth: validasi prodi_id eksplisit
        abort_unless($pengajuan->prodi_id === auth()->user()->prodi_id, 403, 'Akses ditolak.');

        abort_unless($pengajuan->file_absensi_seminar, 404, 'Absensi belum tersedia.');
        abort_unless(Storage::disk('private')->exists($pengajuan->file_absensi_seminar), 404, 'File tidak ditemukan.');
        $this->validateStoragePath($pengajuan->file_absensi_seminar);

        $pengajuan->loadMissing('mahasiswa');
        $nama = 'absensi_seminar_'.$pengajuan->mahasiswa->nim.'.'.pathinfo($pengajuan->file_absensi_seminar, PATHINFO_EXTENSION);

        return Storage::disk('private')->download($pengajuan->file_absensi_seminar, $nama);
    }

    /**
     * Validasi path file dari DB tidak mengandung path traversal sequences.
     */
    private function validateStoragePath(string $path): void
    {
        abort_if(
            str_contains($path, '..') || str_contains($path, '//'),
            403,
            'Invalid file path'
        );
    }
}

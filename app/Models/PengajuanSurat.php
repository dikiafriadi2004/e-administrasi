<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class PengajuanSurat extends Model
{
    use HasFactory;

    protected $table = 'pengajuan_surat';

    protected $fillable = [
        'prodi_id',
        'mahasiswa_id',
        'jenis_surat',
        'pengajuan_judul_id',
        'data_form',
        'nomor_surat',
        'dosen_penguji_id',
        'dosen_penguji_2_id',
        'tanggal_jadwal',
        'waktu_jadwal',
        'tempat_jadwal',
        'catatan_kaprodi',
        'catatan_admin',
        'berkas_diverifikasi',
        'status',
        'catatan_penolakan',
        'file_docx',
        'file_pdf',
        'file_scan',
        'file_absensi_seminar',
        'file_absensi_sidang',
        'file_lembar_penilaian',
        'file_berita_acara',
        'file_pendukung',
        'nama_file_pendukung',
        'generated_at',
    ];

    protected function casts(): array
    {
        return [
            'data_form' => 'array',
            'generated_at' => 'datetime',
            'tanggal_jadwal' => 'date',
            'berkas_diverifikasi' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('prodi', function (Builder $query) {
            if (auth()->check() && auth()->user()->role !== 'superadmin' && auth()->user()->prodi_id) {
                $query->where(static::getModel()->getTable().'.prodi_id', auth()->user()->prodi_id);
            }
        });

        static::creating(function ($model) {
            if (auth()->check() && auth()->user()->role !== 'superadmin' && empty($model->prodi_id)) {
                $model->prodi_id = auth()->user()->prodi_id;
            }
        });
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function pengajuanJudul(): BelongsTo
    {
        return $this->belongsTo(PengajuanJudul::class);
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }
    public function dosenPenguji(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_penguji_id');
    }

    public function dosenPenguji2(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_penguji_2_id');
    }

    public function statusHistories(): MorphMany
    {
        return $this->morphMany(StatusHistory::class, 'model')
            ->orderBy('created_at');
    }

    public function berkas(): MorphMany
    {
        return $this->morphMany(BerkasPengajuan::class, 'pengajuan');
    }

    /** Apakah jadwal sudah ditetapkan kaprodi */
    public function sudahDijadwalkan(): bool
    {
        return $this->tanggal_jadwal !== null;
    }

    public function sudahAdaScan(): bool
    {
        return $this->file_scan !== null;
    }

    /**
     * Buat nama file download yang konsisten.
     * Format: {nim}_{nama_depan}_{jenis_surat}.{ext}
     * Contoh: 1215_Herman_seminar_proposal.docx
     */
    public static function namaFileDownload(PengajuanSurat $surat, string $tipe): string
    {
        $nim = $surat->mahasiswa?->nim ?? 'mahasiswa';
        $nama = $surat->mahasiswa?->user?->name ?? '';
        $namaDepan = explode(' ', trim($nama))[0];
        $jenis = $surat->jenis_surat;

        $bagian = array_filter([$nim, $namaDepan, $jenis], fn ($v) => $v !== '');
        $slug = preg_replace('/[^A-Za-z0-9\-_]/', '_', implode('_', $bagian));

        // Mapping tipe ke ekstensi file yang benar
        $ext = match ($tipe) {
            'docx' => 'docx',
            'scan' => 'pdf',  // scan TTD selalu PDF
            default => $tipe,
        };

        return $slug.'.'.$ext;
    }

    public function sudahDigenerate(): bool
    {
        // file_pdf tidak digenerate (admin cetak dari Word), cukup cek file_docx
        return $this->file_docx !== null;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class PengajuanJudul extends Model
{
    use HasFactory;

    protected $table = 'pengajuan_judul';

    protected $fillable = [
        'prodi_id',
        'mahasiswa_id',
        'judul',
        'bidang_kajian',
        'ringkasan',
        'pendekatan_penelitian',
        'nama_dosen_wali',
        'nama_dosen_spup',
        'dosen_pembimbing_id',
        'dosen_pembimbing_2_id',
        'status',
        'catatan_penolakan',
        'catatan_kaprodi',
        'file_pendukung',
        'nama_file_pendukung',
    ];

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

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public function dosenPembimbing(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_pembimbing_id');
    }

    public function dosenPembimbing2(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_pembimbing_2_id');
    }

    public function pengajuanSurat(): HasMany
    {
        return $this->hasMany(PengajuanSurat::class);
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

    public function isAktif(): bool
    {
        return ! in_array($this->status, ['ditolak']);
    }
}

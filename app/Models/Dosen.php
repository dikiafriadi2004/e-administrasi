<?php

namespace App\Models;

use Database\Factories\DosenFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dosen extends Model
{
    /** @use HasFactory<DosenFactory> */
    use HasFactory;

    protected $fillable = [
        'prodi_id',
        'nama',
        'nip',
        'kapasitas_maksimal',
        'bidang_kajian',
        'mata_kuliah',
    ];

    protected function casts(): array
    {
        return [
            'kapasitas_maksimal' => 'integer',
            'bidang_kajian' => 'array',
            'mata_kuliah' => 'array',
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

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    /**
     * Apakah dosen sudah mencapai kapasitas maksimal bimbingan.
     * Membutuhkan withCount('pengajuanJudul') agar jumlah_bimbingan tersedia.
     */
    public function isKapasitasPenuh(): bool
    {
        if ($this->kapasitas_maksimal === null) {
            return false;
        }

        $jumlahBimbingan = $this->jumlah_bimbingan ?? 0;

        return $jumlahBimbingan >= $this->kapasitas_maksimal;
    }

    public function pengajuanJudul(): HasMany
    {
        return $this->hasMany(PengajuanJudul::class, 'dosen_pembimbing_id');
    }

    public function pengajuanJudul2(): HasMany
    {
        return $this->hasMany(PengajuanJudul::class, 'dosen_pembimbing_2_id');
    }

    public function pengajuanSuratPenguji(): HasMany
    {
        return $this->hasMany(PengajuanSurat::class, 'dosen_penguji_id');
    }

    public function pengajuanSuratPenguji2(): HasMany
    {
        return $this->hasMany(PengajuanSurat::class, 'dosen_penguji_2_id');
    }
}

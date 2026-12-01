<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Prodi extends Model
{
    protected $fillable = [
        'nama_prodi',
        'kode_prodi',
        'nama_fakultas',
        'nama_universitas',
        'alamat_prodi',
        'kota_prodi',
        'kode_institusi',
        'logo',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'is_aktif' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function mahasiswas(): HasMany
    {
        return $this->hasMany(Mahasiswa::class);
    }

    public function dosens(): HasMany
    {
        return $this->hasMany(Dosen::class);
    }

    public function pengajuanSurat(): HasMany
    {
        return $this->hasMany(PengajuanSurat::class);
    }

    public function pengajuanJudul(): HasMany
    {
        return $this->hasMany(PengajuanJudul::class);
    }

    public function pengaturan(): HasMany
    {
        return $this->hasMany(Pengaturan::class);
    }

    public function templatesSurat(): HasMany
    {
        return $this->hasMany(TemplateSurat::class);
    }
}

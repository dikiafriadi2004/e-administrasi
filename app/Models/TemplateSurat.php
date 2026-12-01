<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TemplateSurat extends Model
{
    protected $table = 'templates_surat';

    protected $fillable = [
        'prodi_id',
        'jenis_surat',
        'path_file',
        'versi',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'is_aktif' => 'boolean',
            'versi' => 'integer',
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

    /** Scope: hanya template yang aktif. */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_aktif', true);
    }

    /** Scope: filter per jenis surat. */
    public function scopeJenis(Builder $query, string $jenis): Builder
    {
        return $query->where('jenis_surat', $jenis);
    }
}

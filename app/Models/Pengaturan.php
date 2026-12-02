<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value', 'label', 'grup', 'prodi_id'];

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
     * Ambil nilai pengaturan. Return $default jika key tidak ada.
     */
    public static function nilai(string $key, mixed $default = null): mixed
    {
        $prodiId  = auth()->check() ? auth()->user()->prodi_id : null;
        $cacheKey = "pengaturan.{$key}" . ($prodiId ? ".{$prodiId}" : '');

        return Cache::remember($cacheKey, 3600, function () use ($key, $default, $prodiId) {
            $record = static::withoutGlobalScopes()
                ->where('key', $key)
                ->where('prodi_id', $prodiId ?? 1)
                ->first();

            return $record?->value ?? $default;
        });
    }

    /**
     * Simpan atau update nilai pengaturan, lalu hapus cache-nya.
     */
    public static function set(string $key, ?string $value): void
    {
        $prodiId = auth()->check() ? auth()->user()->prodi_id : 1;

        static::withoutGlobalScopes()->updateOrCreate(
            ['key' => $key, 'prodi_id' => $prodiId],
            ['value' => $value]
        );

        Cache::forget("pengaturan.{$key}.{$prodiId}");
    }

    /**
     * Hapus cache semua pengaturan (gunakan setelah bulk update).
     */
    public static function flushCache(): void
    {
        $keys = static::pluck('key');
        $prodiId = auth()->check() ? auth()->user()->prodi_id : null;

        foreach ($keys as $key) {
            Cache::forget("pengaturan.{$key}" . ($prodiId ? ".{$prodiId}" : ''));
        }
    }
}

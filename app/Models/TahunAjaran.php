<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TahunAjaran extends Model
{
    protected $table = 'tahun_ajaran';

    // Tambahkan kolom lain milik tabel tahun_ajaran Anda jika ada
    protected $fillable = [
        'nama_tahun',
        'semester',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected static ?self $cachedAktif = null;
    protected static bool $cacheResolved = false;

    protected static function booted(): void
    {
        static::saved(fn () => static::clearCache());
        static::deleted(fn () => static::clearCache());
    }

    public static function aktif(): ?self
    {
        if (! static::$cacheResolved) {
            static::$cachedAktif = static::where('is_active', true)->first();
            static::$cacheResolved = true;
        }

        return static::$cachedAktif;
    }

    public static function idAktif(): ?int
    {
        return static::aktif()?->id;
    }

    // Selalu mengikuti periode aktif dari menu Tahun Akademik
    public static function terpilih(): ?self
    {
        return static::aktif();
    }

    public static function idTerpilih(): ?int
    {
        return static::idAktif();
    }

    public static function isArsip(?int $id = null): bool
    {
        if ($id === null) {
            return false;
        }

        $aktifId = static::idAktif();

        return $aktifId !== null && (int) $id !== (int) $aktifId;
    }

    public static function clearCache(): void
    {
        static::$cachedAktif = null;
        static::$cacheResolved = false;
    }
}
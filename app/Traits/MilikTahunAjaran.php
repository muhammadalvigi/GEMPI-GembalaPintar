<?php

namespace App\Traits;

use App\Models\TahunAjaran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

trait MilikTahunAjaran
{
    /**
     * Daftarkan Global Scope dan event creating otomatis saat model di-boot.
     */
    public static function bootMilikTahunAjaran(): void
    {
        // 1. Filter otomatis seluruh query berdasarkan Tahun Ajaran aktif
        static::addGlobalScope('tahun_ajaran_aktif', function (Builder $builder) {
            $model = $builder->getModel();
            $namaTabel = $model->getTable();

            if (!Schema::hasColumn($namaTabel, 'tahun_ajaran_id')) {
                return;
            }

            $tahunAktifId = TahunAjaran::idAktif();
            if ($tahunAktifId !== null) {
                $builder->where($builder->qualifyColumn('tahun_ajaran_id'), $tahunAktifId);
            }
        });

        // 2. Isi otomatis tahun_ajaran_id saat membuat record baru
        static::creating(function (Model $model) {
            $namaTabel = $model->getTable();

            if (!Schema::hasColumn($namaTabel, 'tahun_ajaran_id')) {
                return;
            }

            if (empty($model->tahun_ajaran_id)) {
                $tahunAktifId = TahunAjaran::idAktif();
                if ($tahunAktifId !== null) {
                    $model->tahun_ajaran_id = $tahunAktifId;
                }
            }
        });
    }

    /**
     * Relasi ke model TahunAjaran.
     */
    public function tahunAjaran()
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    /**
     * Scope untuk mengambil data dari seluruh Tahun Ajaran (tanpa filter aktif).
     */
    public function scopeSemuaTahunAjaran(Builder $query): Builder
    {
        return $query->withoutGlobalScope('tahun_ajaran_aktif');
    }

    /**
     * Scope untuk memfilter data berdasarkan ID Tahun Ajaran tertentu.
     */
    public function scopeUntukTahunAjaran(Builder $query, int $tahunAjaranId): Builder
    {
        return $query
            ->withoutGlobalScope('tahun_ajaran_aktif')
            ->where($query->qualifyColumn('tahun_ajaran_id'), $tahunAjaranId);
    }
}
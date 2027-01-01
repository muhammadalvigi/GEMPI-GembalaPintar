<?php

namespace App\Models\Concerns;

use App\Models\TahunAjaran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

trait BelongsToTahunAjaran
{
    protected static array $taColumnExistsCache = [];

    public static function bootBelongsToTahunAjaran(): void
    {
        // 1. Otomatis filter semua query berdasarkan Tahun Akademik Aktif
        static::addGlobalScope('tahun_ajaran', function (Builder $builder) {
            $model = $builder->getModel();
            $table = $model->getTable();

            if (!static::tableHasTahunAjaranColumn($table)) {
                return;
            }

            $activeTaId = TahunAjaran::idAktif();
            if ($activeTaId !== null) {
                $builder->where($table . '.tahun_ajaran_id', $activeTaId);
            }
        });

        // 2. Otomatis isi tahun_ajaran_id saat membuat data baru
        static::creating(function (Model $model) {
            $table = $model->getTable();
            if (!static::tableHasTahunAjaranColumn($table)) {
                return;
            }

            if (empty($model->tahun_ajaran_id)) {
                $activeTaId = TahunAjaran::idAktif();
                if ($activeTaId !== null) {
                    $model->tahun_ajaran_id = $activeTaId;
                }
            }
        });
    }

    protected static function tableHasTahunAjaranColumn(string $table): bool
    {
        if (!array_key_exists($table, static::$taColumnExistsCache)) {
            static::$taColumnExistsCache[$table] = Schema::hasTable($table)
                && Schema::hasColumn($table, 'tahun_ajaran_id');
        }

        return static::$taColumnExistsCache[$table];
    }

    public function tahunAjaran()
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }
}
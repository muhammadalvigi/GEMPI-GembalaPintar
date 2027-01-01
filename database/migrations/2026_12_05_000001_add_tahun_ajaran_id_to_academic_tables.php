<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'jadwal',
            'materi',
            'tugas',
            'absensi',
            'absensis',
            'pengumpulan_tugas',
            'penilaian_k13',
            'nilai',
            'nilais',
            'nilai_rapor',
            'status_rapor',
        ];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'tahun_ajaran_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->unsignedBigInteger('tahun_ajaran_id')->nullable()->after('id')->index();
                });
            }
        }

        // Backfill data akademik lama yang belum punya tahun_ajaran_id ke Semester Ganjil pertama
        if (Schema::hasTable('tahun_ajaran')) {
            $firstTaId = DB::table('tahun_ajaran')
                ->orderBy('nama_tahun', 'asc')
                ->orderByRaw("CASE WHEN LOWER(TRIM(semester)) = 'ganjil' THEN 1 ELSE 2 END ASC")
                ->value('id');

            if ($firstTaId) {
                foreach ($tables as $tableName) {
                    if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'tahun_ajaran_id')) {
                        DB::table($tableName)
                            ->whereNull('tahun_ajaran_id')
                            ->update(['tahun_ajaran_id' => $firstTaId]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        $tables = [
            'jadwal',
            'materi',
            'tugas',
            'absensi',
            'absensis',
            'pengumpulan_tugas',
            'penilaian_k13',
            'nilai',
            'nilais',
            'nilai_rapor',
            'status_rapor',
        ];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'tahun_ajaran_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('tahun_ajaran_id');
                });
            }
        }
    }
};
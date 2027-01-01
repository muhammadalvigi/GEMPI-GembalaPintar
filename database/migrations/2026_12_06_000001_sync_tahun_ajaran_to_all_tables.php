<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'jadwal',
            'jadwals',
            'absensi',
            'absensis',
            'materi',
            'materis',
            'tugas',
            'pengumpulan_tugas',
            'penilaian_k13',
            'nilai_rapor',
            'status_rapor',
            'nilai',
            'nilais',
        ];

        $activeTaId = null;
        if (Schema::hasTable('tahun_ajaran')) {
            $activeTaId = DB::table('tahun_ajaran')
                ->where('is_active', true)
                ->orderByDesc('id')
                ->value('id')
                ?? DB::table('tahun_ajaran')->orderByDesc('id')->value('id');
        }

        foreach ($tables as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            if (!Schema::hasColumn($tableName, 'tahun_ajaran_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->unsignedBigInteger('tahun_ajaran_id')->nullable()->after('id')->index();
                });
            }

            if ($activeTaId !== null) {
                DB::table($tableName)
                    ->whereNull('tahun_ajaran_id')
                    ->update(['tahun_ajaran_id' => $activeTaId]);
            }
        }
    }

    public function down(): void
    {
        // Biarkan kolom tetap aman saat rollback
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Melengkapi skema yang selama ini hanya dibuat saat runtime
 * (di dalam route/controller) atau belum ada migration-nya sama sekali.
 *
 * Migration ini idempoten: aman dijalankan pada database SQLite lama
 * yang tabel/kolomnya sudah terlanjur dibuat oleh kode runtime,
 * maupun pada instalasi baru hasil `php artisan migrate`.
 */
return new class extends Migration
{
    public function up(): void
    {
        // -----------------------------------------------------------------
        // Tabel pengumpulan tugas siswa (sebelumnya dibuat di routes/web.php)
        // -----------------------------------------------------------------
        if (! Schema::hasTable('pengumpulan_tugas')) {
            Schema::create('pengumpulan_tugas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tahun_ajaran_id')->nullable()->index();
                $table->unsignedBigInteger('tugas_id')->nullable()->index();
                $table->unsignedBigInteger('jadwal_id')->nullable()->index();
                $table->unsignedBigInteger('siswa_id')->nullable()->index();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('nama_siswa')->nullable();
                $table->string('kelas_siswa')->nullable();
                $table->string('judul_tugas')->nullable();
                $table->string('file_path');
                $table->string('nama_file_asli')->nullable();
                $table->text('catatan_siswa')->nullable();
                $table->decimal('nilai', 5, 2)->nullable();
                $table->decimal('nilai_pengetahuan', 5, 2)->nullable();
                $table->decimal('nilai_keterampilan', 5, 2)->nullable();
                $table->text('catatan_guru')->nullable();
                $table->text('catatan_pengetahuan')->nullable();
                $table->text('catatan_keterampilan')->nullable();
                $table->string('kd_pengetahuan', 10)->nullable();
                $table->string('slot_pengetahuan', 10)->nullable();
                $table->string('kd_keterampilan', 10)->nullable();
                $table->string('aspek_keterampilan', 20)->nullable();
                $table->string('slot_keterampilan', 10)->nullable();
                $table->string('status')->default('dikumpulkan');
                $table->timestamp('dinilai_at')->nullable();
                $table->timestamps();
            });
        } else {
            $this->tambahKolom('pengumpulan_tugas', [
                'tahun_ajaran_id' => fn (Blueprint $t) => $t->unsignedBigInteger('tahun_ajaran_id')->nullable()->index(),
                'nilai_pengetahuan' => fn (Blueprint $t) => $t->decimal('nilai_pengetahuan', 5, 2)->nullable(),
                'nilai_keterampilan' => fn (Blueprint $t) => $t->decimal('nilai_keterampilan', 5, 2)->nullable(),
                'catatan_pengetahuan' => fn (Blueprint $t) => $t->text('catatan_pengetahuan')->nullable(),
                'catatan_keterampilan' => fn (Blueprint $t) => $t->text('catatan_keterampilan')->nullable(),
                'kd_pengetahuan' => fn (Blueprint $t) => $t->string('kd_pengetahuan', 10)->nullable(),
                'slot_pengetahuan' => fn (Blueprint $t) => $t->string('slot_pengetahuan', 10)->nullable(),
                'kd_keterampilan' => fn (Blueprint $t) => $t->string('kd_keterampilan', 10)->nullable(),
                'aspek_keterampilan' => fn (Blueprint $t) => $t->string('aspek_keterampilan', 20)->nullable(),
                'slot_keterampilan' => fn (Blueprint $t) => $t->string('slot_keterampilan', 10)->nullable(),
            ]);
        }

        // -----------------------------------------------------------------
        // Tabel riwayat kelas siswa per tahun ajaran
        // (sebelumnya dibuat di AdminController/TahunAjaranController)
        // -----------------------------------------------------------------
        if (! Schema::hasTable('riwayat_kelas')) {
            Schema::create('riwayat_kelas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('tahun_ajaran_id')->index();
                $table->unsignedBigInteger('kelas_id')->nullable()->index();
                $table->string('nama_kelas', 50);
                $table->enum('status', ['aktif', 'naik_kelas', 'tinggal_kelas', 'lulus'])->default('aktif');
                $table->text('catatan')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'tahun_ajaran_id'], 'unik_siswa_per_tahun_ajaran');
            });
        }

        // -----------------------------------------------------------------
        // Tabel penilaian K13 (dirujuk di banyak tempat, belum pernah dibuat)
        // -----------------------------------------------------------------
        if (! Schema::hasTable('penilaian_k13')) {
            Schema::create('penilaian_k13', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tahun_ajaran_id')->nullable()->index();
                $table->unsignedBigInteger('jadwal_id')->nullable()->index();
                $table->unsignedBigInteger('mapel_id')->nullable()->index();
                $table->string('mata_pelajaran')->nullable();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->unsignedBigInteger('siswa_id')->nullable()->index();
                $table->string('nama_siswa')->nullable();
                $table->string('jenis', 20)->index(); // pengetahuan | keterampilan
                $table->longText('rincian_kd')->nullable();
                $table->decimal('nilai_akhir', 5, 2)->nullable();
                $table->text('deskripsi')->nullable();
                $table->timestamps();
            });
        } else {
            $this->tambahKolom('penilaian_k13', [
                'tahun_ajaran_id' => fn (Blueprint $t) => $t->unsignedBigInteger('tahun_ajaran_id')->nullable()->index(),
                'mapel_id' => fn (Blueprint $t) => $t->unsignedBigInteger('mapel_id')->nullable()->index(),
                'mata_pelajaran' => fn (Blueprint $t) => $t->string('mata_pelajaran')->nullable(),
                'siswa_id' => fn (Blueprint $t) => $t->unsignedBigInteger('siswa_id')->nullable()->index(),
                'nama_siswa' => fn (Blueprint $t) => $t->string('nama_siswa')->nullable(),
                'deskripsi' => fn (Blueprint $t) => $t->text('deskripsi')->nullable(),
            ]);
        }

        // -----------------------------------------------------------------
        // Kolom tambahan tabel user (sebelumnya ditambah saat runtime)
        // -----------------------------------------------------------------
        if (Schema::hasTable('user')) {
            $this->tambahKolom('user', [
                'jabatan' => fn (Blueprint $t) => $t->string('jabatan', 100)->nullable(),
                'npwp' => fn (Blueprint $t) => $t->string('npwp', 50)->nullable(),
                'ttl' => fn (Blueprint $t) => $t->string('ttl', 120)->nullable(),
                'tmt_kerja' => fn (Blueprint $t) => $t->string('tmt_kerja', 60)->nullable(),
                'masa_kerja' => fn (Blueprint $t) => $t->string('masa_kerja', 30)->nullable(),
                'golongan' => fn (Blueprint $t) => $t->string('golongan', 30)->nullable(),
                'alamat' => fn (Blueprint $t) => $t->text('alamat')->nullable(),
                'status_siswa' => fn (Blueprint $t) => $t->string('status_siswa', 20)->default('aktif'),
                'nama_ortu' => fn (Blueprint $t) => $t->string('nama_ortu')->nullable(),
                'no_hp' => fn (Blueprint $t) => $t->string('no_hp', 30)->nullable(),
                'siswa_id' => fn (Blueprint $t) => $t->unsignedBigInteger('siswa_id')->nullable(),
                'remember_token' => fn (Blueprint $t) => $t->rememberToken()->nullable(),
                'email_verified_at' => fn (Blueprint $t) => $t->timestamp('email_verified_at')->nullable(),
            ]);
        }

        // -----------------------------------------------------------------
        // Kolom relasi pada tabel nilai (dipakai model Nilai & sinkronisasi)
        // -----------------------------------------------------------------
        if (Schema::hasTable('nilai')) {
            $this->tambahKolom('nilai', [
                'siswa_id' => fn (Blueprint $t) => $t->unsignedBigInteger('siswa_id')->nullable()->index(),
                'jadwal_id' => fn (Blueprint $t) => $t->unsignedBigInteger('jadwal_id')->nullable()->index(),
                'mapel_id' => fn (Blueprint $t) => $t->unsignedBigInteger('mapel_id')->nullable()->index(),
                'mata_pelajaran_id' => fn (Blueprint $t) => $t->unsignedBigInteger('mata_pelajaran_id')->nullable()->index(),
                'tahun_ajaran_id' => fn (Blueprint $t) => $t->unsignedBigInteger('tahun_ajaran_id')->nullable()->index(),
            ]);
        }

        // -----------------------------------------------------------------
        // Tabel framework: reset password, session, cache, dan queue
        // (.env.example memakai driver database untuk ketiganya)
        // -----------------------------------------------------------------
        if (! Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        if (! Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }

        if (! Schema::hasTable('cache')) {
            Schema::create('cache', function (Blueprint $table) {
                $table->string('key')->primary();
                $table->mediumText('value');
                $table->integer('expiration');
            });
        }

        if (! Schema::hasTable('cache_locks')) {
            Schema::create('cache_locks', function (Blueprint $table) {
                $table->string('key')->primary();
                $table->string('owner');
                $table->integer('expiration');
            });
        }

        if (! Schema::hasTable('jobs')) {
            Schema::create('jobs', function (Blueprint $table) {
                $table->id();
                $table->string('queue')->index();
                $table->longText('payload');
                $table->unsignedTinyInteger('attempts');
                $table->unsignedInteger('reserved_at')->nullable();
                $table->unsignedInteger('available_at');
                $table->unsignedInteger('created_at');
            });
        }

        if (! Schema::hasTable('job_batches')) {
            Schema::create('job_batches', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->string('name');
                $table->integer('total_jobs');
                $table->integer('pending_jobs');
                $table->integer('failed_jobs');
                $table->longText('failed_job_ids');
                $table->mediumText('options')->nullable();
                $table->integer('cancelled_at')->nullable();
                $table->integer('created_at');
                $table->integer('finished_at')->nullable();
            });
        }

        if (! Schema::hasTable('failed_jobs')) {
            Schema::create('failed_jobs', function (Blueprint $table) {
                $table->id();
                $table->string('uuid')->unique();
                $table->text('connection');
                $table->text('queue');
                $table->longText('payload');
                $table->longText('exception');
                $table->timestamp('failed_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        // Sengaja tidak menghapus tabel/kolom apa pun: sebagian skema ini
        // mungkin sudah ada sebelum migration ini (dibuat saat runtime),
        // dan menghapusnya saat rollback dapat menghilangkan data akademik.
    }

    /**
     * Tambahkan kolom yang belum ada saja (idempoten untuk SQLite lama).
     *
     * @param  array<string, callable(Blueprint): void>  $kolom
     */
    private function tambahKolom(string $tabel, array $kolom): void
    {
        $belumAda = array_filter(
            $kolom,
            fn ($definisi, $nama) => ! Schema::hasColumn($tabel, $nama),
            ARRAY_FILTER_USE_BOTH
        );

        if ($belumAda === []) {
            return;
        }

        Schema::table($tabel, function (Blueprint $table) use ($belumAda) {
            foreach ($belumAda as $definisi) {
                $definisi($table);
            }
        });
    }
};

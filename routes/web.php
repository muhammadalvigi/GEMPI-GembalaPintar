<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\GuruController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\OrtuController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\TahunAjaranController;
use App\Http\Controllers\Admin\AbsensiController;
use App\Http\Controllers\Admin\DataMasterController;
use App\Http\Controllers\MateriTugasController;

// =================================================================
// 1. RUTE BERANDA & DEFAULT LOGIN
// =================================================================
Route::get('/', function () {
    return view('beranda'); 
})->name('home');

Route::get('/login', function () {
    return redirect(route('login.admin', [], false));
})->name('login');


// =================================================================
// 2. RUTE HALAMAN LOGIN
// Pengguna yang sudah masuk diarahkan ke dasbor role-nya. Tanpa ini,
// login yang berhasil tetapi ter-redirect kembali ke halaman login
// tampak seperti gagal berputar tanpa pesan error.
// =================================================================
$loginPage = function (string $view) {
    $user = auth()->user();

    if ($user) {
        $dashboard = match ($user->role) {
            'admin' => 'admin.dasbor',
            'guru' => 'guru.dasbor',
            'ortu' => 'ortu.dasbor',
            default => null,
        };

        if ($dashboard) {
            return redirect(route($dashboard, [], false));
        }
    }

    return view($view);
};

Route::get('/login-guru', fn () => $loginPage('auth.login-guru'))->name('login.guru');
Route::get('/login-ortu', fn () => $loginPage('auth.login-ortu'))->name('login.ortu');
Route::get('/login/admin', fn () => $loginPage('auth.login-admin'))->name('login.admin');


// =================================================================
// 3. RUTE PROSES LOGIN
// =================================================================
Route::post('/login-guru', [AuthController::class, 'loginGuru'])->middleware('throttle:10,1')->name('login.guru.submit');
Route::post('/login-ortu', [AuthController::class, 'loginOrtu'])->middleware('throttle:10,1')->name('login.ortu.submit');
Route::post('/login/admin', [AuthController::class, 'loginAdmin'])->middleware('throttle:10,1')->name('login.admin.submit');


// =================================================================
// 4. RUTE PORTAL ADMIN (DENGAN PROTEKSI AUTHENTICATION)
// =================================================================
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {

    // Pengalih Tampilan Tahun Ajaran Global Admin (Session - Tidak Mengubah TA Aktif Guru/Siswa)
    Route::post('/tahun-ajaran/switch', [TahunAjaranController::class, 'switchView'])->name('ta.switch');
    Route::post('/tahun-ajaran/kembali-aktif', [TahunAjaranController::class, 'resetToAktif'])->name('ta.reset-aktif');

    Route::get('/search', [AdminController::class, 'search'])->name('search');
    Route::get('/rapor', [AdminController::class, 'indexRapor'])->name('rapor.index');
    
    // Tahun Akademik & Semester
    Route::get('/tahun-akademik', [DataMasterController::class, 'indexTahunAkademik'])->name('tahun-akademik');
    Route::post('/tahun-akademik', [DataMasterController::class, 'storeTahunAkademik'])->name('tahun-akademik.store');
    Route::put('/tahun-akademik/{id}', [DataMasterController::class, 'updateTahunAkademik'])->name('tahun-akademik.update');
    Route::match(['put', 'patch'], '/tahun-akademik/{id}/aktifkan', [DataMasterController::class, 'aktifkanTahunAkademik'])->name('tahun-akademik.aktifkan');
    Route::post('/tahun-akademik/copy-ganjil', [DataMasterController::class, 'copyFromGanjil'])->name('tahun-akademik.copy-ganjil');
    Route::delete('/tahun-akademik/{id}', [DataMasterController::class, 'destroyTahunAkademik'])->name('tahun-akademik.destroy');

    // Mata Pelajaran (Terhubung ke AdminController & Sinkron dengan Data Guru)
    Route::get('/mata-pelajaran', [AdminController::class, 'indexMapel'])->name('mapel');
    Route::post('/mata-pelajaran', [AdminController::class, 'storeMapel'])->name('mapel.store');
    Route::put('/mata-pelajaran/{id}', [AdminController::class, 'updateMapel'])->name('mapel.update');
    Route::delete('/mata-pelajaran/{id}', [AdminController::class, 'destroyMapel'])->name('mapel.destroy');
    
    Route::get('/dasbor', [AdminController::class, 'dashboard'])->name('dasbor');
    Route::get('/backup-database', [AdminController::class, 'backupDatabase'])->name('backup');

    Route::get('/pengaturan', [AdminController::class, 'pengaturan'])->name('pengaturan');
    Route::put('/pengaturan', [AdminController::class, 'updatePengaturan'])->name('pengaturan.update');

    Route::get('/data-guru', [AdminController::class, 'indexGuru'])->name('guru');
    Route::post('/data-guru', [AdminController::class, 'storeGuru'])->name('guru.store');
    Route::post('/data-guru/import', [AdminController::class, 'importGuru'])->name('guru.import');
    Route::get('/data-guru/template', [AdminController::class, 'downloadTemplateGuru'])->name('guru.template');
    Route::put('/data-guru/{id}', [AdminController::class, 'updateGuru'])->name('guru.update');
    Route::delete('/data-guru/{id}', [AdminController::class, 'destroyGuru'])->name('guru.destroy'); 
    Route::get('/data-guru/cetak', [AdminController::class, 'cetakGuru'])->name('guru.cetak');

    Route::get('/data-siswa', [AdminController::class, 'indexSiswa'])->name('siswa');
    Route::post('/data-siswa', [AdminController::class, 'storeSiswa'])->name('siswa.store');
    Route::post('/data-siswa/import', [AdminController::class, 'importSiswa'])->name('siswa.import');
    Route::get('/data-siswa/template', [AdminController::class, 'downloadTemplateSiswa'])->name('siswa.template');
    Route::delete('/data-siswa/hapus-semua', [AdminController::class, 'destroyAllSiswa'])->name('siswa.destroy-all');
    Route::put('/data-siswa/{id}', [AdminController::class, 'updateSiswa'])->name('siswa.update');
    Route::delete('/data-siswa/{id}', [AdminController::class, 'destroySiswa'])->name('siswa.destroy');
    Route::get('/data-siswa/cetak', [AdminController::class, 'cetakSiswa'])->name('siswa.cetak');
    Route::post('/data-siswa/kenaikan-kelas', [AdminController::class, 'kenaikanKelas'])->name('siswa.kenaikan-kelas');

    Route::get('/manajemen-kelas', [AdminController::class, 'indexKelas'])->name('kelas');
    Route::post('/manajemen-kelas', [AdminController::class, 'storeKelas'])->name('kelas.store');
    Route::put('/manajemen-kelas/{id}', [AdminController::class, 'updateKelas'])->name('kelas.update');
    Route::delete('/manajemen-kelas/{id}', [AdminController::class, 'destroyKelas'])->name('kelas.destroy');

    Route::get('/jadwal', [AdminController::class, 'indexJadwal'])->name('jadwal');
    Route::post('/jadwal', [AdminController::class, 'storeJadwal'])->name('jadwal.store');
    Route::put('/jadwal/{id}', [AdminController::class, 'updateJadwal'])->name('jadwal.update');
    Route::delete('/jadwal/{id}', [AdminController::class, 'destroyJadwal'])->name('jadwal.destroy');

    Route::get('/jadwal/{jadwal_id}/absensi', [AbsensiController::class, 'index'])->name('jadwal.absensi');
    Route::post('/jadwal/{jadwal_id}/absensi', [AbsensiController::class, 'store'])->name('jadwal.absensi.store');
    Route::get('/jadwal/{jadwal_id}/absensi/cetak', [AbsensiController::class, 'cetak'])->name('jadwal.absensi.cetak');

    Route::get('/jadwal/{jadwal_id}/materi-tugas', [MateriTugasController::class, 'index'])->name('jadwal.materi');
    Route::post('/jadwal/{jadwal_id}/materi', [MateriTugasController::class, 'storeMateri'])->name('jadwal.materi.store');
    Route::put('/materi/{id}', [MateriTugasController::class, 'updateMateri'])->name('jadwal.materi.update');
    Route::delete('/materi/{id}', [MateriTugasController::class, 'destroyMateri'])->name('jadwal.materi.destroy');

    Route::post('/jadwal/{jadwal_id}/tugas', [MateriTugasController::class, 'storeTugas'])->name('jadwal.tugas.store');
    Route::put('/tugas/{id}', [MateriTugasController::class, 'updateTugas'])->name('jadwal.tugas.update');
    Route::delete('/tugas/{id}', [MateriTugasController::class, 'destroyTugas'])->name('jadwal.tugas.destroy');

    Route::get('/pengumuman', [AdminController::class, 'indexPengumuman'])->name('pengumuman');
    Route::post('/pengumuman', [AdminController::class, 'storePengumuman'])->name('pengumuman.store');
    Route::put('/pengumuman/{id}', [AdminController::class, 'updatePengumuman'])->name('pengumuman.update');
    Route::delete('/pengumuman/{id}', [AdminController::class, 'destroyPengumuman'])->name('pengumuman.destroy');

    Route::get('/rapor/input/{siswa_id}', [AdminController::class, 'inputNilai'])->name('rapor.input');
    Route::post('/rapor/simpan/{siswa_id}', [AdminController::class, 'simpanNilai'])->name('rapor.simpan');
    Route::post('/rapor/kunci/{siswa_id}', [AdminController::class, 'kunciNilai'])->name('rapor.kunci');
    Route::post('/rapor/buka-kunci/{siswa_id}', [AdminController::class, 'bukaKunciNilai'])->name('rapor.buka-kunci');
    Route::post('/rapor/kunci-semua', [AdminController::class, 'kunciSemuaNilai'])->name('rapor.kunci-semua');
    Route::post('/rapor/buka-kunci-semua', [AdminController::class, 'bukaKunciSemuaNilai'])->name('rapor.buka-kunci-semua');
    Route::get('/rapor/cetak/{siswa_id}', [AdminController::class, 'cetakRapor'])->name('rapor.cetak');
});


// =================================================================
// 5. RUTE KALENDER AKADEMIK INTERNAL
// =================================================================
Route::get('/kalender-akademik', function () {
    return view('kalender-akademik');
})->middleware(['auth'])->name('kalender.index');


// =================================================================
// 6. RUTE LUPA SANDI (PASSWORD RESET)
// =================================================================
Route::get('/lupa-sandi', [PasswordResetController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('/lupa-sandi', [PasswordResetController::class, 'sendResetLinkEmail'])->name('password.email');
Route::get('/reset-sandi/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-sandi', [PasswordResetController::class, 'reset'])->name('password.update');


// =================================================================
// HELPER TAHUN AJARAN AKTIF, SISWA_ID, MAPEL_ID & RESET NILAI TUGAS
// =================================================================
$getTahunAjaranAktifId = function (): ?int {
    if (class_exists(\App\Models\TahunAjaran::class) && method_exists(\App\Models\TahunAjaran::class, 'idAktif')) {
        return \App\Models\TahunAjaran::idAktif();
    }
    if (\Illuminate\Support\Facades\Schema::hasTable('tahun_ajaran')) {
        $id = \Illuminate\Support\Facades\DB::table('tahun_ajaran')
            ->where('is_active', true)
            ->orderByDesc('id')
            ->value('id')
            ?? \Illuminate\Support\Facades\DB::table('tahun_ajaran')->orderByDesc('id')->value('id');
        return $id !== null ? (int) $id : null;
    }
    return null;
};

$applyTahunAjaranFilter = function ($query, string $table, ?int $taId) {
    if ($taId !== null && \Illuminate\Support\Facades\Schema::hasColumn($table, 'tahun_ajaran_id')) {
        $query->where('tahun_ajaran_id', $taId);
    }
    return $query;
};

$resolveSiswaId = function ($userId, $siswaId, $namaSiswa = null) {
    if (!empty($siswaId)) {
        return (int) $siswaId;
    }
    if (!empty($userId)) {
        $u = \App\Models\User::find($userId);
        if ($u && !empty($u->siswa_id)) {
            return (int) $u->siswa_id;
        }
        if ($u && empty($namaSiswa)) {
            $namaSiswa = $u->name;
        }
    }
    if (class_exists(\App\Models\Siswa::class)) {
        $siswaTable = (new \App\Models\Siswa)->getTable();
        if (\Illuminate\Support\Facades\Schema::hasTable($siswaTable)) {
            $s = \App\Models\Siswa::where(function ($q) use ($userId, $namaSiswa, $siswaTable) {
                if (!empty($userId) && \Illuminate\Support\Facades\Schema::hasColumn($siswaTable, 'user_id')) {
                    $q->orWhere('user_id', $userId);
                }
                if (!empty($namaSiswa)) {
                    if (\Illuminate\Support\Facades\Schema::hasColumn($siswaTable, 'nama')) {
                        $q->orWhereRaw('LOWER(TRIM(nama)) = ?', [strtolower(trim((string) $namaSiswa))]);
                    } elseif (\Illuminate\Support\Facades\Schema::hasColumn($siswaTable, 'name')) {
                        $q->orWhereRaw('LOWER(TRIM(name)) = ?', [strtolower(trim((string) $namaSiswa))]);
                    }
                }
            })->first();
            if ($s) {
                return (int) $s->id;
            }
        }
    }
    return null;
};

$resolveMapelId = function ($jadwalObj) {
    if (!$jadwalObj) {
        return null;
    }
    if (!empty($jadwalObj->mapel_id)) {
        return (int) $jadwalObj->mapel_id;
    }
    if (!empty($jadwalObj->mata_pelajaran) && class_exists(\App\Models\MataPelajaran::class)) {
        $m = \App\Models\MataPelajaran::whereRaw('LOWER(TRIM(nama_mapel)) = ?', [strtolower(trim((string) $jadwalObj->mata_pelajaran))])->first();
        if ($m) {
            return (int) $m->id;
        }
    }
    return null;
};

$resetNilaiKirimanTugas = function ($kiriman) use ($getTahunAjaranAktifId, $applyTahunAjaranFilter) {
    if (!$kiriman || empty($kiriman->jadwal_id)) {
        return;
    }

    $taId = !empty($kiriman->tahun_ajaran_id) ? (int) $kiriman->tahun_ajaran_id : $getTahunAjaranAktifId();
    $tugasKey = (string) $kiriman->id;

    if (\Illuminate\Support\Facades\Schema::hasTable('penilaian_k13')) {
        foreach (['pengetahuan', 'keterampilan'] as $jenis) {
            $qK13 = \Illuminate\Support\Facades\DB::table('penilaian_k13')
                ->where('jadwal_id', $kiriman->jadwal_id)
                ->where('jenis', $jenis)
                ->where(function ($q) use ($kiriman) {
                    if (!empty($kiriman->user_id)) $q->orWhere('user_id', $kiriman->user_id);
                    if (!empty($kiriman->siswa_id)) $q->orWhere('siswa_id', $kiriman->siswa_id);
                    if (!empty($kiriman->nama_siswa)) {
                        $q->orWhereRaw('LOWER(TRIM(nama_siswa)) = ?', [strtolower(trim((string) $kiriman->nama_siswa))]);
                    }
                });
            $rowK13 = $applyTahunAjaranFilter($qK13, 'penilaian_k13', $taId)->first();

            if (!$rowK13) {
                continue;
            }

            $rincian = !empty($rowK13->rincian_kd) ? json_decode($rowK13->rincian_kd, true) : ['kd' => []];
            if (!is_array($rincian)) $rincian = ['kd' => []];
            if (!isset($rincian['kd']) || !is_array($rincian['kd'])) $rincian['kd'] = [];
            if (!isset($rincian['tugas_map']) || !is_array($rincian['tugas_map'])) $rincian['tugas_map'] = [];

            $mapped = $rincian['tugas_map'][$tugasKey] ?? null;
            $changed = false;

            if ($jenis === 'pengetahuan') {
                $hasNilaiP = ($kiriman->nilai_pengetahuan !== null && $kiriman->nilai_pengetahuan !== '')
                    || ($kiriman->nilai !== null && $kiriman->nilai !== '');

                if ($mapped || $hasNilaiP) {
                    $kdTarget   = (string) ($mapped['kd'] ?? ($kiriman->kd_pengetahuan ?: '1'));
                    $slotTarget = (string) ($mapped['slot'] ?? ($kiriman->slot_pengetahuan ?: '1'));

                    if (isset($rincian['kd'][$kdTarget]['pb'][$slotTarget])) {
                        unset($rincian['kd'][$kdTarget]['pb'][$slotTarget]);
                        if (empty($rincian['kd'][$kdTarget]['pb'])) {
                            unset($rincian['kd'][$kdTarget]['pb']);
                        }
                        $changed = true;
                    }

                    if (isset($rincian['tugas_map'][$tugasKey])) {
                        unset($rincian['tugas_map'][$tugasKey]);
                        $changed = true;
                    }

                    if ($changed) {
                        $validPb = array_filter($rincian['kd'][$kdTarget]['pb'] ?? [], fn($v) => $v !== '' && $v !== null && is_numeric($v));
                        $nph = count($validPb) > 0 ? round(array_sum($validPb) / count($validPb)) : null;
                        $rincian['kd'][$kdTarget]['nph'] = $nph ?? '';

                        $komp = array_filter([
                            $nph,
                            $rincian['kd'][$kdTarget]['npts'] ?? null,
                            $rincian['kd'][$kdTarget]['npas'] ?? null,
                        ], fn($v) => $v !== null && $v !== '' && is_numeric($v));

                        $rincian['kd'][$kdTarget]['nilai_kd'] = count($komp) > 0
                            ? round(array_sum($komp) / count($komp))
                            : '';
                    }
                }
            } else {
                $hasNilaiK = ($kiriman->nilai_keterampilan !== null && $kiriman->nilai_keterampilan !== '');

                if ($mapped || $hasNilaiK) {
                    $kdTarget    = (string) ($mapped['kd'] ?? ($kiriman->kd_keterampilan ?: '1'));
                    $aspekTarget = (string) ($mapped['aspek'] ?? ($kiriman->aspek_keterampilan ?: 'produk'));
                    $slotTarget  = (string) ($mapped['slot'] ?? ($kiriman->slot_keterampilan ?: '1'));

                    if (isset($rincian['kd'][$kdTarget][$aspekTarget][$slotTarget])) {
                        unset($rincian['kd'][$kdTarget][$aspekTarget][$slotTarget]);
                        if (empty($rincian['kd'][$kdTarget][$aspekTarget])) {
                            unset($rincian['kd'][$kdTarget][$aspekTarget]);
                        }
                        $changed = true;
                    }

                    if (isset($rincian['tugas_map'][$tugasKey])) {
                        unset($rincian['tugas_map'][$tugasKey]);
                        $changed = true;
                    }

                    if ($changed) {
                        foreach (['produk' => 'opt1', 'praktik' => 'opt2', 'proyek' => 'opt3'] as $aspKey => $optKey) {
                            $validArr = array_filter($rincian['kd'][$kdTarget][$aspKey] ?? [], fn($v) => $v !== '' && $v !== null && is_numeric($v));
                            $rincian['kd'][$kdTarget][$optKey] = count($validArr) > 0 ? max($validArr) : '';
                        }

                        $opts = array_filter([
                            $rincian['kd'][$kdTarget]['opt1'] ?? null,
                            $rincian['kd'][$kdTarget]['opt2'] ?? null,
                            $rincian['kd'][$kdTarget]['opt3'] ?? null,
                        ], fn($v) => $v !== null && $v !== '' && is_numeric($v));

                        $rincian['kd'][$kdTarget]['nilai_kd'] = count($opts) > 0
                            ? round(array_sum($opts) / count($opts))
                            : '';
                    }
                }
            }

            if ($changed) {
                $allKdScores = [];
                foreach ($rincian['kd'] as $kdItem) {
                    if (isset($kdItem['nilai_kd']) && $kdItem['nilai_kd'] !== '' && is_numeric($kdItem['nilai_kd'])) {
                        $allKdScores[] = (float) $kdItem['nilai_kd'];
                    }
                }

                $nilaiAkhirBaru = count($allKdScores) > 0
                    ? round(array_sum($allKdScores) / count($allKdScores))
                    : null;

                $updateK13 = [
                    'rincian_kd'  => json_encode($rincian),
                    'nilai_akhir' => $nilaiAkhirBaru,
                ];
                if (\Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'updated_at')) {
                    $updateK13['updated_at'] = now();
                }

                try {
                    \Illuminate\Support\Facades\DB::table('penilaian_k13')->where('id', $rowK13->id)->update($updateK13);
                } catch (\Throwable $e) {
                    if ($nilaiAkhirBaru === null) {
                        \Illuminate\Support\Facades\DB::table('penilaian_k13')->where('id', $rowK13->id)->delete();
                    }
                }
            }
        }
    }

    $nilaiTable = class_exists(\App\Models\Nilai::class)
        ? (new \App\Models\Nilai)->getTable()
        : (\Illuminate\Support\Facades\Schema::hasTable('nilais') ? 'nilais' : (\Illuminate\Support\Facades\Schema::hasTable('nilai') ? 'nilai' : null));

    if ($nilaiTable && \Illuminate\Support\Facades\Schema::hasTable($nilaiTable)) {
        $jadwal = \App\Models\Jadwal::withoutGlobalScopes()->find($kiriman->jadwal_id);
        $qRataSisa = \Illuminate\Support\Facades\DB::table('pengumpulan_tugas')
            ->where('jadwal_id', $kiriman->jadwal_id)
            ->where('id', '!=', $kiriman->id)
            ->where(function ($q) use ($kiriman) {
                if (!empty($kiriman->siswa_id)) $q->orWhere('siswa_id', $kiriman->siswa_id);
                if (!empty($kiriman->user_id)) $q->orWhere('user_id', $kiriman->user_id);
            })
            ->whereNotNull('nilai');
        $rataSisa = $applyTahunAjaranFilter($qRataSisa, 'pengumpulan_tugas', $taId)->avg('nilai');

        $qExisting = \Illuminate\Support\Facades\DB::table($nilaiTable)
            ->where(function ($q) use ($nilaiTable, $kiriman) {
                if (\Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'siswa_id') && !empty($kiriman->siswa_id)) {
                    $q->where('siswa_id', $kiriman->siswa_id);
                } elseif (\Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'user_id') && !empty($kiriman->user_id)) {
                    $q->where('user_id', $kiriman->user_id);
                }
            })
            ->where(function ($q) use ($nilaiTable, $kiriman, $jadwal) {
                if (\Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'jadwal_id')) {
                    $q->orWhere('jadwal_id', $kiriman->jadwal_id);
                }
                if ($jadwal && $jadwal->mapel_id && \Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'mapel_id')) {
                    $q->orWhere('mapel_id', $jadwal->mapel_id);
                }
            });
        $existing = $applyTahunAjaranFilter($qExisting, $nilaiTable, $taId)->first();

        $colTugas = \Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'nilai_tugas')
            ? 'nilai_tugas'
            : (\Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'tugas') ? 'tugas' : null);

        if ($existing && $colTugas) {
            $updateData = [$colTugas => $rataSisa !== null ? round((float) $rataSisa, 1) : null];
            if (\Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'updated_at')) {
                $updateData['updated_at'] = now();
            }
            \Illuminate\Support\Facades\DB::table($nilaiTable)->where('id', $existing->id)->update($updateData);
        }
    }
};


// =================================================================
// 7. RUTE PORTAL GURU (DENGAN PROTEKSI AUTHENTICATION)
// =================================================================
Route::middleware(['auth', 'role:guru'])->prefix('guru')->name('guru.')->group(function () use ($resetNilaiKirimanTugas, $resolveSiswaId, $resolveMapelId, $getTahunAjaranAktifId, $applyTahunAjaranFilter) {
    
    // Dasbor & Profil
    Route::get('/dasbor', [GuruController::class, 'dashboard'])->name('dasbor');
    Route::get('/pengaturan-akun', [GuruController::class, 'pengaturanAkun'])->name('pengaturan');
    Route::put('/pengaturan-akun', [GuruController::class, 'updateAkun'])->name('pengaturan.update');

    // Data Siswa
    Route::get('/siswa', [GuruController::class, 'siswa'])->name('siswa'); 
    Route::get('/siswa/export', [GuruController::class, 'exportSiswa'])->name('siswa.export'); 
    Route::post('/siswa/simpan-nilai', [GuruController::class, 'simpanNilaiMulti'])->name('siswa.simpan-nilai');

    // Jadwal & Absensi
    Route::get('/jadwal', [GuruController::class, 'jadwal'])->name('jadwal');
    Route::get('/absensi', [GuruController::class, 'absensi'])->name('absensi');
    Route::get('/jadwal/{id}/absensi', [AbsensiController::class, 'index']);
    Route::post('/jadwal/{id}/absensi', [AbsensiController::class, 'store']);
    Route::get('/jadwal/{id}/absensi/cetak', [AbsensiController::class, 'cetak']);

    // Modul Materi & Tugas
    Route::get('/materi-tugas', [GuruController::class, 'materiTugas'])->name('materi-tugas');
    
    Route::post('/materi/store', [GuruController::class, 'storeMateriMulti'])->name('materi.store');
    Route::put('/materi/{id}', [GuruController::class, 'updateMateri'])->name('materi.update'); 
    Route::delete('/materi/{id}', [GuruController::class, 'destroyMateri'])->name('materi.destroy'); 

    Route::post('/tugas/store', [GuruController::class, 'storeTugasMulti'])->name('tugas.store');
    Route::put('/tugas/{id}', [GuruController::class, 'updateTugas'])->name('tugas.update'); 
    Route::delete('/tugas/{id}', [GuruController::class, 'destroyTugas'])->name('tugas.destroy'); 

    // Simpan Penilaian Keseluruhan / Rincian KD (NP & NK) agar selalu terhubung ke Buku Nilai & E-Rapor Siswa
    Route::post('/materi-tugas/{jadwal_id}/simpan', function (\Illuminate\Http\Request $request, $jadwal_id) use ($resolveSiswaId, $resolveMapelId, $getTahunAjaranAktifId, $applyTahunAjaranFilter) {
        $jadwalObj = \App\Models\Jadwal::findOrFail($jadwal_id);
        $taId      = !empty($jadwalObj->tahun_ajaran_id) ? (int) $jadwalObj->tahun_ajaran_id : $getTahunAjaranAktifId();
        $mapelId   = $resolveMapelId($jadwalObj);
        $namaMapel = trim((string) ($jadwalObj->mata_pelajaran ?? ''));
        if ($namaMapel === '' && $mapelId && class_exists(\App\Models\MataPelajaran::class)) {
            $mObj = \App\Models\MataPelajaran::find($mapelId);
            $namaMapel = $mObj->nama_mapel ?? '';
        }

        $rows = $request->input('penilaian', []);

        if (\Illuminate\Support\Facades\Schema::hasTable('penilaian_k13')) {
            foreach ($rows as $rowKey => $row) {
                $userId    = !empty($row['user_id']) ? (int) $row['user_id'] : null;
                $siswaId   = !empty($row['siswa_id']) ? (int) $row['siswa_id'] : null;
                $namaSiswa = trim((string) ($row['nama_siswa'] ?? ''));

                if (!$userId && !$siswaId && is_numeric($rowKey)) {
                    $keyInt = (int) $rowKey;
                    $uCheck = \App\Models\User::find($keyInt);
                    if ($uCheck) {
                        $userId = (int) $uCheck->id;
                        if ($namaSiswa === '') $namaSiswa = trim((string) $uCheck->name);
                    } else {
                        $siswaId = $keyInt;
                    }
                }

                $siswaId = $resolveSiswaId($userId, $siswaId, $namaSiswa);

                if (!$userId && $siswaId && class_exists(\App\Models\Siswa::class)) {
                    $sObj = \App\Models\Siswa::find($siswaId);
                    if ($sObj) {
                        if (!empty($sObj->user_id)) $userId = (int) $sObj->user_id;
                        if ($namaSiswa === '') $namaSiswa = trim((string) ($sObj->nama ?? ($sObj->name ?? '')));
                    }
                }
                if ($namaSiswa === '' && $userId) {
                    $uObj = \App\Models\User::find($userId);
                    if ($uObj) $namaSiswa = trim((string) $uObj->name);
                }

                if (!$userId && !$siswaId && $namaSiswa === '') {
                    continue;
                }

                // 1. Proses Pengetahuan (NP)
                $dataP = $row['pengetahuan'] ?? [];
                $kdInputP = $dataP['kd'] ?? [];
                $deskripsiP = $dataP['deskripsi'] ?? null;

                $qExistingP = \Illuminate\Support\Facades\DB::table('penilaian_k13')
                    ->whereRaw('LOWER(TRIM(jenis)) = ?', ['pengetahuan'])
                    ->where(function ($q) use ($jadwal_id, $mapelId) {
                        $q->where('jadwal_id', $jadwal_id);
                        if ($mapelId && \Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'mapel_id')) {
                            $q->orWhere('mapel_id', $mapelId);
                        }
                    })
                    ->where(function ($q) use ($userId, $siswaId, $namaSiswa) {
                        if ($userId && \Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'user_id')) {
                            $q->orWhere('user_id', $userId);
                        }
                        if ($siswaId && \Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'siswa_id')) {
                            $q->orWhere('siswa_id', $siswaId);
                        }
                        if ($namaSiswa !== '' && \Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'nama_siswa')) {
                            $q->orWhereRaw('LOWER(TRIM(nama_siswa)) = ?', [strtolower($namaSiswa)]);
                        }
                    });
                $existingP = $applyTahunAjaranFilter($qExistingP, 'penilaian_k13', $taId)->first();

                $rincianP = ($existingP && !empty($existingP->rincian_kd))
                    ? json_decode($existingP->rincian_kd, true)
                    : ['kd' => [], 'tugas_map' => []];
                if (!is_array($rincianP)) $rincianP = ['kd' => [], 'tugas_map' => []];
                if (!isset($rincianP['kd'])) $rincianP['kd'] = [];

                $listNilaiKdP = [];
                foreach (['1', '2', '3', '4', '5'] as $kdKode) {
                    $itemKd = $kdInputP[$kdKode] ?? [];
                    $pbClean = [];
                    foreach (($itemKd['pb'] ?? []) as $pbNo => $pbVal) {
                        if ($pbVal !== '' && $pbVal !== null && is_numeric($pbVal)) {
                            $pbClean[(string) $pbNo] = round((float) $pbVal, 2);
                        }
                    }

                    $nph = count($pbClean) > 0 ? round(array_sum($pbClean) / count($pbClean)) : null;
                    $npts = (isset($itemKd['npts']) && $itemKd['npts'] !== '' && is_numeric($itemKd['npts'])) ? round((float) $itemKd['npts'], 2) : null;
                    $npas = (isset($itemKd['npas']) && $itemKd['npas'] !== '' && is_numeric($itemKd['npas'])) ? round((float) $itemKd['npas'], 2) : null;

                    $komp = array_filter([$nph, $npts, $npas], fn($v) => $v !== null);
                    $nilaiKd = count($komp) > 0 ? round(array_sum($komp) / count($komp)) : null;

                    if ($nilaiKd !== null) {
                        $listNilaiKdP[] = $nilaiKd;
                    }

                    $rincianP['kd'][$kdKode] = [
                        'pb'       => $pbClean,
                        'nph'      => $nph ?? '',
                        'npts'     => $npts ?? '',
                        'npas'     => $npas ?? '',
                        'nilai_kd' => $nilaiKd ?? '',
                    ];
                }

                $nasP = count($listNilaiKdP) > 0
                    ? round(array_sum($listNilaiKdP) / count($listNilaiKdP))
                    : (($dataP['nas'] ?? '') !== '' && is_numeric($dataP['nas']) ? round((float) $dataP['nas']) : null);

                if ($existingP || $nasP !== null || !empty(trim((string) $deskripsiP))) {
                    $payloadP = [
                        'rincian_kd'  => json_encode($rincianP),
                        'nilai_akhir' => $nasP,
                    ];
                    if ($taId !== null && \Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'tahun_ajaran_id')) {
                        $payloadP['tahun_ajaran_id'] = $taId;
                    }
                    if (\Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'mapel_id')) $payloadP['mapel_id'] = $mapelId;
                    if (\Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'mata_pelajaran')) $payloadP['mata_pelajaran'] = $namaMapel;
                    if (\Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'jadwal_id')) $payloadP['jadwal_id'] = $jadwal_id;
                    if (\Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'user_id')) $payloadP['user_id'] = $userId;
                    if (\Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'siswa_id')) $payloadP['siswa_id'] = $siswaId;
                    if (\Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'nama_siswa')) $payloadP['nama_siswa'] = $namaSiswa;
                    if (\Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'deskripsi')) $payloadP['deskripsi'] = $deskripsiP;
                    if (\Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'updated_at')) $payloadP['updated_at'] = now();

                    if ($existingP) {
                        \Illuminate\Support\Facades\DB::table('penilaian_k13')->where('id', $existingP->id)->update($payloadP);
                    } else {
                        $payloadP['jenis'] = 'pengetahuan';
                        if (\Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'created_at')) $payloadP['created_at'] = now();
                        \Illuminate\Support\Facades\DB::table('penilaian_k13')->insert($payloadP);
                    }
                }

                // 2. Proses Keterampilan (NK)
                $dataK = $row['keterampilan'] ?? [];
                $kdInputK = $dataK['kd'] ?? [];
                $deskripsiK = $dataK['deskripsi'] ?? null;

                $qExistingK = \Illuminate\Support\Facades\DB::table('penilaian_k13')
                    ->whereRaw('LOWER(TRIM(jenis)) = ?', ['keterampilan'])
                    ->where(function ($q) use ($jadwal_id, $mapelId) {
                        $q->where('jadwal_id', $jadwal_id);
                        if ($mapelId && \Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'mapel_id')) {
                            $q->orWhere('mapel_id', $mapelId);
                        }
                    })
                    ->where(function ($q) use ($userId, $siswaId, $namaSiswa) {
                        if ($userId && \Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'user_id')) {
                            $q->orWhere('user_id', $userId);
                        }
                        if ($siswaId && \Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'siswa_id')) {
                            $q->orWhere('siswa_id', $siswaId);
                        }
                        if ($namaSiswa !== '' && \Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'nama_siswa')) {
                            $q->orWhereRaw('LOWER(TRIM(nama_siswa)) = ?', [strtolower($namaSiswa)]);
                        }
                    });
                $existingK = $applyTahunAjaranFilter($qExistingK, 'penilaian_k13', $taId)->first();

                $rincianK = ($existingK && !empty($existingK->rincian_kd))
                    ? json_decode($existingK->rincian_kd, true)
                    : ['kd' => [], 'tugas_map' => []];
                if (!is_array($rincianK)) $rincianK = ['kd' => [], 'tugas_map' => []];
                if (!isset($rincianK['kd'])) $rincianK['kd'] = [];

                $listNilaiKdK = [];
                foreach (['1', '2', '3', '4', '5'] as $kdKode) {
                    $itemKd = $kdInputK[$kdKode] ?? [];
                    $cleanAspek = ['produk' => [], 'praktik' => [], 'proyek' => []];
                    foreach (['produk', 'praktik', 'proyek'] as $asp) {
                        foreach (($itemKd[$asp] ?? []) as $pNo => $pVal) {
                            if ($pVal !== '' && $pVal !== null && is_numeric($pVal)) {
                                $cleanAspek[$asp][(string) $pNo] = round((float) $pVal, 2);
                            }
                        }
                    }

                    $opt1 = count($cleanAspek['produk']) > 0 ? max($cleanAspek['produk']) : null;
                    $opt2 = count($cleanAspek['praktik']) > 0 ? max($cleanAspek['praktik']) : null;
                    $opt3 = count($cleanAspek['proyek']) > 0 ? max($cleanAspek['proyek']) : null;

                    $opts = array_filter([$opt1, $opt2, $opt3], fn($v) => $v !== null);
                    $nilaiKd = count($opts) > 0 ? round(array_sum($opts) / count($opts)) : null;

                    if ($nilaiKd !== null) {
                        $listNilaiKdK[] = $nilaiKd;
                    }

                    $rincianK['kd'][$kdKode] = [
                        'produk'   => $cleanAspek['produk'],
                        'praktik'  => $cleanAspek['praktik'],
                        'proyek'   => $cleanAspek['proyek'],
                        'opt1'     => $opt1 ?? '',
                        'opt2'     => $opt2 ?? '',
                        'opt3'     => $opt3 ?? '',
                        'nilai_kd' => $nilaiKd ?? '',
                    ];
                }

                $raporK = count($listNilaiKdK) > 0
                    ? round(array_sum($listNilaiKdK) / count($listNilaiKdK))
                    : (($dataK['nilai_rapor'] ?? '') !== '' && is_numeric($dataK['nilai_rapor']) ? round((float) $dataK['nilai_rapor']) : null);

                if ($existingK || $raporK !== null || !empty(trim((string) $deskripsiK))) {
                    $payloadK = [
                        'rincian_kd'  => json_encode($rincianK),
                        'nilai_akhir' => $raporK,
                    ];
                    if ($taId !== null && \Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'tahun_ajaran_id')) {
                        $payloadK['tahun_ajaran_id'] = $taId;
                    }
                    if (\Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'mapel_id')) $payloadK['mapel_id'] = $mapelId;
                    if (\Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'mata_pelajaran')) $payloadK['mata_pelajaran'] = $namaMapel;
                    if (\Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'jadwal_id')) $payloadK['jadwal_id'] = $jadwal_id;
                    if (\Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'user_id')) $payloadK['user_id'] = $userId;
                    if (\Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'siswa_id')) $payloadK['siswa_id'] = $siswaId;
                    if (\Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'nama_siswa')) $payloadK['nama_siswa'] = $namaSiswa;
                    if (\Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'deskripsi')) $payloadK['deskripsi'] = $deskripsiK;
                    if (\Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'updated_at')) $payloadK['updated_at'] = now();

                    if ($existingK) {
                        \Illuminate\Support\Facades\DB::table('penilaian_k13')->where('id', $existingK->id)->update($payloadK);
                    } else {
                        $payloadK['jenis'] = 'keterampilan';
                        if (\Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'created_at')) $payloadK['created_at'] = now();
                        \Illuminate\Support\Facades\DB::table('penilaian_k13')->insert($payloadK);
                    }
                }

                // 3. Sinkronkan juga ringkasan ke tabel nilais / nilai (jika ada)
                $nilaiTable = class_exists(\App\Models\Nilai::class)
                    ? (new \App\Models\Nilai)->getTable()
                    : (\Illuminate\Support\Facades\Schema::hasTable('nilais') ? 'nilais' : (\Illuminate\Support\Facades\Schema::hasTable('nilai') ? 'nilai' : null));

                if ($nilaiTable && \Illuminate\Support\Facades\Schema::hasTable($nilaiTable) && ($nasP !== null || $raporK !== null)) {
                    $naGabungan = ($nasP !== null && $raporK !== null)
                        ? round(($nasP + $raporK) / 2, 1)
                        : ($nasP ?? $raporK);

                    $qExistingMaster = \Illuminate\Support\Facades\DB::table($nilaiTable)
                        ->where(function ($q) use ($nilaiTable, $siswaId, $userId) {
                            if (\Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'siswa_id') && $siswaId) {
                                $q->orWhere('siswa_id', $siswaId);
                            }
                            if (\Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'user_id') && $userId) {
                                $q->orWhere('user_id', $userId);
                            }
                        })
                        ->where(function ($q) use ($nilaiTable, $jadwal_id, $mapelId) {
                            if (\Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'jadwal_id')) {
                                $q->orWhere('jadwal_id', $jadwal_id);
                            }
                            if ($mapelId && \Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'mapel_id')) {
                                $q->orWhere('mapel_id', $mapelId);
                            }
                        });
                    $existingMaster = $applyTahunAjaranFilter($qExistingMaster, $nilaiTable, $taId)->first();

                    $masterPayload = [];
                    if ($nasP !== null && \Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'nilai_pengetahuan')) {
                        $masterPayload['nilai_pengetahuan'] = $nasP;
                    }
                    if ($raporK !== null && \Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'nilai_keterampilan')) {
                        $masterPayload['nilai_keterampilan'] = $raporK;
                    }
                    if ($naGabungan !== null && \Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'nilai_akhir')) {
                        $masterPayload['nilai_akhir'] = $naGabungan;
                    }
                    if (\Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'updated_at')) {
                        $masterPayload['updated_at'] = now();
                    }

                    if ($existingMaster && !empty($masterPayload)) {
                        \Illuminate\Support\Facades\DB::table($nilaiTable)->where('id', $existingMaster->id)->update($masterPayload);
                    }
                }
            }
        }

        $tabRedirect = $request->active_tab === 'keterampilan' ? 'keterampilan' : 'pengetahuan';
        return redirect()
            ->route('guru.materi-tugas', ['jadwal_id' => $jadwal_id, 'tab' => $tabRedirect])
            ->with('success', 'Seluruh penilaian NP, NK, dan Rincian KD berhasil disimpan dan disinkronkan ke Buku Nilai Siswa!');
    })->name('materi-tugas.simpan');

    Route::post('/materi-tugas/simpan-materi', [GuruController::class, 'storeMateriMulti'])->name('materi.store-multi');
    Route::post('/materi-tugas/simpan-tugas', [GuruController::class, 'storeTugasMulti'])->name('tugas.store-multi');
    
    Route::get('/jadwal/{id}/materi-tugas', function ($id) {
        return redirect()->route('guru.materi-tugas', ['jadwal_id' => $id]);
    });

    // Halaman Pemeriksaan & Penilaian Tugas Siswa
    Route::get('/pengumpulan-tugas', function () {
        if (!\Illuminate\Support\Facades\Schema::hasTable('pengumpulan_tugas')) {
            \Illuminate\Support\Facades\Schema::create('pengumpulan_tugas', function (\Illuminate\Database\Schema\Blueprint $table) {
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
        }
        return redirect()->route('guru.materi-tugas');
    })->name('pengumpulan-tugas');

    // Simpan / Edit Nilai Tugas
    Route::post('/pengumpulan-tugas/{id}/nilai', function (\Illuminate\Http\Request $request, $id) use ($resolveSiswaId, $resolveMapelId, $getTahunAjaranAktifId, $applyTahunAjaranFilter) {
        $request->validate([
            'nilai'        => 'required|numeric|min:0|max:100',
            'catatan_guru' => 'nullable|string|max:1000',
            'sinkron_ke'   => 'nullable|in:pengetahuan,keterampilan',
            'kd_target'    => 'nullable|in:1,2,3,4,5',
            'slot_target'  => 'nullable|string|max:20',
            'active_tab'   => 'nullable|in:pengetahuan,keterampilan',
        ]);

        if (\Illuminate\Support\Facades\Schema::hasTable('pengumpulan_tugas')) {
            if (!\Illuminate\Support\Facades\Schema::hasColumn('pengumpulan_tugas', 'tahun_ajaran_id')) {
                \Illuminate\Support\Facades\Schema::table('pengumpulan_tugas', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->unsignedBigInteger('tahun_ajaran_id')->nullable()->after('id')->index();
                });
            }
            if (!\Illuminate\Support\Facades\Schema::hasColumn('pengumpulan_tugas', 'nilai_pengetahuan')) {
                \Illuminate\Support\Facades\Schema::table('pengumpulan_tugas', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->decimal('nilai_pengetahuan', 5, 2)->nullable()->after('nilai');
                    $table->decimal('nilai_keterampilan', 5, 2)->nullable()->after('nilai_pengetahuan');
                    $table->text('catatan_pengetahuan')->nullable()->after('catatan_guru');
                    $table->text('catatan_keterampilan')->nullable()->after('catatan_pengetahuan');
                    $table->string('kd_pengetahuan', 10)->nullable()->after('catatan_keterampilan');
                    $table->string('kd_keterampilan', 10)->nullable()->after('kd_pengetahuan');
                });
            }
            if (!\Illuminate\Support\Facades\Schema::hasColumn('pengumpulan_tugas', 'slot_pengetahuan')) {
                \Illuminate\Support\Facades\Schema::table('pengumpulan_tugas', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->string('slot_pengetahuan', 10)->nullable()->after('kd_pengetahuan');
                    $table->string('aspek_keterampilan', 20)->nullable()->after('kd_keterampilan');
                    $table->string('slot_keterampilan', 10)->nullable()->after('aspek_keterampilan');
                });
            }
        }

        $pengumpulan = \Illuminate\Support\Facades\DB::table('pengumpulan_tugas')->where('id', $id)->first();
        abort_unless($pengumpulan, 404, 'Data pengumpulan tugas tidak ditemukan.');

        $taId = !empty($pengumpulan->tahun_ajaran_id) ? (int) $pengumpulan->tahun_ajaran_id : $getTahunAjaranAktifId();
        $resolvedSiswaId = $resolveSiswaId($pengumpulan->user_id, $pengumpulan->siswa_id, $pengumpulan->nama_siswa);

        $sinkronKe  = $request->sinkron_ke ?? 'pengetahuan';
        $kdTarget   = (string) ($request->kd_target ?? '1');
        $slotRaw    = trim((string) ($request->slot_target ?? ''));
        $nilaiInput = round((float) $request->nilai, 2);

        $updatePengumpulan = [
            'siswa_id'     => $resolvedSiswaId ?: $pengumpulan->siswa_id,
            'nilai'        => $nilaiInput,
            'catatan_guru' => $request->catatan_guru,
            'status'       => 'dinilai',
            'dinilai_at'   => now(),
            'updated_at'   => now(),
        ];

        if ($taId !== null && empty($pengumpulan->tahun_ajaran_id) && \Illuminate\Support\Facades\Schema::hasColumn('pengumpulan_tugas', 'tahun_ajaran_id')) {
            $updatePengumpulan['tahun_ajaran_id'] = $taId;
        }

        $pbSlotSelected = '1';
        $aspekKSelected = 'produk';
        $pSlotSelected  = '1';

        if ($sinkronKe === 'keterampilan') {
            if (str_contains($slotRaw, ':')) {
                [$aspPart, $numPart] = explode(':', $slotRaw, 2);
                $aspekKSelected = in_array($aspPart, ['produk', 'praktik', 'proyek']) ? $aspPart : 'produk';
                $pSlotSelected  = in_array((string) $numPart, ['1', '2', '3', '4', '5']) ? (string) $numPart : '1';
            } else {
                $aspekKSelected = $pengumpulan->aspek_keterampilan ?: 'produk';
                $pSlotSelected  = $pengumpulan->slot_keterampilan ?: '1';
            }

            $updatePengumpulan['nilai_keterampilan']   = $nilaiInput;
            $updatePengumpulan['catatan_keterampilan'] = $request->catatan_guru;
            $updatePengumpulan['kd_keterampilan']      = $kdTarget;
            $updatePengumpulan['aspek_keterampilan']   = $aspekKSelected;
            $updatePengumpulan['slot_keterampilan']    = $pSlotSelected;
        } else {
            $pbSlotSelected = in_array($slotRaw, ['1','2','3','4','5','6','7','8','9','10'])
                ? $slotRaw
                : ($pengumpulan->slot_pengetahuan ?: '1');

            $updatePengumpulan['nilai_pengetahuan']   = $nilaiInput;
            $updatePengumpulan['catatan_pengetahuan'] = $request->catatan_guru;
            $updatePengumpulan['kd_pengetahuan']      = $kdTarget;
            $updatePengumpulan['slot_pengetahuan']    = $pbSlotSelected;
        }

        \Illuminate\Support\Facades\DB::table('pengumpulan_tugas')
            ->where('id', $id)
            ->update($updatePengumpulan);

        // Sinkron ke tabel nilais (jika ada)
        $nilaiTable = class_exists(\App\Models\Nilai::class)
            ? (new \App\Models\Nilai)->getTable()
            : (\Illuminate\Support\Facades\Schema::hasTable('nilais') ? 'nilais' : (\Illuminate\Support\Facades\Schema::hasTable('nilai') ? 'nilai' : null));

        if ($nilaiTable && \Illuminate\Support\Facades\Schema::hasTable($nilaiTable) && $pengumpulan->jadwal_id) {
            $jadwal = \App\Models\Jadwal::withoutGlobalScopes()->find($pengumpulan->jadwal_id);
            $resolvedMapelId = $resolveMapelId($jadwal);
            $qRataTugas = \Illuminate\Support\Facades\DB::table('pengumpulan_tugas')
                ->where('jadwal_id', $pengumpulan->jadwal_id)
                ->where(function ($q) use ($pengumpulan, $resolvedSiswaId) {
                    if ($resolvedSiswaId) $q->orWhere('siswa_id', $resolvedSiswaId);
                    if ($pengumpulan->user_id) $q->orWhere('user_id', $pengumpulan->user_id);
                })
                ->whereNotNull('nilai');
            $rataTugas = $applyTahunAjaranFilter($qRataTugas, 'pengumpulan_tugas', $taId)->avg('nilai');

            if ($rataTugas !== null) {
                $rataBulat = round((float) $rataTugas, 1);
                $qExisting = \Illuminate\Support\Facades\DB::table($nilaiTable)
                    ->where(function ($q) use ($nilaiTable, $pengumpulan, $resolvedSiswaId) {
                        if (\Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'siswa_id') && $resolvedSiswaId) {
                            $q->where('siswa_id', $resolvedSiswaId);
                        } elseif (\Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'user_id') && $pengumpulan->user_id) {
                            $q->where('user_id', $pengumpulan->user_id);
                        }
                    })
                    ->where(function ($q) use ($nilaiTable, $pengumpulan, $resolvedMapelId) {
                        if (\Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'jadwal_id')) {
                            $q->orWhere('jadwal_id', $pengumpulan->jadwal_id);
                        }
                        if ($resolvedMapelId && \Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'mapel_id')) {
                            $q->orWhere('mapel_id', $resolvedMapelId);
                        }
                    });
                $existing = $applyTahunAjaranFilter($qExisting, $nilaiTable, $taId)->first();

                $colTugas = \Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'nilai_tugas')
                    ? 'nilai_tugas'
                    : (\Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'tugas') ? 'tugas' : null);

                if ($existing && $colTugas) {
                    $updateData = [$colTugas => $rataBulat];
                    if (\Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'updated_at')) {
                        $updateData['updated_at'] = now();
                    }
                    \Illuminate\Support\Facades\DB::table($nilaiTable)->where('id', $existing->id)->update($updateData);
                } elseif (!$existing && $colTugas && $resolvedSiswaId) {
                    $insertData = [
                        'siswa_id' => $resolvedSiswaId,
                        $colTugas  => $rataBulat,
                    ];
                    if ($taId !== null && \Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'tahun_ajaran_id')) {
                        $insertData['tahun_ajaran_id'] = $taId;
                    }
                    if (\Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'jadwal_id')) {
                        $insertData['jadwal_id'] = $pengumpulan->jadwal_id;
                    }
                    if ($resolvedMapelId && \Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'mapel_id')) {
                        $insertData['mapel_id'] = $resolvedMapelId;
                    }
                    if ($jadwal && !empty($jadwal->mata_pelajaran) && \Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'mata_pelajaran')) {
                        $insertData['mata_pelajaran'] = $jadwal->mata_pelajaran;
                    }
                    if (\Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'created_at')) {
                        $insertData['created_at'] = now();
                        $insertData['updated_at'] = now();
                    }
                    \Illuminate\Support\Facades\DB::table($nilaiTable)->insert($insertData);
                }
            }
        }

        // Sinkron langsung ke tabel penilaian_k13
        if (\Illuminate\Support\Facades\Schema::hasTable('penilaian_k13') && $pengumpulan->jadwal_id) {
            $nilaiBulat = round($nilaiInput, 1);
            $jadwalObj  = \App\Models\Jadwal::withoutGlobalScopes()->find($pengumpulan->jadwal_id);
            $mapelId    = $resolveMapelId($jadwalObj);
            $namaMapel  = trim((string) ($jadwalObj->mata_pelajaran ?? ''));

            $qExistingK13 = \Illuminate\Support\Facades\DB::table('penilaian_k13')
                ->whereRaw('LOWER(TRIM(jenis)) = ?', [strtolower($sinkronKe)])
                ->where(function ($q) use ($pengumpulan, $mapelId) {
                    $q->where('jadwal_id', $pengumpulan->jadwal_id);
                    if ($mapelId && \Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'mapel_id')) {
                        $q->orWhere('mapel_id', $mapelId);
                    }
                })
                ->where(function ($q) use ($pengumpulan, $resolvedSiswaId) {
                    if ($pengumpulan->user_id && \Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'user_id')) {
                        $q->orWhere('user_id', $pengumpulan->user_id);
                    }
                    if ($resolvedSiswaId && \Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'siswa_id')) {
                        $q->orWhere('siswa_id', $resolvedSiswaId);
                    }
                    if (!empty($pengumpulan->nama_siswa) && \Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'nama_siswa')) {
                        $q->orWhereRaw('LOWER(TRIM(nama_siswa)) = ?', [strtolower(trim((string) $pengumpulan->nama_siswa))]);
                    }
                });
            $existingK13 = $applyTahunAjaranFilter($qExistingK13, 'penilaian_k13', $taId)->first();

            $rincian = ($existingK13 && !empty($existingK13->rincian_kd))
                ? json_decode($existingK13->rincian_kd, true)
                : ['kd' => []];

            if (!isset($rincian['kd']) || !is_array($rincian['kd'])) $rincian['kd'] = [];
            if (!isset($rincian['tugas_map']) || !is_array($rincian['tugas_map'])) $rincian['tugas_map'] = [];

            $tugasKey = (string) $pengumpulan->id;
            $prevMap  = $rincian['tugas_map'][$tugasKey] ?? null;

            if ($sinkronKe === 'pengetahuan') {
                if ($prevMap && isset($prevMap['kd'], $prevMap['slot'])) {
                    $oldKd   = (string) $prevMap['kd'];
                    $oldSlot = (string) $prevMap['slot'];
                    if ($oldKd !== $kdTarget || $oldSlot !== $pbSlotSelected) {
                        unset($rincian['kd'][$oldKd]['pb'][$oldSlot]);
                        $validOldPb = array_filter($rincian['kd'][$oldKd]['pb'] ?? [], fn($v) => $v !== '' && is_numeric($v));
                        $oldNph = count($validOldPb) > 0 ? round(array_sum($validOldPb) / count($validOldPb)) : null;
                        $rincian['kd'][$oldKd]['nph'] = $oldNph ?? '';
                        $oldKomp = array_filter([
                            $oldNph,
                            $rincian['kd'][$oldKd]['npts'] ?? null,
                            $rincian['kd'][$oldKd]['npas'] ?? null,
                        ], fn($v) => $v !== null && $v !== '' && is_numeric($v));
                        $rincian['kd'][$oldKd]['nilai_kd'] = count($oldKomp) > 0 ? round(array_sum($oldKomp) / count($oldKomp)) : '';
                    }
                }

                if (!isset($rincian['kd'][$kdTarget])) $rincian['kd'][$kdTarget] = [];
                $pbList = $rincian['kd'][$kdTarget]['pb'] ?? [];
                $pbList[$pbSlotSelected] = $nilaiBulat;

                $rincian['kd'][$kdTarget]['pb'] = $pbList;
                $rincian['tugas_map'][$tugasKey] = ['kd' => $kdTarget, 'slot' => $pbSlotSelected];

                $validPb = array_filter($pbList, fn($v) => $v !== '' && is_numeric($v));
                $nph = count($validPb) > 0 ? round(array_sum($validPb) / count($validPb)) : round($nilaiBulat);
                $rincian['kd'][$kdTarget]['nph'] = $nph;

                $komponen = array_filter([
                    $nph,
                    $rincian['kd'][$kdTarget]['npts'] ?? null,
                    $rincian['kd'][$kdTarget]['npas'] ?? null,
                ], fn($v) => $v !== null && $v !== '' && is_numeric($v));

                $rincian['kd'][$kdTarget]['nilai_kd'] = count($komponen) > 0
                    ? round(array_sum($komponen) / count($komponen))
                    : round($nilaiBulat);
            } else {
                if ($prevMap && isset($prevMap['kd'], $prevMap['slot'])) {
                    $oldKd    = (string) $prevMap['kd'];
                    $oldAspek = (string) ($prevMap['aspek'] ?? 'produk');
                    $oldSlot  = (string) $prevMap['slot'];

                    if ($oldKd !== $kdTarget || $oldAspek !== $aspekKSelected || $oldSlot !== $pSlotSelected) {
                        unset($rincian['kd'][$oldKd][$oldAspek][$oldSlot]);

                        foreach (['produk' => 'opt1', 'praktik' => 'opt2', 'proyek' => 'opt3'] as $aspKey => $optKey) {
                            $validArr = array_filter($rincian['kd'][$oldKd][$aspKey] ?? [], fn($v) => $v !== '' && is_numeric($v));
                            $rincian['kd'][$oldKd][$optKey] = count($validArr) > 0 ? max($validArr) : '';
                        }

                        $oldOpts = array_filter([
                            $rincian['kd'][$oldKd]['opt1'] ?? null,
                            $rincian['kd'][$oldKd]['opt2'] ?? null,
                            $rincian['kd'][$oldKd]['opt3'] ?? null,
                        ], fn($v) => $v !== null && $v !== '' && is_numeric($v));

                        $rincian['kd'][$oldKd]['nilai_kd'] = count($oldOpts) > 0 ? round(array_sum($oldOpts) / count($oldOpts)) : '';
                    }
                }

                if (!isset($rincian['kd'][$kdTarget])) $rincian['kd'][$kdTarget] = [];
                $aspekList = $rincian['kd'][$kdTarget][$aspekKSelected] ?? [];
                $aspekList[$pSlotSelected] = $nilaiBulat;

                $rincian['kd'][$kdTarget][$aspekKSelected] = $aspekList;
                $rincian['tugas_map'][$tugasKey] = [
                    'kd'    => $kdTarget,
                    'aspek' => $aspekKSelected,
                    'slot'  => $pSlotSelected,
                ];

                foreach (['produk' => 'opt1', 'praktik' => 'opt2', 'proyek' => 'opt3'] as $aspKey => $optKey) {
                    $validArr = array_filter($rincian['kd'][$kdTarget][$aspKey] ?? [], fn($v) => $v !== '' && is_numeric($v));
                    $rincian['kd'][$kdTarget][$optKey] = count($validArr) > 0 ? max($validArr) : '';
                }

                $opts = array_filter([
                    $rincian['kd'][$kdTarget]['opt1'] ?? null,
                    $rincian['kd'][$kdTarget]['opt2'] ?? null,
                    $rincian['kd'][$kdTarget]['opt3'] ?? null,
                ], fn($v) => $v !== null && $v !== '' && is_numeric($v));

                $rincian['kd'][$kdTarget]['nilai_kd'] = count($opts) > 0
                    ? round(array_sum($opts) / count($opts))
                    : round($nilaiBulat);
            }

            $allKdScores = [];
            foreach ($rincian['kd'] as $kdItem) {
                if (isset($kdItem['nilai_kd']) && $kdItem['nilai_kd'] !== '' && is_numeric($kdItem['nilai_kd'])) {
                    $allKdScores[] = (float) $kdItem['nilai_kd'];
                }
            }
            $nilaiAkhirBaru = count($allKdScores) > 0
                ? round(array_sum($allKdScores) / count($allKdScores))
                : round($nilaiBulat);

            $k13Payload = [
                'rincian_kd'  => json_encode($rincian),
                'nilai_akhir' => $nilaiAkhirBaru,
            ];
            if ($taId !== null && \Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'tahun_ajaran_id')) {
                $k13Payload['tahun_ajaran_id'] = $taId;
            }
            if (\Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'user_id')) $k13Payload['user_id'] = $pengumpulan->user_id;
            if (\Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'siswa_id')) $k13Payload['siswa_id'] = $resolvedSiswaId;
            if (\Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'nama_siswa')) $k13Payload['nama_siswa'] = $pengumpulan->nama_siswa;
            if (\Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'jadwal_id')) $k13Payload['jadwal_id'] = $pengumpulan->jadwal_id;
            if (\Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'mapel_id')) $k13Payload['mapel_id'] = $mapelId;
            if (\Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'mata_pelajaran')) $k13Payload['mata_pelajaran'] = $namaMapel;
            if (\Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'updated_at')) $k13Payload['updated_at'] = now();

            if ($existingK13) {
                \Illuminate\Support\Facades\DB::table('penilaian_k13')->where('id', $existingK13->id)->update($k13Payload);
            } else {
                if (\Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'jenis')) $k13Payload['jenis'] = $sinkronKe;
                if (\Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'created_at')) $k13Payload['created_at'] = now();
                \Illuminate\Support\Facades\DB::table('penilaian_k13')->insert($k13Payload);
            }
        }

        $labelJenis = $sinkronKe === 'keterampilan'
            ? 'NK (' . ucfirst($aspekKSelected) . ' P' . $pSlotSelected . ' • KD ' . $kdTarget . ')'
            : 'NP (PB ' . $pbSlotSelected . ' • KD ' . $kdTarget . ')';
        $tabRedirect = $request->active_tab ?? $sinkronKe;

        return redirect()
            ->route('guru.materi-tugas', ['jadwal_id' => $pengumpulan->jadwal_id, 'tab' => $tabRedirect])
            ->with('success', 'Nilai ' . $labelJenis . ' untuk ' . ($pengumpulan->nama_siswa ?? 'siswa') . ' berhasil diperbarui menjadi ' . rtrim(rtrim(number_format($nilaiInput, 2), '0'), '.') . '!');
    })->name('pengumpulan-tugas.nilai');

    // Pratinjau / Unduh File Hasil Tugas Siswa di Halaman Guru
    Route::get('/pengumpulan-tugas/file/{id}', function ($id) {
        $item = \App\Models\PengumpulanTugas::withoutGlobalScopes()->findOrFail($id);
        $cleanPath = preg_replace('#^(public/|storage/)#', '', ltrim((string) $item->file_path, '/'));
        abort_unless($cleanPath && Storage::disk('public')->exists($cleanPath), 404, 'File tugas siswa tidak ditemukan.');

        $fullPath = Storage::disk('public')->path($cleanPath);
        $mimeType = mime_content_type($fullPath) ?: 'application/octet-stream';
        $namaFile = $item->nama_file_asli ?: basename($fullPath);

        return response()->file($fullPath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . $namaFile . '"',
        ]);
    })->name('pengumpulan-tugas.file');

    // Buku Nilai (E-Rapor)
    Route::get('/buku-nilai', [GuruController::class, 'bukuNilai'])->name('buku-nilai');

    // Hapus Kiriman Tugas Siswa oleh Guru + Reset Nilai Sebelumnya
    Route::delete('/pengumpulan-tugas/{id}/hapus', function ($id) use ($resetNilaiKirimanTugas) {
        $kiriman = \Illuminate\Support\Facades\DB::table('pengumpulan_tugas')->where('id', $id)->first();
        abort_unless($kiriman, 404, 'Data kiriman tugas tidak ditemukan.');

        $resetNilaiKirimanTugas($kiriman);

        $cleanPath = preg_replace('#^(public/|storage/)#', '', ltrim((string) $kiriman->file_path, '/'));
        if ($cleanPath && Storage::disk('public')->exists($cleanPath)) {
            Storage::disk('public')->delete($cleanPath);
        }

        $namaSiswa = $kiriman->nama_siswa ?? 'Siswa';
        $judulTugas = $kiriman->judul_tugas ?? 'Tugas';

        \Illuminate\Support\Facades\DB::table('pengumpulan_tugas')->where('id', $id)->delete();

        return back()->with('success', 'Kiriman "' . $judulTugas . '" dari ' . $namaSiswa . ' berhasil dihapus dan nilainya telah teriset.');
    })->name('pengumpulan-tugas.hapus');

});


// =================================================================
// 8. RUTE PORTAL ORTU / SISWA (DENGAN PROTEKSI AUTHENTICATION)
// =================================================================
Route::get('/ortu/dasbor-alias', function() {
    return redirect()->route('ortu.dasbor');
})->middleware(['auth', 'role:ortu'])->name('dasbor.ortu');

Route::middleware(['auth', 'role:ortu'])->prefix('ortu')->name('ortu.')->group(function () use ($resetNilaiKirimanTugas, $resolveSiswaId, $getTahunAjaranAktifId, $applyTahunAjaranFilter) {
    Route::get('/dasbor', function () { return view('ortu.dasbor-ortu'); })->name('dasbor');
    Route::get('/jadwal', function () { return view('ortu.jadwal'); })->name('jadwal');
    Route::get('/materi-tugas', function () { return view('ortu.materi-tugas'); })->name('materi-tugas');
    Route::get('/kehadiran', function () { return view('ortu.kehadiran'); })->name('kehadiran');
    Route::get('/tugas', function () { return view('ortu.tugas'); })->name('tugas');
    Route::get('/rapor', function () { return redirect()->route('ortu.nilai'); })->name('rapor');
    Route::get('/nilai', function () { return view('ortu.nilai'); })->name('nilai');
    Route::get('/pengaturan', function () { return view('ortu.pengaturan'); })->name('pengaturan');

    // Simpan Pembaruan Nama Siswa, Nama Orang Tua, No. HP Ortu, Foto Profil & Kata Sandi
    Route::put('/pengaturan', function (\Illuminate\Http\Request $request) use ($resolveSiswaId) {
        $user = auth()->user();
        $userTable = \Illuminate\Support\Facades\Schema::hasTable('user') ? 'user' : 'users';

        $request->validate([
            'nama'      => 'required|string|max:255',
            'nama_ortu' => 'nullable|string|max:255',
            'no_hp'     => 'required|string|max:30',
            'foto'      => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:2048',
            'password'  => 'nullable|string|min:6|confirmed',
        ], [
            'nama.required'      => 'Nama lengkap siswa wajib diisi.',
            'no_hp.required'     => 'Nomor telepon / WhatsApp orang tua wajib diisi.',
            'foto.image'         => 'File foto profil harus berupa gambar.',
            'foto.max'           => 'Ukuran foto profil maksimal 2MB.',
            'password.min'       => 'Kata sandi baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        \Illuminate\Support\Facades\Schema::table($userTable, function (\Illuminate\Database\Schema\Blueprint $t) use ($userTable) {
            if (!\Illuminate\Support\Facades\Schema::hasColumn($userTable, 'nama_ortu')) $t->string('nama_ortu')->nullable();
            if (!\Illuminate\Support\Facades\Schema::hasColumn($userTable, 'no_hp'))     $t->string('no_hp', 30)->nullable();
            if (!\Illuminate\Support\Facades\Schema::hasColumn($userTable, 'foto'))      $t->string('foto')->nullable();
        });

        $noHpClean = trim((string) $request->no_hp);

        $userUpdate = [
            'name'      => trim($request->nama),
            'nama_ortu' => trim((string) $request->nama_ortu) ?: null,
            'no_hp'     => $noHpClean,
        ];

        if (\Illuminate\Support\Facades\Schema::hasColumn($userTable, 'no_telp')) {
            $userUpdate['no_telp'] = $noHpClean;
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn($userTable, 'telepon')) {
            $userUpdate['telepon'] = $noHpClean;
        }
        if ($request->filled('password')) {
            $userUpdate['password'] = \Illuminate\Support\Facades\Hash::make($request->password);
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn($userTable, 'updated_at')) {
            $userUpdate['updated_at'] = now();
        }

        $fotoBaruPath = $user->foto ?? null;
        if ($request->boolean('hapus_foto')) {
            if ($fotoBaruPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($fotoBaruPath)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($fotoBaruPath);
            }
            $fotoBaruPath = null;
            $userUpdate['foto'] = null;
        } elseif ($request->hasFile('foto')) {
            if ($fotoBaruPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($fotoBaruPath)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($fotoBaruPath);
            }
            $fotoBaruPath = $request->file('foto')->store('profil-siswa', 'public');
            $userUpdate['foto'] = $fotoBaruPath;
        }

        \Illuminate\Support\Facades\DB::table($userTable)->where('id', $user->id)->update($userUpdate);

        $siswaId = $resolveSiswaId($user->id, $user->siswa_id ?? null, $user->name);
        foreach (['siswa', 'siswas'] as $tblSiswa) {
            if (!\Illuminate\Support\Facades\Schema::hasTable($tblSiswa)) continue;

            $siswaRow = null;
            if ($siswaId) {
                $siswaRow = \Illuminate\Support\Facades\DB::table($tblSiswa)->where('id', $siswaId)->first();
            }
            if (!$siswaRow && \Illuminate\Support\Facades\Schema::hasColumn($tblSiswa, 'user_id')) {
                $siswaRow = \Illuminate\Support\Facades\DB::table($tblSiswa)->where('user_id', $user->id)->first();
            }
            $nisnCheck = trim((string) ($user->nisn ?? ($user->nis ?? ($user->username ?? ''))));
            if (!$siswaRow && $nisnCheck !== '' && \Illuminate\Support\Facades\Schema::hasColumn($tblSiswa, 'nisn')) {
                $siswaRow = \Illuminate\Support\Facades\DB::table($tblSiswa)->where('nisn', $nisnCheck)->first();
            }

            if ($siswaRow) {
                $siswaUpdate = [];
                if (\Illuminate\Support\Facades\Schema::hasColumn($tblSiswa, 'nama'))       $siswaUpdate['nama'] = trim($request->nama);
                if (\Illuminate\Support\Facades\Schema::hasColumn($tblSiswa, 'name'))       $siswaUpdate['name'] = trim($request->nama);
                if (\Illuminate\Support\Facades\Schema::hasColumn($tblSiswa, 'nama_ortu'))  $siswaUpdate['nama_ortu'] = trim((string) $request->nama_ortu) ?: null;
                if (\Illuminate\Support\Facades\Schema::hasColumn($tblSiswa, 'nama_wali'))  $siswaUpdate['nama_wali'] = trim((string) $request->nama_ortu) ?: null;
                if (\Illuminate\Support\Facades\Schema::hasColumn($tblSiswa, 'no_hp'))      $siswaUpdate['no_hp'] = $noHpClean;
                if (\Illuminate\Support\Facades\Schema::hasColumn($tblSiswa, 'no_telp'))    $siswaUpdate['no_telp'] = $noHpClean;
                if (\Illuminate\Support\Facades\Schema::hasColumn($tblSiswa, 'telepon'))    $siswaUpdate['telepon'] = $noHpClean;
                if (\Illuminate\Support\Facades\Schema::hasColumn($tblSiswa, 'foto'))       $siswaUpdate['foto'] = $fotoBaruPath;
                if (\Illuminate\Support\Facades\Schema::hasColumn($tblSiswa, 'updated_at')) $siswaUpdate['updated_at'] = now();

                if (!empty($siswaUpdate)) {
                    \Illuminate\Support\Facades\DB::table($tblSiswa)->where('id', $siswaRow->id)->update($siswaUpdate);
                }
            }
        }

        return back()->with('success', 'Pengaturan akun siswa dan orang tua berhasil diperbarui!');
    })->name('pengaturan.update');

    // Proses Upload / Upload Ulang Tugas Siswa (Otomatis Reset Nilai Lama & Isolasi Tahun Ajaran)
    Route::post('/tugas/kumpul', function (\Illuminate\Http\Request $request) use ($resetNilaiKirimanTugas, $resolveSiswaId, $getTahunAjaranAktifId, $applyTahunAjaranFilter) {
        if (!\Illuminate\Support\Facades\Schema::hasTable('pengumpulan_tugas')) {
            \Illuminate\Support\Facades\Schema::create('pengumpulan_tugas', function (\Illuminate\Database\Schema\Blueprint $table) {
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
        } elseif (!\Illuminate\Support\Facades\Schema::hasColumn('pengumpulan_tugas', 'tahun_ajaran_id')) {
            \Illuminate\Support\Facades\Schema::table('pengumpulan_tugas', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->unsignedBigInteger('tahun_ajaran_id')->nullable()->after('id')->index();
            });
        }

        $request->validate([
            'jadwal_id'     => 'required|integer',
            'tugas_id'      => 'nullable|integer',
            'judul_tugas'   => 'nullable|string|max:255',
            'file_jawaban'  => 'required|file|mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,ppt,pptx,zip,txt|max:10240',
            'catatan_siswa' => 'nullable|string|max:1000',
        ], [
            'file_jawaban.required' => 'Silakan pilih foto atau file tugas terlebih dahulu.',
            'file_jawaban.max'      => 'Ukuran file maksimal adalah 10 MB.',
        ]);

        $user = auth()->user();
        $siswaId = $resolveSiswaId($user->id, $user->siswa_id ?? null, $user->name) ?? $user->id;

        $file = $request->file('file_jawaban');
        $namaAsli = $file->getClientOriginalName();
        $path = $file->store('pengumpulan_tugas', 'public');

        $tugasObj = $request->tugas_id ? \App\Models\Tugas::withoutGlobalScopes()->find($request->tugas_id) : null;
        $jadwalObj = \App\Models\Jadwal::withoutGlobalScopes()->find($request->jadwal_id);
        $taId = (!empty($tugasObj->tahun_ajaran_id) ? (int) $tugasObj->tahun_ajaran_id : null)
            ?? (!empty($jadwalObj->tahun_ajaran_id) ? (int) $jadwalObj->tahun_ajaran_id : null)
            ?? $getTahunAjaranAktifId();

        $judulTugas = $request->judul_tugas ?: ($tugasObj->judul ?? 'Tugas Mata Pelajaran');

        $existingQuery = \Illuminate\Support\Facades\DB::table('pengumpulan_tugas')
            ->where('user_id', $user->id)
            ->where('jadwal_id', $request->jadwal_id);
        $applyTahunAjaranFilter($existingQuery, 'pengumpulan_tugas', $taId);

        if ($request->tugas_id) {
            $existingQuery->where('tugas_id', $request->tugas_id);
        } else {
            $existingQuery->whereNull('tugas_id')->where('judul_tugas', $judulTugas);
        }

        $existing = $existingQuery->first();

        if ($existing) {
            $resetNilaiKirimanTugas($existing);

            $oldCleanPath = preg_replace('#^(public/|storage/)#', '', ltrim((string) $existing->file_path, '/'));
            if ($oldCleanPath && Storage::disk('public')->exists($oldCleanPath)) {
                Storage::disk('public')->delete($oldCleanPath);
            }

            $resetColumns = [
                'siswa_id'       => $siswaId,
                'nama_siswa'     => $user->name,
                'kelas_siswa'    => $user->kelas ?? '6A',
                'judul_tugas'    => $judulTugas,
                'file_path'      => $path,
                'nama_file_asli' => $namaAsli,
                'catatan_siswa'  => $request->catatan_siswa,
                'nilai'          => null,
                'catatan_guru'   => null,
                'status'         => 'dikumpulkan',
                'dinilai_at'     => null,
                'updated_at'     => now(),
            ];

            if ($taId !== null && \Illuminate\Support\Facades\Schema::hasColumn('pengumpulan_tugas', 'tahun_ajaran_id')) {
                $resetColumns['tahun_ajaran_id'] = $taId;
            }

            foreach ([
                'nilai_pengetahuan',
                'nilai_keterampilan',
                'catatan_pengetahuan',
                'catatan_keterampilan',
                'kd_pengetahuan',
                'slot_pengetahuan',
                'kd_keterampilan',
                'aspek_keterampilan',
                'slot_keterampilan',
            ] as $colName) {
                if (\Illuminate\Support\Facades\Schema::hasColumn('pengumpulan_tugas', $colName)) {
                    $resetColumns[$colName] = null;
                }
            }

            \Illuminate\Support\Facades\DB::table('pengumpulan_tugas')
                ->where('id', $existing->id)
                ->update($resetColumns);
        } else {
            $insertColumns = [
                'tugas_id'       => $request->tugas_id ?: null,
                'jadwal_id'      => $request->jadwal_id,
                'siswa_id'       => $siswaId,
                'user_id'        => $user->id,
                'nama_siswa'     => $user->name,
                'kelas_siswa'    => $user->kelas ?? '6A',
                'judul_tugas'    => $judulTugas,
                'file_path'      => $path,
                'nama_file_asli' => $namaAsli,
                'catatan_siswa'  => $request->catatan_siswa,
                'nilai'          => null,
                'catatan_guru'   => null,
                'status'         => 'dikumpulkan',
                'dinilai_at'     => null,
                'created_at'     => now(),
                'updated_at'     => now(),
            ];

            if ($taId !== null && \Illuminate\Support\Facades\Schema::hasColumn('pengumpulan_tugas', 'tahun_ajaran_id')) {
                $insertColumns['tahun_ajaran_id'] = $taId;
            }

            foreach ([
                'nilai_pengetahuan',
                'nilai_keterampilan',
                'catatan_pengetahuan',
                'catatan_keterampilan',
                'kd_pengetahuan',
                'slot_pengetahuan',
                'kd_keterampilan',
                'aspek_keterampilan',
                'slot_keterampilan',
            ] as $colName) {
                if (\Illuminate\Support\Facades\Schema::hasColumn('pengumpulan_tugas', $colName)) {
                    $insertColumns[$colName] = null;
                }
            }

            \Illuminate\Support\Facades\DB::table('pengumpulan_tugas')->insert($insertColumns);
        }

        return back()->with('success', 'Tugas "' . $judulTugas . '" berhasil dikirim ke guru!');
    })->name('tugas.kumpul');

    // Pratinjau File Jawaban Tugas yang Sudah Dikumpulkan Siswa
    Route::get('/tugas/jawaban/{id}', function ($id) {
        $item = \App\Models\PengumpulanTugas::withoutGlobalScopes()
            ->where('id', $id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $cleanPath = preg_replace('#^(public/|storage/)#', '', ltrim((string) $item->file_path, '/'));
        abort_unless($cleanPath && Storage::disk('public')->exists($cleanPath), 404, 'File tidak ditemukan.');

        $fullPath = Storage::disk('public')->path($cleanPath);
        $mimeType = mime_content_type($fullPath) ?: 'application/octet-stream';
        $namaFile = $item->nama_file_asli ?: basename($fullPath);

        return response()->file($fullPath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . $namaFile . '"',
        ]);
    })->name('tugas.jawaban');

    // Halaman Tab Baru untuk Membaca Semua Jenis Dokumen & Gambar
    Route::get('/file/tab/{jenis}/{id}', function ($jenis, $id) {
        $item = $jenis === 'tugas'
            ? \App\Models\Tugas::withoutGlobalScopes()->findOrFail($id)
            : \App\Models\Materi::withoutGlobalScopes()->findOrFail($id);

        $rawPath = trim((string) ($jenis === 'tugas' ? $item->file_tugas : $item->file_path));
        if (filter_var($rawPath, FILTER_VALIDATE_URL)) {
            return redirect()->away($rawPath);
        }

        $ekstensi = strtolower(pathinfo($rawPath, PATHINFO_EXTENSION));
        $judul = trim($item->judul ?: 'Dokumen');
        $viewUrl = route('ortu.file.lihat', ['jenis' => $jenis, 'id' => $id]);
        $downloadUrl = route('ortu.file.unduh', ['jenis' => $jenis, 'id' => $id]);

        $namaLengkap = e($ekstensi ? $judul . '.' . $ekstensi : $judul);
        $extJson = json_encode($ekstensi);
        $viewUrlJson = json_encode($viewUrl);
        $downloadUrlJson = json_encode($downloadUrl);
        $extUpper = strtoupper($ekstensi ?: 'FILE');
        $subTitle = $jenis === 'tugas'
            ? 'Tampilan layar penuh soal & tugas pembelajaran'
            : 'Tampilan layar penuh dokumen pembelajaran';

        $html = <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$namaLengkap} - Pratinjau Dokumen</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/mammoth@1.8.0/mammoth.browser.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
</head>
<body class="bg-slate-100 min-h-screen flex flex-col">
    <header class="bg-slate-800 text-white px-6 py-4 flex items-center justify-between gap-4 sticky top-0 z-50 shadow-md">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center shrink-0">
                <i class="fas fa-file-alt"></i>
            </div>
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <h1 class="font-extrabold text-sm sm:text-base truncate">{$namaLengkap}</h1>
                    <span class="px-2 py-0.5 rounded bg-white/15 text-[10px] font-black uppercase">{$extUpper}</span>
                </div>
                <p class="text-[11px] text-slate-300">{$subTitle}</p>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <a href="{$downloadUrl}" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-extrabold transition-colors flex items-center gap-1.5 shadow-sm">
                <i class="fas fa-download"></i> <span>Unduh</span>
            </a>
            <button type="button" onclick="window.close(); setTimeout(function(){ if(!window.closed) history.back(); }, 150);"
                    class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-rose-500 text-white text-xs font-bold transition-colors cursor-pointer flex items-center gap-1.5">
                <i class="fas fa-times"></i> <span>Tutup Tab</span>
            </button>
        </div>
    </header>

    <main id="docContainer" class="flex-1 p-6 sm:p-10 max-w-5xl w-full mx-auto">
        <div class="flex flex-col items-center justify-center py-24 text-slate-400">
            <i class="fas fa-circle-notch fa-spin text-4xl text-amber-500 mb-3"></i>
            <p class="text-sm font-bold text-slate-600">Memuat {$namaLengkap}...</p>
        </div>
    </main>

    <script>
        (async function() {
            const ext = {$extJson};
            const viewUrl = {$viewUrlJson};
            const downloadUrl = {$downloadUrlJson};
            const container = document.getElementById('docContainer');

            try {
                if (['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp'].includes(ext)) {
                    container.innerHTML = '<div class="bg-white border border-slate-200 shadow-sm rounded-2xl p-6 flex items-center justify-center min-h-[75vh]"><img src="' + viewUrl + '" alt="{$namaLengkap}" class="max-w-full max-h-[80vh] rounded-xl shadow-sm object-contain"></div>';
                } else if (ext === 'pdf') {
                    container.innerHTML = '<iframe src="' + viewUrl + '#toolbar=1" class="w-full h-[82vh] rounded-2xl border border-slate-200 bg-white shadow-sm" title="{$namaLengkap}"></iframe>';
                } else if (ext === 'docx') {
                    const res = await fetch(viewUrl, { credentials: 'same-origin' });
                    if (!res.ok) throw new Error('Gagal memuat file dokumen.');
                    const buf = await res.arrayBuffer();
                    const result = await mammoth.convertToHtml({ arrayBuffer: buf });
                    container.innerHTML = '<div class="bg-white border border-slate-200 shadow-sm rounded-2xl p-8 sm:p-12 min-h-[75vh]">' + (result.value || '<p class="text-slate-400 italic text-center">Dokumen kosong.</p>') + '</div>';
                } else if (['xlsx', 'xls', 'csv'].includes(ext)) {
                    const res = await fetch(viewUrl, { credentials: 'same-origin' });
                    if (!res.ok) throw new Error('Gagal memuat spreadsheet.');
                    const buf = await res.arrayBuffer();
                    const wb = XLSX.read(buf, { type: 'array' });
                    let html = '';
                    wb.SheetNames.forEach(name => {
                        html += '<div class="mb-6 bg-white p-4 rounded-2xl border border-slate-200 shadow-sm"><span class="inline-block px-3 py-1 rounded-lg bg-emerald-50 text-emerald-700 font-black text-xs mb-3">Sheet: ' + name + '</span><div class="overflow-x-auto">' + XLSX.utils.sheet_to_html(wb.Sheets[name]) + '</div></div>';
                    });
                    container.innerHTML = html;
                } else {
                    container.innerHTML = '<div class="bg-white rounded-2xl border border-slate-200 p-12 text-center"><p class="text-sm font-bold text-slate-700 mb-4">File format .' + ext.toUpperCase() + ' siap diunduh.</p><a href="' + downloadUrl + '" class="px-6 py-3 rounded-xl bg-emerald-600 text-white text-xs font-extrabold inline-flex items-center gap-2"><i class="fas fa-download"></i> Unduh {$namaLengkap}</a></div>';
                }
            } catch (e) {
                container.innerHTML = '<div class="bg-white rounded-2xl border border-rose-200 p-12 text-center"><p class="text-sm font-bold text-rose-600 mb-4">' + e.message + '</p><a href="' + downloadUrl + '" class="px-6 py-3 rounded-xl bg-emerald-600 text-white text-xs font-extrabold inline-flex items-center gap-2"><i class="fas fa-download"></i> Unduh {$namaLengkap}</a></div>';
            }
        })();
    </script>
</body>
</html>
HTML;

        return response($html);
    })->name('file.tab');

    Route::get('/file/lihat/{jenis}/{id}', function ($jenis, $id) {
        $item = $jenis === 'tugas'
            ? \App\Models\Tugas::withoutGlobalScopes()->findOrFail($id)
            : \App\Models\Materi::withoutGlobalScopes()->findOrFail($id);

        $rawPath = trim((string) ($jenis === 'tugas' ? $item->file_tugas : $item->file_path));
        if (filter_var($rawPath, FILTER_VALIDATE_URL)) {
            return redirect()->away($rawPath);
        }

        $trimmedPath = ltrim($rawPath, '/');
        $cleanPath = preg_replace('#^(public/|storage/)#', '', $trimmedPath);

        $candidates = array_filter([
            $cleanPath ? Storage::disk('public')->path($cleanPath) : null,
            $cleanPath ? public_path('storage/' . $cleanPath) : null,
            $trimmedPath ? public_path($trimmedPath) : null,
            $trimmedPath ? storage_path('app/' . $trimmedPath) : null,
        ]);

        $fullPath = null;
        foreach ($candidates as $candidate) {
            if (file_exists($candidate) && is_file($candidate)) {
                $fullPath = $candidate;
                break;
            }
        }

        abort_unless($fullPath, 404, 'File tidak ditemukan di server.');

        $ekstensi = pathinfo($fullPath, PATHINFO_EXTENSION);
        $judulBersih = preg_replace('/[\\\\\\/\\:\\*\\?\\"\\<\\>\\|]+/', '-', trim($item->judul ?: 'Dokumen'));
        $namaFileAsli = $judulBersih . ($ekstensi ? '.' . $ekstensi : '');
        $mimeType = mime_content_type($fullPath) ?: 'application/octet-stream';

        return response()->file($fullPath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . $namaFileAsli . '"; filename*=UTF-8\'\'' . rawurlencode($namaFileAsli),
        ]);
    })->name('file.lihat');

    Route::get('/file/unduh/{jenis}/{id}', function ($jenis, $id) {
        $item = $jenis === 'tugas'
            ? \App\Models\Tugas::withoutGlobalScopes()->findOrFail($id)
            : \App\Models\Materi::withoutGlobalScopes()->findOrFail($id);

        $rawPath = trim((string) ($jenis === 'tugas' ? $item->file_tugas : $item->file_path));
        if (filter_var($rawPath, FILTER_VALIDATE_URL)) {
            return redirect()->away($rawPath);
        }

        $trimmedPath = ltrim($rawPath, '/');
        $cleanPath = preg_replace('#^(public/|storage/)#', '', $trimmedPath);

        $candidates = array_filter([
            $cleanPath ? Storage::disk('public')->path($cleanPath) : null,
            $cleanPath ? public_path('storage/' . $cleanPath) : null,
            $trimmedPath ? public_path($trimmedPath) : null,
            $trimmedPath ? storage_path('app/' . $trimmedPath) : null,
        ]);

        $fullPath = null;
        foreach ($candidates as $candidate) {
            if (file_exists($candidate) && is_file($candidate)) {
                $fullPath = $candidate;
                break;
            }
        }

        abort_unless($fullPath, 404, 'File tidak ditemukan di server.');

        $ekstensi = pathinfo($fullPath, PATHINFO_EXTENSION);
        $judulBersih = preg_replace('/[\\\\\\/\\:\\*\\?\\"\\<\\>\\|]+/', '-', trim($item->judul ?: 'Dokumen'));
        $namaFileAsli = $judulBersih . ($ekstensi ? '.' . $ekstensi : '');

        return response()->download($fullPath, $namaFileAsli);
    })->name('file.unduh');
});


// =================================================================
// 9. RUTE LOGOUT
// =================================================================
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\GuruController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\OrtuController;
use App\Http\Controllers\PasswordResetController;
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
    return redirect()->route('login.admin');
})->name('login');


// =================================================================
// 2. RUTE HALAMAN LOGIN
// =================================================================
Route::get('/login-guru', function () { return view('auth.login-guru'); })->name('login.guru');
Route::get('/login-ortu', function () { return view('auth.login-ortu'); })->name('login.ortu');
Route::get('/login/admin', function () { return view('auth.login-admin'); })->name('login.admin');


// =================================================================
// 3. RUTE PROSES LOGIN
// =================================================================
Route::post('/login-guru', [AuthController::class, 'loginGuru'])->name('login.guru.submit');
Route::post('/login-ortu', [AuthController::class, 'loginOrtu'])->name('login.ortu.submit');
Route::post('/login/admin', [AuthController::class, 'loginAdmin'])->name('login.admin.submit');


// =================================================================
// 4. RUTE PORTAL ADMIN (DENGAN PROTEKSI AUTHENTICATION)
// =================================================================
Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {

    Route::get('/search', [AdminController::class, 'search'])->name('search');
    Route::get('/rapor', [AdminController::class, 'indexRapor'])->name('rapor.index');
    
    Route::get('/tahun-akademik', [DataMasterController::class, 'indexTahunAkademik'])->name('tahun-akademik');
    Route::post('/tahun-akademik', [DataMasterController::class, 'storeTahunAkademik'])->name('tahun-akademik.store');
    Route::put('/tahun-akademik/{id}/aktifkan', [DataMasterController::class, 'aktifkanTahunAkademik'])->name('tahun-akademik.aktifkan');
    Route::delete('/tahun-akademik/{id}', [DataMasterController::class, 'destroyTahunAkademik'])->name('tahun-akademik.destroy');

    Route::get('/mata-pelajaran', [DataMasterController::class, 'indexMapel'])->name('mapel');
    Route::post('/mata-pelajaran', [DataMasterController::class, 'storeMapel'])->name('mapel.store');
    Route::put('/mata-pelajaran/{id}', [DataMasterController::class, 'updateMapel'])->name('mapel.update');
    Route::delete('/mata-pelajaran/{id}', [DataMasterController::class, 'destroyMapel'])->name('mapel.destroy');
    
    Route::get('/dasbor', [AdminController::class, 'dashboard'])->name('dasbor');
    Route::get('/backup-database', [AdminController::class, 'backupDatabase'])->name('backup');

    Route::get('/pengaturan', [AdminController::class, 'pengaturan'])->name('pengaturan');
    Route::put('/pengaturan', [AdminController::class, 'updatePengaturan'])->name('pengaturan.update');

    Route::get('/data-guru', [AdminController::class, 'indexGuru'])->name('guru');
    Route::post('/data-guru', [AdminController::class, 'storeGuru'])->name('guru.store');
    Route::put('/data-guru/{id}', [AdminController::class, 'updateGuru'])->name('guru.update');
    Route::delete('/data-guru/{id}', [AdminController::class, 'destroyGuru'])->name('guru.destroy'); 
    Route::get('/data-guru/cetak', [AdminController::class, 'cetakGuru'])->name('guru.cetak'); 

    Route::get('/data-siswa', [AdminController::class, 'indexSiswa'])->name('siswa');
    Route::post('/data-siswa', [AdminController::class, 'storeSiswa'])->name('siswa.store');
    Route::put('/data-siswa/{id}', [AdminController::class, 'updateSiswa'])->name('siswa.update');
    Route::delete('/data-siswa/{id}', [AdminController::class, 'destroySiswa'])->name('siswa.destroy');
    Route::get('/data-siswa/cetak', [AdminController::class, 'cetakSiswa'])->name('siswa.cetak'); 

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
    Route::post('/rapor/kunci-semua', [AdminController::class, 'kunciSemuaNilai'])->name('rapor.kunci-semua');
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
// 7. RUTE PORTAL GURU (DENGAN PROTEKSI AUTHENTICATION)
// =================================================================
Route::middleware(['auth'])->prefix('guru')->name('guru.')->group(function () {
    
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

    Route::post('/materi-tugas/{jadwal_id}/simpan', [GuruController::class, 'simpanNilai'])->name('materi-tugas.simpan');
    Route::post('/materi-tugas/simpan-materi', [GuruController::class, 'storeMateriMulti'])->name('materi.store-multi');
    Route::post('/materi-tugas/simpan-tugas', [GuruController::class, 'storeTugasMulti'])->name('tugas.store-multi');

    Route::post('/guru/materi-tugas/{id}/simpan', [App\Http\Controllers\GuruController::class, 'simpanNilai'])->name('guru.materi-tugas.simpan');
    
    Route::get('/jadwal/{id}/materi-tugas', function ($id) {
        return redirect()->route('guru.materi-tugas', ['jadwal_id' => $id]);
    });

    // Halaman Pemeriksaan & Penilaian Tugas Siswa
    Route::get('/pengumpulan-tugas', function () {
        if (!\Illuminate\Support\Facades\Schema::hasTable('pengumpulan_tugas')) {
            \Illuminate\Support\Facades\Schema::create('pengumpulan_tugas', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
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
                $table->text('catatan_guru')->nullable();
                $table->string('status')->default('dikumpulkan');
                $table->timestamp('dinilai_at')->nullable();
                $table->timestamps();
            });
        }
        return view('guru.pengumpulan-tugas');
    })->name('pengumpulan-tugas');

    // Simpan Nilai Tugas dari Guru + Sinkron Otomatis ke Buku Nilai
    Route::post('/pengumpulan-tugas/{id}/nilai', function (\Illuminate\Http\Request $request, $id) {
        $request->validate([
            'nilai'        => 'required|numeric|min:0|max:100',
            'catatan_guru' => 'nullable|string|max:1000',
        ]);

        $pengumpulan = \App\Models\PengumpulanTugas::findOrFail($id);
        $pengumpulan->update([
            'nilai'        => $request->nilai,
            'catatan_guru' => $request->catatan_guru,
            'status'       => 'dinilai',
            'dinilai_at'   => now(),
        ]);

        $nilaiTable = class_exists(\App\Models\Nilai::class)
            ? (new \App\Models\Nilai)->getTable()
            : (\Illuminate\Support\Facades\Schema::hasTable('nilais') ? 'nilais' : (\Illuminate\Support\Facades\Schema::hasTable('nilai') ? 'nilai' : null));

        if ($nilaiTable && \Illuminate\Support\Facades\Schema::hasTable($nilaiTable) && $pengumpulan->jadwal_id) {
            $jadwal = \App\Models\Jadwal::find($pengumpulan->jadwal_id);
            $rataTugas = \App\Models\PengumpulanTugas::where('jadwal_id', $pengumpulan->jadwal_id)
                ->where(function ($q) use ($pengumpulan) {
                    if ($pengumpulan->siswa_id) $q->orWhere('siswa_id', $pengumpulan->siswa_id);
                    if ($pengumpulan->user_id) $q->orWhere('user_id', $pengumpulan->user_id);
                })
                ->whereNotNull('nilai')
                ->avg('nilai');

            if ($rataTugas !== null) {
                $rataBulat = round((float) $rataTugas, 1);
                $existing = \Illuminate\Support\Facades\DB::table($nilaiTable)
                    ->where(function ($q) use ($nilaiTable, $pengumpulan) {
                        if (\Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'siswa_id') && $pengumpulan->siswa_id) {
                            $q->where('siswa_id', $pengumpulan->siswa_id);
                        } elseif (\Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'user_id') && $pengumpulan->user_id) {
                            $q->where('user_id', $pengumpulan->user_id);
                        }
                    })
                    ->where(function ($q) use ($nilaiTable, $pengumpulan, $jadwal) {
                        if (\Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'jadwal_id')) {
                            $q->orWhere('jadwal_id', $pengumpulan->jadwal_id);
                        }
                        if ($jadwal && $jadwal->mapel_id && \Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'mapel_id')) {
                            $q->orWhere('mapel_id', $jadwal->mapel_id);
                        }
                    })
                    ->first();

                $colTugas = \Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'nilai_tugas')
                    ? 'nilai_tugas'
                    : (\Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'tugas') ? 'tugas' : null);

                if ($existing && $colTugas) {
                    $updateData = [$colTugas => $rataBulat];
                    if (\Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'updated_at')) {
                        $updateData['updated_at'] = now();
                    }
                    \Illuminate\Support\Facades\DB::table($nilaiTable)->where('id', $existing->id)->update($updateData);
                } elseif (!$existing && $colTugas && $pengumpulan->siswa_id) {
                    $insertData = [
                        'siswa_id' => $pengumpulan->siswa_id,
                        $colTugas  => $rataBulat,
                    ];
                    if (\Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'jadwal_id')) {
                        $insertData['jadwal_id'] = $pengumpulan->jadwal_id;
                    }
                    if ($jadwal && $jadwal->mapel_id && \Illuminate\Support\Facades\Schema::hasColumn($nilaiTable, 'mapel_id')) {
                        $insertData['mapel_id'] = $jadwal->mapel_id;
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

        return back()->with('success', 'Nilai tugas untuk ' . ($pengumpulan->nama_siswa ?? 'siswa') . ' berhasil disimpan!');
    })->name('pengumpulan-tugas.nilai');

    // Pratinjau / Unduh File Hasil Tugas Siswa di Halaman Guru
    Route::get('/pengumpulan-tugas/file/{id}', function ($id) {
        $item = \App\Models\PengumpulanTugas::findOrFail($id);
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

    // Hapus Kiriman Tugas Siswa oleh Guru
    Route::delete('/pengumpulan-tugas/{id}/hapus', function ($id) {
        $kiriman = \App\Models\PengumpulanTugas::findOrFail($id);
        
        // Hapus file fisik dari storage jika ada
        $cleanPath = preg_replace('#^(public/|storage/)#', '', ltrim((string) $kiriman->file_path, '/'));
        if ($cleanPath && Storage::disk('public')->exists($cleanPath)) {
            Storage::disk('public')->delete($cleanPath);
        }

        $namaSiswa = $kiriman->nama_siswa ?? 'Siswa';
        $judulTugas = $kiriman->judul_tugas ?? 'Tugas';
        
        $kiriman->delete();

        return back()->with('success', 'Kiriman "' . $judulTugas . '" dari ' . $namaSiswa . ' berhasil dihapus.');
    })->name('pengumpulan-tugas.hapus');

});


// =================================================================
// 8. RUTE PORTAL ORTU / SISWA (DENGAN PROTEKSI AUTHENTICATION)
// =================================================================
Route::get('/ortu/dasbor-alias', function() {
    return redirect()->route('ortu.dasbor');
})->middleware(['auth'])->name('dasbor.ortu');

Route::middleware(['auth'])->prefix('ortu')->name('ortu.')->group(function () {
    Route::get('/dasbor', function () { return view('ortu.dasbor-ortu'); })->name('dasbor');
    Route::get('/jadwal', function () { return view('ortu.jadwal'); })->name('jadwal');
    Route::get('/materi-tugas', function () { return view('ortu.materi-tugas'); })->name('materi-tugas');
    Route::get('/kehadiran', function () { return view('ortu.kehadiran'); })->name('kehadiran');
    Route::get('/tugas', function () { return view('ortu.tugas'); })->name('tugas');
    Route::get('/rapor', function () { return view('ortu.rapor'); })->name('rapor');
    Route::get('/nilai', function () { return view('ortu.nilai'); })->name('nilai');
    Route::get('/pengaturan', function () { return view('ortu.pengaturan'); })->name('pengaturan');
    Route::put('/pengaturan', [OrtuController::class, 'updatePengaturan'])->name('pengaturan.update');

    // Proses Upload / Pengumpulan Tugas Siswa (Foto / Dokumen)
    Route::post('/tugas/kumpul', function (\Illuminate\Http\Request $request) {
        if (!\Illuminate\Support\Facades\Schema::hasTable('pengumpulan_tugas')) {
            \Illuminate\Support\Facades\Schema::create('pengumpulan_tugas', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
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
                $table->text('catatan_guru')->nullable();
                $table->string('status')->default('dikumpulkan');
                $table->timestamp('dinilai_at')->nullable();
                $table->timestamps();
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
        $siswaId = $user->siswa_id ?? $user->id;
        if (class_exists(\App\Models\Siswa::class) && \Illuminate\Support\Facades\Schema::hasTable('siswas')) {
            $siswaModel = \App\Models\Siswa::where('user_id', $user->id)
                ->orWhere('nama', $user->name)
                ->first();
            if ($siswaModel) {
                $siswaId = $siswaModel->id;
            }
        }

        $file = $request->file('file_jawaban');
        $namaAsli = $file->getClientOriginalName();
        $path = $file->store('pengumpulan_tugas', 'public');

        $tugasObj = $request->tugas_id ? \App\Models\Tugas::find($request->tugas_id) : null;
        $judulTugas = $request->judul_tugas ?: ($tugasObj->judul ?? 'Tugas Mata Pelajaran');

        $existingQuery = \App\Models\PengumpulanTugas::where('user_id', $user->id)
            ->where('jadwal_id', $request->jadwal_id);

        if ($request->tugas_id) {
            $existingQuery->where('tugas_id', $request->tugas_id);
        } else {
            $existingQuery->whereNull('tugas_id')->where('judul_tugas', $judulTugas);
        }

        $existing = $existingQuery->first();

        if ($existing) {
            if ($existing->file_path && Storage::disk('public')->exists($existing->file_path)) {
                Storage::disk('public')->delete($existing->file_path);
            }
            $existing->update([
                'siswa_id'       => $siswaId,
                'nama_siswa'     => $user->name,
                'kelas_siswa'    => $user->kelas ?? '6A',
                'judul_tugas'    => $judulTugas,
                'file_path'      => $path,
                'nama_file_asli' => $namaAsli,
                'catatan_siswa'  => $request->catatan_siswa,
                'status'         => 'dikumpulkan',
            ]);
        } else {
            \App\Models\PengumpulanTugas::create([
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
                'status'         => 'dikumpulkan',
            ]);
        }

        return back()->with('success', 'Tugas "' . $judulTugas . '" berhasil dikirim ke guru!');
    })->name('tugas.kumpul');

    // Pratinjau File Jawaban Tugas yang Sudah Dikumpulkan Siswa
    Route::get('/tugas/jawaban/{id}', function ($id) {
        $item = \App\Models\PengumpulanTugas::where('id', $id)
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
            ? \App\Models\Tugas::findOrFail($id)
            : \App\Models\Materi::findOrFail($id);

        $rawPath = trim((string) ($jenis === 'tugas' ? $item->file_tugas : $item->file_path));
        if (filter_var($rawPath, FILTER_VALIDATE_URL)) {
            return redirect()->away($rawPath);
        }

        $ekstensi = strtolower(pathinfo($rawPath, PATHINFO_EXTENSION));
        $judul = trim($item->judul ?: 'Dokumen');
        $viewUrl = route('ortu.file.lihat', ['jenis' => $jenis, 'id' => $id]);
        $downloadUrl = route('ortu.file.unduh', ['jenis' => $jenis, 'id' => $id]);

        $namaLengkap = $ekstensi ? $judul . '.' . $ekstensi : $judul;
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
            const ext = "{$ekstensi}";
            const viewUrl = "{$viewUrl}";
            const downloadUrl = "{$downloadUrl}";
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
            ? \App\Models\Tugas::findOrFail($id)
            : \App\Models\Materi::findOrFail($id);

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
            ? \App\Models\Tugas::findOrFail($id)
            : \App\Models\Materi::findOrFail($id);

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
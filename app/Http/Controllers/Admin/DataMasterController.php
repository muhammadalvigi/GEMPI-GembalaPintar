<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MataPelajaran;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DataMasterController extends Controller
{
    /**
     * Sinkronisasi status sistem saat Tahun Akademik aktif berubah:
     * 1) Bersihkan cache TahunAjaran aktif agar semua Global Scope langsung berpindah periode
     * 2) Kunci otomatis arsip rapor (status_rapor) pada semester/tahun ajaran lain
     * 3) Pastikan seluruh siswa aktif memiliki catatan awal di riwayat_kelas pada tahun ajaran aktif
     */
    private function syncPeriodeAktif(int $activeTaId): void
    {
        if (method_exists(TahunAjaran::class, 'clearCache')) {
            TahunAjaran::clearCache();
        }

        if (Schema::hasTable('status_rapor') && Schema::hasColumn('status_rapor', 'tahun_ajaran_id')) {
            $updateStatus = ['is_locked' => true];
            if (Schema::hasColumn('status_rapor', 'updated_at')) {
                $updateStatus['updated_at'] = now();
            }

            DB::table('status_rapor')
                ->where('tahun_ajaran_id', '!=', $activeTaId)
                ->update($updateStatus);
        }

        $userTable = Schema::hasTable('user') ? 'user' : 'users';
        if (Schema::hasTable('riwayat_kelas') && Schema::hasTable($userTable)) {
            $qSiswa = DB::table($userTable)->where('role', 'ortu');
            if (Schema::hasColumn($userTable, 'status_siswa')) {
                $qSiswa->where(function ($q) {
                    $q->whereNull('status_siswa')
                        ->orWhere('status_siswa', '!=', 'alumni');
                });
            }

            $kelasMap = [];
            if (Schema::hasTable('kelas')) {
                foreach (DB::table('kelas')->get() as $kRow) {
                    $kNorm = trim((string) preg_replace('/^kelas\s*/i', '', trim((string) $kRow->nama_kelas)));
                    if ($kNorm !== '') {
                        $kelasMap[$kNorm] = $kRow->id;
                    }
                }
            }

            $riwayatCols = Schema::getColumnListing('riwayat_kelas');

            foreach ($qSiswa->get() as $siswa) {
                $exists = DB::table('riwayat_kelas')
                    ->where('user_id', $siswa->id)
                    ->where('tahun_ajaran_id', $activeTaId)
                    ->exists();

                if (!$exists) {
                    $namaKelas = trim((string) preg_replace('/^kelas\s*/i', '', (string) ($siswa->kelas ?? '1'))) ?: '1';
                    $payload = [
                        'user_id'         => $siswa->id,
                        'tahun_ajaran_id' => $activeTaId,
                        'nama_kelas'      => $namaKelas,
                        'status'          => 'aktif',
                    ];

                    if (in_array('kelas_id', $riwayatCols, true)) {
                        $payload['kelas_id'] = $kelasMap[$namaKelas] ?? null;
                    }
                    if (in_array('created_at', $riwayatCols, true)) {
                        $payload['created_at'] = now();
                    }
                    if (in_array('updated_at', $riwayatCols, true)) {
                        $payload['updated_at'] = now();
                    }

                    DB::table('riwayat_kelas')->insert($payload);
                }
            }
        }
    }

    /**
     * Cari tahun ajaran sumber yang memiliki jadwal untuk disalin saat periode aktif masih kosong jadwalnya
     */
    private function resolveSumberSalinJadwal(?TahunAjaran $taAktif): ?TahunAjaran
    {
        if (!$taAktif || !Schema::hasTable('jadwal') || !Schema::hasColumn('jadwal', 'tahun_ajaran_id')) {
            return null;
        }

        $jumlahJadwalAktif = DB::table('jadwal')
            ->where('tahun_ajaran_id', $taAktif->id)
            ->count();

        if ($jumlahJadwalAktif > 0) {
            return null;
        }

        // Prioritas 1: Jika aktif Genap, cari Ganjil pada tahun ajaran yang sama
        if (mb_strtolower(trim((string) $taAktif->semester)) === 'genap') {
            $ganjilSamaTahun = TahunAjaran::whereRaw('LOWER(TRIM(nama_tahun)) = ?', [mb_strtolower(trim((string) $taAktif->nama_tahun))])
                ->whereRaw('LOWER(TRIM(semester)) = ?', ['ganjil'])
                ->first();

            if ($ganjilSamaTahun && DB::table('jadwal')->where('tahun_ajaran_id', $ganjilSamaTahun->id)->exists()) {
                return $ganjilSamaTahun;
            }
        }

        // Prioritas 2: Periode sebelumnya manapun yang sudah memiliki jadwal
        $kandidatList = TahunAjaran::where('id', '!=', $taAktif->id)
            ->orderByDesc('nama_tahun')
            ->orderByRaw("CASE WHEN LOWER(TRIM(semester)) = 'genap' THEN 1 ELSE 2 END ASC")
            ->get();

        foreach ($kandidatList as $kandidat) {
            if (DB::table('jadwal')->where('tahun_ajaran_id', $kandidat->id)->exists()) {
                return $kandidat;
            }
        }

        return null;
    }

    // =================================================================
    // 1. MANAJEMEN TAHUN AJARAN & SEMESTER
    // =================================================================

    public function indexTahunAkademik()
    {
        $tahunList = TahunAjaran::orderByDesc('is_active')
            ->orderByDesc('nama_tahun')
            ->orderByRaw("CASE WHEN LOWER(TRIM(semester)) = 'ganjil' THEN 1 ELSE 2 END ASC")
            ->get();

        // Alias agar kompatibel dengan blade yang memakai $tahunAkademik maupun $tahunList
        $tahunAkademik = $tahunList;

        $taAktif = method_exists(TahunAjaran::class, 'aktif')
            ? TahunAjaran::aktif()
            : (TahunAjaran::where('is_active', true)->first() ?? TahunAjaran::first());

        $tahunGanjilAsal   = $this->resolveSumberSalinJadwal($taAktif);
        $canCopyFromGanjil = $tahunGanjilAsal !== null;

        return view('admin.datamaster.tahun-akademik', compact(
            'tahunList',
            'tahunAkademik',
            'taAktif',
            'canCopyFromGanjil',
            'tahunGanjilAsal'
        ));
    }

    public function storeTahunAkademik(Request $request)
    {
        $request->validate([
            'nama_tahun' => 'required|string|max:50',
            'semester'   => 'required|in:Ganjil,Genap',
        ], [
            'nama_tahun.required' => 'Tahun ajaran wajib diisi.',
            'semester.required'   => 'Semester wajib dipilih.',
            'semester.in'         => 'Semester harus Ganjil atau Genap.',
        ]);

        $namaTahun = trim($request->nama_tahun);
        $semester  = $request->semester;
        $isActive  = $request->boolean('is_active');

        $sudahAda = TahunAjaran::whereRaw('LOWER(TRIM(nama_tahun)) = ?', [mb_strtolower($namaTahun)])
            ->whereRaw('LOWER(TRIM(semester)) = ?', [mb_strtolower($semester)])
            ->exists();

        if ($sudahAda) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['nama_tahun' => "Tahun Ajaran {$namaTahun} Semester {$semester} sudah terdaftar."]);
        }

        $createdTa = null;

        DB::transaction(function () use ($namaTahun, $semester, &$isActive, &$createdTa) {
            if (TahunAjaran::count() === 0) {
                $isActive = true;
            }

            if ($isActive) {
                TahunAjaran::query()->update(['is_active' => false]);
            }

            $createdTa = TahunAjaran::create([
                'nama_tahun' => $namaTahun,
                'semester'   => $semester,
                'is_active'  => $isActive,
            ]);
        });

        if ($createdTa && $isActive) {
            $this->syncPeriodeAktif((int) $createdTa->id);
        } elseif (method_exists(TahunAjaran::class, 'clearCache')) {
            TahunAjaran::clearCache();
        }

        $pesan = $isActive
            ? "Tahun Ajaran {$namaTahun} Semester {$semester} berhasil ditambahkan dan langsung diaktifkan untuk seluruh sistem!"
            : "Tahun Ajaran {$namaTahun} Semester {$semester} berhasil ditambahkan!";

        return redirect()->route('admin.tahun-akademik')->with('success', $pesan);
    }

    public function updateTahunAkademik(Request $request, $id)
    {
        $target = TahunAjaran::findOrFail($id);

        $request->validate([
            'nama_tahun' => 'required|string|max:50',
            'semester'   => 'required|in:Ganjil,Genap',
        ], [
            'nama_tahun.required' => 'Tahun ajaran wajib diisi.',
            'semester.required'   => 'Semester wajib dipilih.',
            'semester.in'         => 'Semester harus Ganjil atau Genap.',
        ]);

        $namaTahun = trim($request->nama_tahun);
        $semester  = $request->semester;
        $isActive  = $request->has('is_active')
            ? $request->boolean('is_active')
            : (bool) $target->is_active;

        $duplikat = TahunAjaran::whereRaw('LOWER(TRIM(nama_tahun)) = ?', [mb_strtolower($namaTahun)])
            ->whereRaw('LOWER(TRIM(semester)) = ?', [mb_strtolower($semester)])
            ->where('id', '!=', $target->id)
            ->exists();

        if ($duplikat) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['nama_tahun' => "Tahun Ajaran {$namaTahun} Semester {$semester} sudah terdaftar."]);
        }

        if ((bool) $target->is_active && !$isActive) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['error' => 'Tahun Ajaran yang sedang aktif tidak bisa dinonaktifkan langsung. Aktifkan Tahun Ajaran lain terlebih dahulu.']);
        }

        DB::transaction(function () use ($target, $namaTahun, $semester, $isActive) {
            if ($isActive) {
                TahunAjaran::where('id', '!=', $target->id)->update(['is_active' => false]);
            }

            $target->update([
                'nama_tahun' => $namaTahun,
                'semester'   => $semester,
                'is_active'  => $isActive,
            ]);
        });

        if ($isActive) {
            $this->syncPeriodeAktif((int) $target->id);
        } elseif (method_exists(TahunAjaran::class, 'clearCache')) {
            TahunAjaran::clearCache();
        }

        return redirect()->route('admin.tahun-akademik')
            ->with('success', "Data Tahun Ajaran {$namaTahun} Semester {$semester} berhasil diperbarui!");
    }

    public function aktifkanTahunAkademik($id)
    {
        $target = TahunAjaran::findOrFail($id);

        DB::transaction(function () use ($target) {
            TahunAjaran::query()->update(['is_active' => false]);
            $target->update(['is_active' => true]);
        });

        $this->syncPeriodeAktif((int) $target->id);

        return redirect()->route('admin.tahun-akademik')
            ->with('success', "Tahun Ajaran {$target->nama_tahun} Semester {$target->semester} berhasil diaktifkan! Seluruh jadwal, absensi, materi, tugas, dan penilaian kini mengikuti periode ini.");
    }

    public function copyFromGanjil()
    {
        $taAktif = method_exists(TahunAjaran::class, 'aktif')
            ? TahunAjaran::aktif()
            : TahunAjaran::where('is_active', true)->first();

        if (!$taAktif) {
            return redirect()->back()
                ->withErrors(['error' => 'Tidak ada Tahun Ajaran aktif yang ditemukan.']);
        }

        if (!Schema::hasTable('jadwal') || !Schema::hasColumn('jadwal', 'tahun_ajaran_id')) {
            return redirect()->back()
                ->withErrors(['error' => 'Tabel jadwal belum memiliki kolom tahun_ajaran_id.']);
        }

        $taSumber = $this->resolveSumberSalinJadwal($taAktif);
        if (!$taSumber) {
            return redirect()->back()
                ->withErrors(['error' => 'Tidak ada jadwal sumber yang dapat disalin atau tahun ajaran aktif sudah memiliki jadwal.']);
        }

        $jadwalSumber = DB::table('jadwal')
            ->where('tahun_ajaran_id', $taSumber->id)
            ->get();

        DB::transaction(function () use ($jadwalSumber, $taAktif) {
            $columns = Schema::getColumnListing('jadwal');

            foreach ($jadwalSumber as $item) {
                $row = (array) $item;
                unset($row['id']);
                $row['tahun_ajaran_id'] = $taAktif->id;

                if (in_array('created_at', $columns, true)) {
                    $row['created_at'] = now();
                }
                if (in_array('updated_at', $columns, true)) {
                    $row['updated_at'] = now();
                }

                DB::table('jadwal')->insert($row);
            }
        });

        return redirect()->route('admin.tahun-akademik')
            ->with('success', $jadwalSumber->count() . " jadwal berhasil disalin dari TA {$taSumber->nama_tahun} ({$taSumber->semester}) ke TA {$taAktif->nama_tahun} ({$taAktif->semester})!");
    }

    public function destroyTahunAkademik($id)
    {
        $target = TahunAjaran::findOrFail($id);

        if ((bool) $target->is_active) {
            return redirect()->back()
                ->withErrors(['error' => 'Tahun Ajaran yang sedang aktif tidak dapat dihapus!']);
        }

        // Lindungi periode yang sudah memiliki arsip data akademik atau riwayat kelas
        $transaksiTables = [
            'jadwal',
            'absensi',
            'materi',
            'tugas',
            'nilai_rapor',
            'nilais',
            'penilaian_k13',
            'penilaians',
            'status_rapor',
            'riwayat_kelas',
        ];
        foreach ($transaksiTables as $tbl) {
            if (Schema::hasTable($tbl) && Schema::hasColumn($tbl, 'tahun_ajaran_id')) {
                $adaData = DB::table($tbl)->where('tahun_ajaran_id', $target->id)->exists();
                if ($adaData) {
                    return redirect()->back()
                        ->withErrors(['error' => "Tahun Ajaran {$target->nama_tahun} ({$target->semester}) tidak dapat dihapus karena sudah memiliki riwayat data akademik ({$tbl}) yang tersimpan sebagai arsip."]);
                }
            }
        }

        $target->delete();

        if (method_exists(TahunAjaran::class, 'clearCache')) {
            TahunAjaran::clearCache();
        }

        return redirect()->route('admin.tahun-akademik')
            ->with('success', 'Data Tahun Ajaran berhasil dihapus.');
    }

    // =================================================================
    // 2. MANAJEMEN MATA PELAJARAN (SINKRON DENGAN DATA GURU)
    // =================================================================

    public function indexMapel()
    {
        if (method_exists(MataPelajaran::class, 'syncFromGurus')) {
            MataPelajaran::syncFromGurus();
        }

        $mapelList = MataPelajaran::orderBy('nama_mapel', 'asc')->get();
        $gurus = User::where('role', 'guru')->get()->reject(function ($g) {
            return preg_match('/tata usaha|kebersihan|keamanan|satpam|penjaga|operator|staf|staff|karyawan/i', (string) ($g->jabatan ?? ''));
        });

        foreach ($mapelList as $m) {
            if (method_exists($m, 'getConnectedGurus')) {
                $connected = $m->getConnectedGurus($gurus);
                $m->connected_gurus   = $connected;
                $m->connected_guru_id = $connected->first()->id ?? null;
                $m->nama_guru         = $connected->pluck('name')->implode(', ') ?: null;
            }
        }

        $mapel  = $mapelList;
        $mapels = $mapelList;

        return view('admin.datamaster.mapel', compact('mapelList', 'mapel', 'mapels', 'gurus'));
    }

    public function storeMapel(Request $request)
    {
        $request->validate([
            'kode_mapel' => 'nullable|string|max:30',
            'nama_mapel' => 'required|string|max:150',
            'kkm'        => 'nullable|numeric|min:0|max:100',
        ]);

        $namaMapel = trim((string) $request->nama_mapel);

        $duplikat = MataPelajaran::whereRaw('LOWER(TRIM(nama_mapel)) = ?', [mb_strtolower($namaMapel)])->exists();
        if ($duplikat) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['nama_mapel' => "Mata pelajaran \"{$namaMapel}\" sudah terdaftar."]);
        }

        $data = [
            'nama_mapel' => $namaMapel,
        ];

        if (Schema::hasColumn('mata_pelajaran', 'kode_mapel')) {
            $data['kode_mapel'] = strtoupper(trim((string) $request->kode_mapel)) ?: null;
        }
        if (Schema::hasColumn('mata_pelajaran', 'kkm')) {
            $data['kkm'] = $request->kkm ?? 75;
        }
        if (Schema::hasColumn('mata_pelajaran', 'kelompok')) {
            $data['kelompok'] = $request->kelompok ?? null;
        }

        MataPelajaran::create($data);

        return redirect()->route('admin.mapel')
            ->with('success', 'Mata pelajaran berhasil ditambahkan!');
    }

    public function updateMapel(Request $request, $id)
    {
        $request->validate([
            'kode_mapel' => 'nullable|string|max:30',
            'nama_mapel' => 'required|string|max:150',
            'kkm'        => 'nullable|numeric|min:0|max:100',
        ]);

        $mapel    = MataPelajaran::findOrFail($id);
        $namaLama = trim((string) $mapel->nama_mapel);
        $namaBaru = trim((string) $request->nama_mapel);

        $duplikat = MataPelajaran::whereRaw('LOWER(TRIM(nama_mapel)) = ?', [mb_strtolower($namaBaru)])
            ->where('id', '!=', $mapel->id)
            ->exists();
        if ($duplikat) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['nama_mapel' => "Mata pelajaran \"{$namaBaru}\" sudah digunakan."]);
        }

        $data = [
            'nama_mapel' => $namaBaru,
        ];

        if (Schema::hasColumn('mata_pelajaran', 'kode_mapel')) {
            $data['kode_mapel'] = strtoupper(trim((string) $request->kode_mapel)) ?: null;
        }
        if (Schema::hasColumn('mata_pelajaran', 'kkm')) {
            $data['kkm'] = $request->kkm ?? $mapel->kkm;
        }
        if (Schema::hasColumn('mata_pelajaran', 'kelompok') && $request->has('kelompok')) {
            $data['kelompok'] = $request->kelompok;
        }

        $mapel->update($data);

        if (mb_strtolower($namaLama) !== mb_strtolower($namaBaru)) {
            $gurus = User::where('role', 'guru')->get();
            foreach ($gurus as $guru) {
                $listMapel = array_values(array_filter(array_map('trim', explode(',', (string) $guru->mata_pelajaran))));
                $changed   = false;
                $seen      = [];
                $finalList = [];

                foreach ($listMapel as $item) {
                    $newItem = mb_strtolower($item) === mb_strtolower($namaLama) ? $namaBaru : $item;
                    if ($newItem !== $item) {
                        $changed = true;
                    }
                    $key = mb_strtolower($newItem);
                    if (!isset($seen[$key])) {
                        $seen[$key]  = true;
                        $finalList[] = $newItem;
                    }
                }

                if ($changed) {
                    $guru->update([
                        'mata_pelajaran' => count($finalList) > 0 ? implode(', ', $finalList) : null,
                    ]);
                }
            }
        }

        return redirect()->route('admin.mapel')
            ->with('success', 'Data mata pelajaran berhasil diperbarui!');
    }

    public function destroyMapel($id)
    {
        $mapel     = MataPelajaran::findOrFail($id);
        $namaMapel = trim((string) $mapel->nama_mapel);

        if (Schema::hasTable('jadwal')) {
            $masihDipakai = false;
            if (Schema::hasColumn('jadwal', 'mapel_id')) {
                $masihDipakai = DB::table('jadwal')->where('mapel_id', $mapel->id)->exists();
            } elseif (Schema::hasColumn('jadwal', 'mata_pelajaran')) {
                $masihDipakai = DB::table('jadwal')
                    ->whereRaw('LOWER(TRIM(mata_pelajaran)) = ?', [mb_strtolower($namaMapel)])
                    ->exists();
            }

            if ($masihDipakai) {
                return redirect()->back()
                    ->withErrors(['error' => "Mata pelajaran \"{$namaMapel}\" tidak dapat dihapus karena masih digunakan di data jadwal pelajaran."]);
            }
        }

        $gurus = User::where('role', 'guru')->get();
        foreach ($gurus as $guru) {
            $listMapel = array_values(array_filter(array_map('trim', explode(',', (string) $guru->mata_pelajaran))));
            $filteredList = array_values(array_filter(
                $listMapel,
                fn ($item) => mb_strtolower($item) !== mb_strtolower($namaMapel)
            ));
            if (count($listMapel) !== count($filteredList)) {
                $guru->update([
                    'mata_pelajaran' => count($filteredList) > 0 ? implode(', ', $filteredList) : null,
                ]);
            }
        }

        $mapel->delete();

        return redirect()->route('admin.mapel')
            ->with('success', 'Mata pelajaran berhasil dihapus.');
    }
}
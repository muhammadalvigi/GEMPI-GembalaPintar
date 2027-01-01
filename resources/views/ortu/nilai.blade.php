@extends('layouts.ortu')

@section('title', 'Buku Nilai & E-Rapor')

@section('content')
<style>
    @keyframes fadeInUp {
        0% { opacity: 0; transform: translateY(16px); }
        100% { opacity: 1; transform: translateY(0); }
    }
    .animate-fade-in-up {
        opacity: 0;
        animation: fadeInUp 0.5s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    @media print {
        @page {
            size: A4 portrait;
            margin: 10mm 14mm;
        }
        html, body {
            background: #ffffff !important;
            color: #000000 !important;
            margin: 0 !important;
            padding: 0 !important;
            font-family: 'Times New Roman', Times, serif !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        aside, nav, header, footer, .no-print {
            display: none !important;
        }
        main, .main-content, #app {
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
        }
        #dokumenCetakResmi {
            display: block !important;
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        tr, .avoid-break {
            break-inside: avoid;
            page-break-inside: avoid;
        }
    }
</style>

@php
    \Carbon\Carbon::setLocale('id');

    // Helper normalisasi nama kelas ('Kelas 1' -> '1', '1A' -> '1a')
    $normalizeKelas = function ($val) {
        return mb_strtolower(trim(preg_replace('/^kelas\s*/i', '', trim((string) $val))));
    };

    $userLogin  = auth()->user();
    $siswaAktif = $siswa ?? $userLogin;
    $namaSiswa  = !empty($siswaAktif->anak_name)
        ? $siswaAktif->anak_name
        : ($siswaAktif->name ?? ($userLogin->name ?? 'Siswa'));
    $kelasSiswa = $siswaAktif->kelas ?? ($userLogin->kelas ?? '1');
    $kelasSiswaClean = $normalizeKelas($kelasSiswa);

    // =========================================================================
    // 1. RESOLUSI LENGKAP DATA SISWA & NIS/NISN (DARI USERS & SISWAS)
    // =========================================================================
    $userSiswaDb = null;
    if ($siswaAktif) {
        $userSiswaDb = \App\Models\User::where('id', $siswaAktif->user_id ?? $siswaAktif->id ?? 0)->first()
            ?? \App\Models\User::whereRaw('LOWER(TRIM(name)) = ?', [strtolower(trim((string) ($siswaAktif->name ?? $namaSiswa)))])
                ->whereIn('role', ['siswa', 'ortu'])
                ->first();
    }

    $siswaTableId = !empty($siswaAktif->siswa_id)
        ? (int) $siswaAktif->siswa_id
        : (!empty($userSiswaDb->siswa_id) ? (int) $userSiswaDb->siswa_id : (!empty($userLogin->siswa_id) ? (int) $userLogin->siswa_id : null));

    $hasSiswaTable = false;
    $siswaModel = null;
    if (class_exists(\App\Models\Siswa::class)) {
        $siswaTableName = (new \App\Models\Siswa)->getTable();
        if (\Illuminate\Support\Facades\Schema::hasTable($siswaTableName)) {
            $hasSiswaTable = true;
            $siswaModel = \App\Models\Siswa::where(function ($q) use ($userLogin, $userSiswaDb, $siswaTableId, $namaSiswa, $siswaTableName) {
                $targetUid = $userSiswaDb->id ?? $userLogin->id ?? 0;
                if (\Illuminate\Support\Facades\Schema::hasColumn($siswaTableName, 'user_id') && $targetUid) {
                    $q->orWhere('user_id', $targetUid);
                }
                if ($siswaTableId) {
                    $q->orWhere('id', $siswaTableId);
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn($siswaTableName, 'nama')) {
                    $q->orWhereRaw('LOWER(TRIM(nama)) = ?', [strtolower(trim((string) $namaSiswa))]);
                } elseif (\Illuminate\Support\Facades\Schema::hasColumn($siswaTableName, 'name')) {
                    $q->orWhereRaw('LOWER(TRIM(name)) = ?', [strtolower(trim((string) $namaSiswa))]);
                }
            })->first();

            if ($siswaModel && !$siswaTableId) {
                $siswaTableId = (int) $siswaModel->id;
            }
        }
    }

    // Ambil NIS/NISN dari semua kemungkinan kolom yang terisi
    $nisnSiswa = collect([
        $siswaModel->nisn ?? null,
        $siswaModel->nis ?? null,
        $siswaModel->nomor_induk ?? null,
        $siswaAktif->nisn ?? null,
        $siswaAktif->nis ?? null,
        $siswaAktif->nomor_induk ?? null,
        $siswaAktif->username ?? null,
        $userSiswaDb->nisn ?? null,
        $userSiswaDb->nis ?? null,
        $userSiswaDb->nomor_induk ?? null,
        $userSiswaDb->username ?? null,
        $userLogin->nisn ?? null,
        $userLogin->nis ?? null,
        $userLogin->nomor_induk ?? null,
        $userLogin->username ?? null,
    ])->first(function ($v) {
        $val = trim((string) $v);
        return $val !== '' && $val !== '-' && $val !== '0' && strtolower($val) !== 'null';
    }) ?? '-';

    $targetUserId = (int) ($userSiswaDb->id ?? $siswaAktif->id ?? $userLogin->id ?? 0);

    $possibleUserIds = array_values(array_unique(array_filter(array_map('intval', [
        $targetUserId,
        $userLogin->id ?? 0,
        $siswaAktif->id ?? 0,
        $siswaAktif->user_id ?? 0,
        $siswaModel->user_id ?? 0,
    ]))));

    // Jangan mencampur users.id ke siswa_id jika tabel siswas terpisah agar tidak bentrok ID antar kelas
    $possibleSiswaIds = array_values(array_unique(array_filter(array_map('intval', $hasSiswaTable ? [
        $siswaTableId ?? 0,
        $siswaModel->id ?? 0,
        $userLogin->siswa_id ?? 0,
        $userSiswaDb->siswa_id ?? 0,
    ] : [
        $siswaTableId ?? 0,
        $userLogin->siswa_id ?? 0,
        $userSiswaDb->siswa_id ?? 0,
        $targetUserId,
    ]))));

    $possibleNames = array_values(array_unique(array_filter([
        !empty($namaSiswa) ? strtolower(trim((string) $namaSiswa)) : null,
        !empty($userLogin->name) ? strtolower(trim((string) $userLogin->name)) : null,
        !empty($userSiswaDb->name) ? strtolower(trim((string) $userSiswaDb->name)) : null,
        !empty($siswaModel->nama) ? strtolower(trim((string) $siswaModel->nama)) : null,
        !empty($siswaModel->name) ? strtolower(trim((string) $siswaModel->name)) : null,
    ])));

    // =========================================================================
    // 2. DETEKSI OTOMATIS LOGO SEKOLAH UNTUK KOP SURAT CETAK
    // =========================================================================
    $logoUrl = null;
    $kandidatLogo = [
        'images/logogb1.png',
        'img/logogb1.png',
        'assets/images/logogb1.png',
        'assets/logogb1.png',
        'logogb1.png',
        'images/logo-gb1.png',
        'images/logo-gb.png',
    ];
    foreach ($kandidatLogo as $relPath) {
        if (file_exists(public_path($relPath))) {
            $logoUrl = asset($relPath);
            break;
        }
    }
    if (!$logoUrl) {
        foreach (['images', 'img', 'assets', ''] as $subDir) {
            $dirFull = $subDir === '' ? public_path() : public_path($subDir);
            if (is_dir($dirFull)) {
                $matches = glob($dirFull . '/*{logo,Logo,LOGO,gb,GB}*.{png,jpg,jpeg,webp,svg}', GLOB_BRACE);
                if (!empty($matches)) {
                    $logoUrl = asset(($subDir !== '' ? $subDir . '/' : '') . basename($matches[0]));
                    break;
                }
            }
        }
    }

    // =========================================================================
    // 3. AMBIL DATA MASTER ADMIN & DATA GURU (TAHUN AJARAN, MAPEL, GURU, KELAS)
    // =========================================================================
    $tahunAkademikAktif = null;
    if (class_exists(\App\Models\TahunAkademik::class) && \Illuminate\Support\Facades\Schema::hasTable('tahun_akademiks')) {
        $tahunAkademikAktif = \App\Models\TahunAkademik::where(function ($q) {
                if (\Illuminate\Support\Facades\Schema::hasColumn('tahun_akademiks', 'is_active')) {
                    $q->orWhere('is_active', 1);
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('tahun_akademiks', 'is_aktif')) {
                    $q->orWhere('is_aktif', 1);
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('tahun_akademiks', 'status')) {
                    $q->orWhereIn('status', ['aktif', 'Aktif', 'AKTIF']);
                }
            })
            ->orderByDesc('id')
            ->first() ?? \App\Models\TahunAkademik::orderByDesc('id')->first();
    } elseif (\Illuminate\Support\Facades\Schema::hasTable('tahun_ajaran')) {
        $tahunAkademikAktif = \Illuminate\Support\Facades\DB::table('tahun_ajaran')
            ->where('is_active', true)
            ->orderByDesc('id')
            ->first() ?? \Illuminate\Support\Facades\DB::table('tahun_ajaran')->orderByDesc('id')->first();
    }

    $labelTahunAjaran = $tahunAkademikAktif->tahun_akademik
        ?? $tahunAkademikAktif->tahun
        ?? $tahunAkademikAktif->nama_tahun
        ?? $tahunAkademikAktif->nama
        ?? date('Y') . '/' . (date('Y') + 1);

    $semesterAktif = $tahunAkademikAktif->semester ?? 'Ganjil';

    // Ambil seluruh Data Guru dari Admin (tabel user/users role = 'guru')
    $allGurusDb = \App\Models\User::where('role', 'guru')->get();

    // Helper cek apakah guru tertentu mengampu mapel tertentu sesuai Data Guru
    $guruHasMapel = function ($guruObj, $namaMapel) {
        if (!$guruObj || empty($guruObj->mata_pelajaran)) {
            return false;
        }
        $target = mb_strtolower(trim((string) $namaMapel));
        if ($target === '') {
            return false;
        }
        $list = array_filter(array_map(
            fn ($x) => mb_strtolower(trim($x)),
            explode(',', (string) $guruObj->mata_pelajaran)
        ));
        return in_array($target, $list, true);
    };

    // Cari Wali Kelas yang cocok persis dengan kelas siswa (normalisasi)
    $waliKelasUser = $allGurusDb->first(function ($g) use ($normalizeKelas, $kelasSiswaClean) {
        $wk = $normalizeKelas($g->wali_kelas ?? '');
        return $wk !== '' && $wk === $kelasSiswaClean;
    });

    $kepsekUser = \App\Models\User::whereIn('role', ['kepsek', 'kepala_sekolah', 'guru'])
        ->where(function ($q) {
            $q->where('role', 'kepsek')
              ->orWhere('role', 'kepala_sekolah')
              ->orWhere('name', 'like', '%Kepala%');
        })
        ->first();
    $namaKepsek = $kepsekUser->name ?? '';
    $nipKepsek  = $kepsekUser->nip ?? '';

    // Ambil Master Mata Pelajaran Admin
    $masterMapelCollection = \Illuminate\Support\Facades\Schema::hasTable('mata_pelajaran')
        ? \Illuminate\Support\Facades\DB::table('mata_pelajaran')->orderBy('nama_mapel', 'asc')->get()
        : collect();

    $masterMapelById = $masterMapelCollection->keyBy('id');
    $masterMapelByLowerName = $masterMapelCollection->keyBy(fn ($m) => mb_strtolower(trim((string) $m->nama_mapel)));

    // =========================================================================
    // 4. AMBIL JADWAL PELAJARAN ADMIN KHUSUS UNTUK KELAS SISWA SAJA
    // =========================================================================
    $kelasIdToNama = \Illuminate\Support\Facades\Schema::hasTable('kelas')
        ? \Illuminate\Support\Facades\DB::table('kelas')->pluck('nama_kelas', 'id')->toArray()
        : [];

    $allJadwalsDb = \App\Models\Jadwal::with(['kelas', 'guru'])->orderBy('id', 'asc')->get();

    // Filter KETAT hanya jadwal milik kelas siswa saat ini (tidak menarik jadwal kelas lain)
    $jadwalsKelas = $allJadwalsDb->filter(function ($j) use ($kelasIdToNama, $normalizeKelas, $kelasSiswaClean) {
        $rawKelas = $j->kelas->nama_kelas
            ?? ($kelasIdToNama[$j->kelas_id] ?? ($j->kelas ?? ''));
        return $normalizeKelas($rawKelas) === $kelasSiswaClean;
    })->values();

    $kelasJadwalIds = $jadwalsKelas->pluck('id')->map(fn ($v) => (int) $v)->toArray();

    // Peta seluruh jadwal (jadwal_id => nama_mapel lower & mapel_id)
    $allJadwalMapelName = [];
    $allJadwalMapelId   = [];
    $allJadwalKelasNorm = [];
    foreach ($allJadwalsDb as $jAll) {
        $mObjAll = (!empty($jAll->mapel_id) && $masterMapelById->has((int) $jAll->mapel_id))
            ? $masterMapelById->get((int) $jAll->mapel_id)
            : null;
        $nmAll = trim((string) ($mObjAll->nama_mapel ?? (!empty($jAll->mata_pelajaran) ? $jAll->mata_pelajaran : '')));
        if ($nmAll !== '') {
            $allJadwalMapelName[(int) $jAll->id] = mb_strtolower($nmAll);
        }
        $resolvedMidAll = $mObjAll->id ?? $jAll->mapel_id ?? null;
        if (!$resolvedMidAll && $nmAll !== '' && $masterMapelByLowerName->has(mb_strtolower($nmAll))) {
            $resolvedMidAll = $masterMapelByLowerName->get(mb_strtolower($nmAll))->id;
        }
        if ($resolvedMidAll) {
            $allJadwalMapelId[(int) $jAll->id] = (int) $resolvedMidAll;
        }
        $rawKAll = $jAll->kelas->nama_kelas ?? ($kelasIdToNama[$jAll->kelas_id] ?? ($jAll->kelas ?? ''));
        $allJadwalKelasNorm[(int) $jAll->id] = $normalizeKelas($rawKAll);
    }

    $namaWaliKelas = $waliKelasUser->name
        ?? ($jadwalsKelas->first()->guru->name ?? 'Wali Kelas ' . $kelasSiswa);
    $nipWaliKelas = $waliKelasUser->nip ?? ($waliKelasUser->username ?? '');

    // =========================================================================
    // 5. AMBIL DATA NILAI DARI penilaian_k13, pengumpulan_tugas, & nilais
    // =========================================================================
    $penilaianK13List = collect();
    $hasMapelIdCol = false;
    $hasNamaMapelK13Col = false;
    if (\Illuminate\Support\Facades\Schema::hasTable('penilaian_k13')) {
        $hasUserIdCol       = \Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'user_id');
        $hasSiswaIdCol      = \Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'siswa_id');
        $hasNamaSiswaCol    = \Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'nama_siswa');
        $hasNisnCol         = \Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'nisn');
        $hasMapelIdCol      = \Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'mapel_id');
        $hasNamaMapelK13Col = \Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'mata_pelajaran');

        $penilaianK13List = \Illuminate\Support\Facades\DB::table('penilaian_k13')
            ->where(function ($q) use ($possibleUserIds, $possibleSiswaIds, $possibleNames, $nisnSiswa, $hasUserIdCol, $hasSiswaIdCol, $hasNamaSiswaCol, $hasNisnCol) {
                if ($hasUserIdCol && !empty($possibleUserIds)) {
                    $q->orWhereIn('user_id', $possibleUserIds);
                }
                if ($hasSiswaIdCol && !empty($possibleSiswaIds)) {
                    $q->orWhereIn('siswa_id', $possibleSiswaIds);
                }
                if ($hasNisnCol && $nisnSiswa !== '-') {
                    $q->orWhere('nisn', $nisnSiswa);
                }
                if ($hasNamaSiswaCol && !empty($possibleNames)) {
                    foreach ($possibleNames as $nm) {
                        $q->orWhereRaw('LOWER(TRIM(nama_siswa)) = ?', [$nm]);
                    }
                }
            })
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get()
            // Pastikan record nilai tidak berasal dari jadwal kelas lain
            ->filter(function ($rec) use ($allJadwalKelasNorm, $kelasSiswaClean) {
                $jid = (int) ($rec->jadwal_id ?? 0);
                if ($jid > 0 && isset($allJadwalKelasNorm[$jid]) && $allJadwalKelasNorm[$jid] !== '') {
                    return $allJadwalKelasNorm[$jid] === $kelasSiswaClean;
                }
                return true;
            })
            ->values();
    }

    $pengumpulanTugasList = collect();
    if (\Illuminate\Support\Facades\Schema::hasTable('pengumpulan_tugas')) {
        $pengumpulanTugasList = \Illuminate\Support\Facades\DB::table('pengumpulan_tugas')
            ->where(function ($q) use ($possibleUserIds, $possibleSiswaIds, $possibleNames) {
                if (!empty($possibleUserIds) && \Illuminate\Support\Facades\Schema::hasColumn('pengumpulan_tugas', 'user_id')) {
                    $q->orWhereIn('user_id', $possibleUserIds);
                }
                if (!empty($possibleSiswaIds) && \Illuminate\Support\Facades\Schema::hasColumn('pengumpulan_tugas', 'siswa_id')) {
                    $q->orWhereIn('siswa_id', $possibleSiswaIds);
                }
                if (!empty($possibleNames) && \Illuminate\Support\Facades\Schema::hasColumn('pengumpulan_tugas', 'nama_siswa')) {
                    foreach ($possibleNames as $nm) {
                        $q->orWhereRaw('LOWER(TRIM(nama_siswa)) = ?', [$nm]);
                    }
                }
            })
            ->orderBy('id', 'asc')
            ->get()
            ->filter(function ($rec) use ($allJadwalKelasNorm, $kelasSiswaClean) {
                $jid = (int) ($rec->jadwal_id ?? 0);
                if ($jid > 0 && isset($allJadwalKelasNorm[$jid]) && $allJadwalKelasNorm[$jid] !== '') {
                    return $allJadwalKelasNorm[$jid] === $kelasSiswaClean;
                }
                return true;
            })
            ->values();
    }

    $nilaiMasterList = collect();
    $nilaiTableName = class_exists(\App\Models\Nilai::class)
        ? (new \App\Models\Nilai)->getTable()
        : (\Illuminate\Support\Facades\Schema::hasTable('nilais') ? 'nilais' : (\Illuminate\Support\Facades\Schema::hasTable('nilai') ? 'nilai' : null));

    if ($nilaiTableName && \Illuminate\Support\Facades\Schema::hasTable($nilaiTableName)) {
        $nilaiMasterList = \Illuminate\Support\Facades\DB::table($nilaiTableName)
            ->where(function ($q) use ($nilaiTableName, $possibleUserIds, $possibleSiswaIds) {
                if (\Illuminate\Support\Facades\Schema::hasColumn($nilaiTableName, 'user_id') && !empty($possibleUserIds)) {
                    $q->orWhereIn('user_id', $possibleUserIds);
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn($nilaiTableName, 'siswa_id') && !empty($possibleSiswaIds)) {
                    $q->orWhereIn('siswa_id', $possibleSiswaIds);
                }
            })
            ->orderByDesc('id')
            ->get()
            ->filter(function ($rec) use ($nilaiTableName, $allJadwalKelasNorm, $kelasSiswaClean) {
                if (\Illuminate\Support\Facades\Schema::hasColumn($nilaiTableName, 'jadwal_id')) {
                    $jid = (int) ($rec->jadwal_id ?? 0);
                    if ($jid > 0 && isset($allJadwalKelasNorm[$jid]) && $allJadwalKelasNorm[$jid] !== '') {
                        return $allJadwalKelasNorm[$jid] === $kelasSiswaClean;
                    }
                }
                return true;
            })
            ->values();
    }

    // Helper validasi & sinkronisasi nilai akhir dari rincian_kd
    $extractNilaiValid = function ($record) {
        if (!$record) {
            return null;
        }

        $decoded = !empty($record->rincian_kd) ? json_decode($record->rincian_kd, true) : [];
        $kdScores = [];
        if (is_array($decoded) && !empty($decoded['kd']) && is_array($decoded['kd'])) {
            foreach ($decoded['kd'] as $kdItem) {
                if (isset($kdItem['nilai_kd']) && $kdItem['nilai_kd'] !== '' && is_numeric($kdItem['nilai_kd'])) {
                    $kdScores[] = (float) $kdItem['nilai_kd'];
                }
            }
        }

        if ($record->nilai_akhir !== null && $record->nilai_akhir !== '' && is_numeric($record->nilai_akhir)) {
            $val = (float) $record->nilai_akhir;
            if ($val == 0 && !empty($decoded)) {
                $hasAnyInput = false;
                array_walk_recursive($decoded, function ($v) use (&$hasAnyInput) {
                    if ($v !== null && $v !== '' && is_numeric($v)) {
                        $hasAnyInput = true;
                    }
                });
                if (!$hasAnyInput) {
                    return null;
                }
                return count($kdScores) > 0 ? round(array_sum($kdScores) / count($kdScores)) : 0.0;
            }
            return $val;
        }

        if (count($kdScores) > 0) {
            return round(array_sum($kdScores) / count($kdScores));
        }

        return null;
    };

    // =========================================================================
    // 6. SUSUN DAFTAR MAPEL YANG VALID SESUAI DATA GURU & ADMIN (KELAS SISWA)
    // =========================================================================
    $mapelList = collect();

    foreach ($jadwalsKelas as $j) {
        $mapelObj = (!empty($j->mapel_id) && $masterMapelById->has((int) $j->mapel_id))
            ? $masterMapelById->get((int) $j->mapel_id)
            : null;

        if (!$mapelObj && !empty($j->mata_pelajaran)) {
            $mKeyLookup = mb_strtolower(trim((string) $j->mata_pelajaran));
            if ($masterMapelByLowerName->has($mKeyLookup)) {
                $mapelObj = $masterMapelByLowerName->get($mKeyLookup);
            }
        }

        // Jika tabel master mata_pelajaran ada di Admin, pastikan mapel masih terdaftar di Admin
        if ($masterMapelCollection->count() > 0 && !$mapelObj) {
            continue;
        }

        $namaMapel = $mapelObj->nama_mapel
            ?? trim((string) ($j->mata_pelajaran ?? ''));

        if ($namaMapel === '') {
            continue;
        }

        // Resolusi & validasi Guru Pengampu dari Data Guru (role = 'guru')
        $guruJadwalObj = !empty($j->guru_id) ? $allGurusDb->firstWhere('id', (int) $j->guru_id) : null;
        $validGuruObj = null;

        if ($guruJadwalObj && $guruHasMapel($guruJadwalObj, $namaMapel)) {
            $validGuruObj = $guruJadwalObj;
        } elseif ($waliKelasUser && $guruHasMapel($waliKelasUser, $namaMapel)) {
            $validGuruObj = $waliKelasUser;
        } else {
            $validGuruObj = $allGurusDb->first(fn ($g) => $guruHasMapel($g, $namaMapel));
        }

        // Jika di Data Guru tidak ada satupun guru yang mengampu mapel ini, lewati
        if ($allGurusDb->count() > 0 && !$validGuruObj) {
            continue;
        }

        $namaGuru = $validGuruObj->name ?? ($guruJadwalObj->name ?? '-');
        $key = mb_strtolower(trim($namaMapel));
        $resolvedMapelId = $mapelObj->id ?? ($j->mapel_id ?? null);

        if (!$mapelList->has($key)) {
            $mapelList->put($key, [
                'mapel_id'   => $resolvedMapelId,
                'jadwal_ids' => [(int) $j->id],
                'nama_mapel' => $namaMapel,
                'kode_mapel' => $mapelObj->kode_mapel ?? '-',
                'kkm'        => $mapelObj->kkm ?? 75,
                'nama_guru'  => $namaGuru,
            ]);
        } else {
            $existing = $mapelList->get($key);
            $existing['jadwal_ids'][] = (int) $j->id;
            $existing['jadwal_ids'] = array_values(array_unique($existing['jadwal_ids']));
            if (empty($existing['mapel_id']) && $resolvedMapelId) {
                $existing['mapel_id'] = $resolvedMapelId;
            }
            if (($existing['nama_guru'] === '-' || empty($existing['nama_guru'])) && $namaGuru !== '-') {
                $existing['nama_guru'] = $namaGuru;
            }
            $mapelList->put($key, $existing);
        }
    }

    // =========================================================================
    // 7. SUSUN BARIS DATA NILAI RAPOR SISWA (NP, NK, RINCIAN PB & KD, NA)
    // =========================================================================
    $daftarNilai = $mapelList->values()->map(function ($m) use (
        $penilaianK13List,
        $pengumpulanTugasList,
        $nilaiMasterList,
        $nilaiTableName,
        $extractNilaiValid,
        $hasMapelIdCol,
        $hasNamaMapelK13Col,
        $allJadwalMapelName,
        $allJadwalMapelId,
        $semesterAktif
    ) {
        $targetMapelLower = mb_strtolower(trim((string) $m['nama_mapel']));

        $matchMapel = function ($n) use ($m, $hasMapelIdCol, $hasNamaMapelK13Col, $allJadwalMapelName, $allJadwalMapelId, $targetMapelLower) {
            $jid = (int) ($n->jadwal_id ?? 0);
            if ($jid > 0 && in_array($jid, $m['jadwal_ids'], true)) {
                return true;
            }
            if ($hasMapelIdCol && !empty($m['mapel_id']) && (int) ($n->mapel_id ?? 0) === (int) $m['mapel_id']) {
                return true;
            }
            if ($jid > 0 && !empty($m['mapel_id']) && ($allJadwalMapelId[$jid] ?? null) === (int) $m['mapel_id']) {
                return true;
            }
            if ($jid > 0 && ($allJadwalMapelName[$jid] ?? '') === $targetMapelLower) {
                return true;
            }
            if ($hasNamaMapelK13Col && mb_strtolower(trim((string) ($n->mata_pelajaran ?? ''))) === $targetMapelLower) {
                return true;
            }
            return false;
        };

        $matchingP = $penilaianK13List->filter(function ($n) use ($matchMapel) {
            return $matchMapel($n) && strtolower(trim((string) ($n->jenis ?? ''))) === 'pengetahuan';
        });
        $recordP = $matchingP->first(fn($n) => $extractNilaiValid($n) !== null) ?? $matchingP->first();

        $matchingK = $penilaianK13List->filter(function ($n) use ($matchMapel) {
            return $matchMapel($n) && strtolower(trim((string) ($n->jenis ?? ''))) === 'keterampilan';
        });
        $recordK = $matchingK->first(fn($n) => $extractNilaiValid($n) !== null) ?? $matchingK->first();

        $nilaiP = $extractNilaiValid($recordP);
        $nilaiK = $extractNilaiValid($recordK);

        $deskP = trim((string) ($recordP->deskripsi ?? ''));
        $deskK = trim((string) ($recordK->deskripsi ?? ''));

        $jsonP = ($recordP && !empty($recordP->rincian_kd)) ? json_decode($recordP->rincian_kd, true) : [];
        $jsonK = ($recordK && !empty($recordK->rincian_kd)) ? json_decode($recordK->rincian_kd, true) : [];

        $hitungPredikat = function ($n) {
            if ($n === null || $n === '') return '-';
            $num = (float) $n;
            if ($num >= 90) return 'A';
            if ($num >= 80) return 'B';
            if ($num >= 70) return 'C';
            return 'D';
        };

        $kdPengetahuanCards = [];
        $allPbPengetahuan = [];
        $allUjianPengetahuan = [];

        foreach (['1', '2', '3', '4', '5'] as $kd) {
            $d = $jsonP['kd'][$kd] ?? [];
            $pbFilled = [];
            if (!empty($d['pb']) && is_array($d['pb'])) {
                ksort($d['pb'], SORT_NUMERIC);
                foreach ($d['pb'] as $pbNo => $pbVal) {
                    if ($pbVal !== null && $pbVal !== '') {
                        $pbClean = is_numeric($pbVal) ? rtrim(rtrim(number_format((float) $pbVal, 2), '0'), '.') : $pbVal;
                        $pbFilled[$pbNo] = $pbClean;
                        $allPbPengetahuan[] = [
                            'pb_no' => (int) $pbNo,
                            'kd'    => $kd,
                            'label' => 'PB ' . $pbNo,
                            'nilai' => $pbClean,
                        ];
                    }
                }
            }

            $nph  = $d['nph'] ?? '';
            $npts = $d['npts'] ?? '';
            $npas = $d['npas'] ?? '';
            $nkd  = $d['nilai_kd'] ?? '';

            if ($npts !== '') {
                $allUjianPengetahuan[] = ['label' => 'NPTS KD ' . $kd, 'nilai' => $npts];
            }
            if ($npas !== '') {
                $allUjianPengetahuan[] = ['label' => 'NPAS KD ' . $kd, 'nilai' => $npas];
            }

            if (!empty($pbFilled) || $nph !== '' || $npts !== '' || $npas !== '' || $nkd !== '') {
                $kdPengetahuanCards[] = (object) [
                    'kd'       => $kd,
                    'pb'       => $pbFilled,
                    'nph'      => $nph,
                    'npts'     => $npts,
                    'npas'     => $npas,
                    'nilai_kd' => $nkd,
                    'predikat' => $hitungPredikat($nkd),
                ];
            }
        }

        // Fallback 1: Jika NP belum ada di penilaian_k13, ambil dari pengumpulan_tugas yang sudah dinilai
        if ($nilaiP === null && $pengumpulanTugasList->count() > 0) {
            $tugasP = $pengumpulanTugasList->filter(function ($t) use ($m, $allJadwalMapelId, $allJadwalMapelName, $targetMapelLower) {
                $jid = (int) ($t->jadwal_id ?? 0);
                $sameMapel = ($jid > 0 && in_array($jid, $m['jadwal_ids'], true))
                    || ($jid > 0 && !empty($m['mapel_id']) && ($allJadwalMapelId[$jid] ?? null) === (int) $m['mapel_id'])
                    || ($jid > 0 && ($allJadwalMapelName[$jid] ?? '') === $targetMapelLower);
                if (!$sameMapel) return false;

                $valNp = $t->nilai_pengetahuan ?? (($t->nilai_keterampilan === null && $t->nilai !== null) ? $t->nilai : null);
                return $valNp !== null && $valNp !== '' && is_numeric($valNp);
            });

            if ($tugasP->count() > 0) {
                $scoresFallbackP = [];
                foreach ($tugasP as $idxTp => $tp) {
                    $valNp = (float) ($tp->nilai_pengetahuan ?? $tp->nilai);
                    $scoresFallbackP[] = $valNp;
                    $pbSlot = (string) ($tp->slot_pengetahuan ?: ($idxTp + 1));
                    $kdSlot = (string) ($tp->kd_pengetahuan ?: '1');
                    $cleanVal = rtrim(rtrim(number_format($valNp, 2), '0'), '.');
                    $allPbPengetahuan[] = [
                        'pb_no' => (int) $pbSlot,
                        'kd'    => $kdSlot,
                        'label' => 'PB ' . $pbSlot,
                        'nilai' => $cleanVal,
                    ];
                }
                $nilaiP = round(array_sum($scoresFallbackP) / count($scoresFallbackP));
            }
        }

        usort($allPbPengetahuan, function ($a, $b) {
            return $a['pb_no'] <=> $b['pb_no'] ?: ((int) $a['kd'] <=> (int) $b['kd']);
        });

        $kdKeterampilanCards = [];
        $allKeterampilanBadges = [];

        foreach (['1', '2', '3', '4', '5'] as $kd) {
            $dk = $jsonK['kd'][$kd] ?? [];
            $extractAspek = function ($arr) {
                $res = [];
                if (is_array($arr)) {
                    ksort($arr, SORT_NUMERIC);
                    foreach ($arr as $pNo => $pVal) {
                        if ($pVal !== null && $pVal !== '') {
                            $res[$pNo] = is_numeric($pVal) ? rtrim(rtrim(number_format((float) $pVal, 2), '0'), '.') : $pVal;
                        }
                    }
                }
                return $res;
            };

            $prodFilled = $extractAspek($dk['produk'] ?? []);
            $prakFilled = $extractAspek($dk['praktik'] ?? []);
            $proyFilled = $extractAspek($dk['proyek'] ?? []);
            $opt1 = $dk['opt1'] ?? '';
            $opt2 = $dk['opt2'] ?? '';
            $opt3 = $dk['opt3'] ?? '';
            $nkdK = $dk['nilai_kd'] ?? '';

            foreach ($prodFilled as $pNo => $val) {
                $allKeterampilanBadges[] = ['label' => 'Produk P' . $pNo, 'kd' => $kd, 'nilai' => $val];
            }
            foreach ($prakFilled as $pNo => $val) {
                $allKeterampilanBadges[] = ['label' => 'Praktik P' . $pNo, 'kd' => $kd, 'nilai' => $val];
            }
            foreach ($proyFilled as $pNo => $val) {
                $allKeterampilanBadges[] = ['label' => 'Proyek P' . $pNo, 'kd' => $kd, 'nilai' => $val];
            }

            if (!empty($prodFilled) || !empty($prakFilled) || !empty($proyFilled) || $opt1 !== '' || $opt2 !== '' || $opt3 !== '' || $nkdK !== '') {
                $kdKeterampilanCards[] = (object) [
                    'kd'       => $kd,
                    'produk'   => $prodFilled,
                    'praktik'  => $prakFilled,
                    'proyek'   => $proyFilled,
                    'opt1'     => $opt1,
                    'opt2'     => $opt2,
                    'opt3'     => $opt3,
                    'nilai_kd' => $nkdK,
                    'predikat' => $hitungPredikat($nkdK),
                ];
            }
        }

        // Fallback 2: Jika NK belum ada di penilaian_k13, ambil dari pengumpulan_tugas (nilai_keterampilan)
        if ($nilaiK === null && $pengumpulanTugasList->count() > 0) {
            $tugasK = $pengumpulanTugasList->filter(function ($t) use ($m, $allJadwalMapelId, $allJadwalMapelName, $targetMapelLower) {
                $jid = (int) ($t->jadwal_id ?? 0);
                $sameMapel = ($jid > 0 && in_array($jid, $m['jadwal_ids'], true))
                    || ($jid > 0 && !empty($m['mapel_id']) && ($allJadwalMapelId[$jid] ?? null) === (int) $m['mapel_id'])
                    || ($jid > 0 && ($allJadwalMapelName[$jid] ?? '') === $targetMapelLower);
                if (!$sameMapel) return false;

                return isset($t->nilai_keterampilan) && $t->nilai_keterampilan !== null && $t->nilai_keterampilan !== '' && is_numeric($t->nilai_keterampilan);
            });

            if ($tugasK->count() > 0) {
                $scoresFallbackK = [];
                foreach ($tugasK as $idxTk => $tk) {
                    $valNk = (float) $tk->nilai_keterampilan;
                    $scoresFallbackK[] = $valNk;
                    $aspLabel = ucfirst($tk->aspek_keterampilan ?: 'Produk');
                    $pSlot = (string) ($tk->slot_keterampilan ?: ($idxTk + 1));
                    $kdSlot = (string) ($tk->kd_keterampilan ?: '1');
                    $cleanVal = rtrim(rtrim(number_format($valNk, 2), '0'), '.');
                    $allKeterampilanBadges[] = [
                        'label' => $aspLabel . ' P' . $pSlot,
                        'kd'    => $kdSlot,
                        'nilai' => $cleanVal,
                    ];
                }
                $nilaiK = round(array_sum($scoresFallbackK) / count($scoresFallbackK));
            }
        }

        // Fallback 3: Jika masih kosong, periksa tabel nilais / nilai
        $nilaiMasterRow = null;
        if (($nilaiP === null || $nilaiK === null) && $nilaiMasterList->count() > 0 && $nilaiTableName) {
            $nilaiMasterRow = $nilaiMasterList->first(function ($nmRow) use ($m, $nilaiTableName, $targetMapelLower) {
                if (\Illuminate\Support\Facades\Schema::hasColumn($nilaiTableName, 'jadwal_id') && in_array((int) ($nmRow->jadwal_id ?? 0), $m['jadwal_ids'], true)) {
                    return true;
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn($nilaiTableName, 'mapel_id') && !empty($m['mapel_id']) && (int) ($nmRow->mapel_id ?? 0) === (int) $m['mapel_id']) {
                    return true;
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn($nilaiTableName, 'mata_pelajaran') && mb_strtolower(trim((string) ($nmRow->mata_pelajaran ?? ''))) === $targetMapelLower) {
                    return true;
                }
                return false;
            });

            if ($nilaiMasterRow) {
                if ($nilaiP === null) {
                    $candP = $nilaiMasterRow->nilai_pengetahuan
                        ?? $nilaiMasterRow->nilai_akhir
                        ?? $nilaiMasterRow->nilai_uh
                        ?? $nilaiMasterRow->nilai_tugas
                        ?? $nilaiMasterRow->tugas
                        ?? null;
                    if ($candP !== null && $candP !== '' && is_numeric($candP)) {
                        $nilaiP = round((float) $candP, 1);
                    }
                }
                if ($nilaiK === null) {
                    $candK = $nilaiMasterRow->nilai_keterampilan
                        ?? $nilaiMasterRow->nilai_praktik
                        ?? null;
                    if ($candK !== null && $candK !== '' && is_numeric($candK)) {
                        $nilaiK = round((float) $candK, 1);
                    }
                }
                if ($deskP === '' && !empty($nilaiMasterRow->deskripsi)) {
                    $deskP = trim((string) $nilaiMasterRow->deskripsi);
                }
            }
        }

        $nilaiNum = null;
        if ($nilaiP !== null && $nilaiK !== null) {
            $nilaiNum = round(($nilaiP + $nilaiK) / 2, 1);
        } elseif ($nilaiP !== null) {
            $nilaiNum = $nilaiP;
        } elseif ($nilaiK !== null) {
            $nilaiNum = $nilaiK;
        } elseif ($nilaiMasterRow && isset($nilaiMasterRow->nilai_akhir) && is_numeric($nilaiMasterRow->nilai_akhir)) {
            $nilaiNum = round((float) $nilaiMasterRow->nilai_akhir, 1);
        }

        $sudahDinilai = $nilaiNum !== null;
        $kkm = $m['kkm'] ?? 75;
        $tuntas = $sudahDinilai ? ($nilaiNum >= (float) $kkm) : null;

        $predikat  = $hitungPredikat($nilaiNum);
        $predikatP = $hitungPredikat($nilaiP);
        $predikatK = $hitungPredikat($nilaiK);

        $keteranganPredikat = match (strtoupper((string) $predikat)) {
            'A' => 'Sangat Baik',
            'B' => 'Baik',
            'C' => 'Cukup',
            'D' => 'Perlu Bimbingan',
            default => '-',
        };

        $statusFilter = !$sudahDinilai ? 'menunggu' : ($tuntas ? 'tuntas' : 'remedial');

        return (object) [
            'nama_mapel'              => $m['nama_mapel'],
            'kode_mapel'              => $m['kode_mapel'],
            'nama_guru'               => $m['nama_guru'],
            'kkm'                     => $kkm,
            'nilai_pengetahuan'       => $nilaiP,
            'predikat_p'              => $predikatP,
            'nilai_keterampilan'      => $nilaiK,
            'predikat_k'              => $predikatK,
            'nilai_akhir'             => $nilaiNum,
            'sudah_dinilai'           => $sudahDinilai,
            'predikat'                => $predikat,
            'keterangan_predikat'     => $keteranganPredikat,
            'tuntas'                  => $tuntas,
            'status_filter'           => $statusFilter,
            'semester'                => $semesterAktif,
            'deskripsi_p'             => $deskP,
            'deskripsi_k'             => $deskK,
            'kd_p_cards'              => $kdPengetahuanCards,
            'kd_k_cards'              => $kdKeterampilanCards,
            'all_pb_pengetahuan'      => $allPbPengetahuan,
            'all_ujian_pengetahuan'   => $allUjianPengetahuan,
            'all_keterampilan_badges' => $allKeterampilanBadges,
        ];
    });

    // =========================================================================
    // 8. HITUNG STATISTIK RINGKASAN & REKAP KEHADIRAN
    // =========================================================================
    $nilaiTersedia        = $daftarNilai->where('sudah_dinilai', true);
    $rataRataKeseluruhan  = $nilaiTersedia->count() > 0 ? round($nilaiTersedia->avg('nilai_akhir'), 1) : 0;
    $nilaiTertinggiObj    = $nilaiTersedia->sortByDesc('nilai_akhir')->first();
    $jumlahTuntas         = $nilaiTersedia->where('tuntas', true)->count();
    $totalMapel           = $daftarNilai->count();

    $jumlahNpCetak = $daftarNilai->whereNotNull('nilai_pengetahuan')->count() > 0 ? round($daftarNilai->whereNotNull('nilai_pengetahuan')->sum('nilai_pengetahuan'), 1) : '-';
    $jumlahNkCetak = $daftarNilai->whereNotNull('nilai_keterampilan')->count() > 0 ? round($daftarNilai->whereNotNull('nilai_keterampilan')->sum('nilai_keterampilan'), 1) : '-';
    $jumlahNaCetak = $daftarNilai->whereNotNull('nilai_akhir')->count() > 0 ? round($daftarNilai->whereNotNull('nilai_akhir')->sum('nilai_akhir'), 1) : '-';

    $avgNpCetak = $daftarNilai->whereNotNull('nilai_pengetahuan')->count() > 0 ? round($daftarNilai->whereNotNull('nilai_pengetahuan')->avg('nilai_pengetahuan'), 1) : '-';
    $avgNkCetak = $daftarNilai->whereNotNull('nilai_keterampilan')->count() > 0 ? round($daftarNilai->whereNotNull('nilai_keterampilan')->avg('nilai_keterampilan'), 1) : '-';
    $avgNaCetak = $daftarNilai->whereNotNull('nilai_akhir')->count() > 0 ? round($daftarNilai->whereNotNull('nilai_akhir')->avg('nilai_akhir'), 1) : '-';

    $sakitCount = 0;
    $izinCount  = 0;
    $alphaCount = 0;
    if (\Illuminate\Support\Facades\Schema::hasTable('absensis')) {
        $absRows = \Illuminate\Support\Facades\DB::table('absensis')
            ->where(function ($q) use ($possibleUserIds, $possibleSiswaIds) {
                if (\Illuminate\Support\Facades\Schema::hasColumn('absensis', 'user_id') && !empty($possibleUserIds)) {
                    $q->orWhereIn('user_id', $possibleUserIds);
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('absensis', 'siswa_id') && !empty($possibleSiswaIds)) {
                    $q->orWhereIn('siswa_id', $possibleSiswaIds);
                }
            })->get();
        foreach ($absRows as $ab) {
            $st = strtolower(trim((string) ($ab->status ?? ($ab->keterangan ?? ''))));
            if ($st === 'sakit' || $st === 's') $sakitCount++;
            elseif ($st === 'izin' || $st === 'i') $izinCount++;
            elseif (in_array($st, ['alpha', 'alpa', 'a', 'tanpa keterangan'])) $alphaCount++;
        }
    }

    $tanggalCetakIndo = \Carbon\Carbon::now()->translatedFormat('d F Y');
@endphp

<div class="max-w-7xl mx-auto space-y-6" x-data="{ filterSemester: 'Semua', filterStatus: 'semua', openMapelIdx: null, activeKdTab: 'pengetahuan' }">

    <!-- ========================================================= -->
    <!-- HEADER HALAMAN BUKU NILAI & E-RAPOR (LAYAR)               -->
    <!-- ========================================================= -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 animate-fade-in-up no-print" style="animation-delay: 50ms;">
        <div>
            <h1 class="text-2xl lg:text-3xl font-black text-slate-800 tracking-tight">Buku Nilai &amp; Capaian Belajar</h1>
            <p class="text-sm text-slate-500 font-medium mt-1">
                Laporan hasil belajar <strong class="text-slate-700">{{ $namaSiswa }}</strong> • Kelas <strong class="text-amber-600">{{ $kelasSiswa }}</strong>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <div class="bg-white border border-slate-200/80 p-1 rounded-2xl shadow-sm flex items-center gap-1">
                @foreach(['Semua', 'Ganjil', 'Genap'] as $sem)
                    <button type="button"
                        @click="filterSemester = '{{ $sem }}'"
                        :class="filterSemester === '{{ $sem }}' ? 'bg-amber-500 text-white shadow-sm' : 'text-slate-600 hover:bg-amber-50 hover:text-amber-600'"
                        class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition-all cursor-pointer">
                        {{ $sem === 'Semua' ? 'Semua Semester' : 'Semester ' . $sem }}
                    </button>
                @endforeach
            </div>

            @if(\Illuminate\Support\Facades\Route::has('ortu.nilai.cetak'))
                <a href="{{ route('ortu.nilai.cetak') }}" target="_blank"
                   class="px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold shadow-sm inline-flex items-center gap-2 transition-all">
                    <i class="fas fa-print text-amber-400"></i>
                    <span>Cetak E-Rapor</span>
                </a>
            @else
                <button type="button" onclick="window.print()"
                        class="px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold shadow-sm inline-flex items-center gap-2 transition-all cursor-pointer">
                    <i class="fas fa-print text-amber-400"></i>
                    <span>Cetak E-Rapor</span>
                </button>
            @endif
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- KARTU STATISTIK CAPAIAN NILAI (LAYAR)                     -->
    <!-- ========================================================= -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 animate-fade-in-up no-print" style="animation-delay: 110ms;">
        <div class="bg-white rounded-3xl p-5 border border-slate-100 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl shrink-0">
                <i class="fas fa-chart-line"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Rata-Rata NA</p>
                <p class="text-2xl font-black text-slate-800 mt-0.5">
                    {{ $nilaiTersedia->count() > 0 ? number_format($rataRataKeseluruhan, 1) : '-' }}
                </p>
                <p class="text-[11px] font-semibold text-slate-500">Dari {{ $nilaiTersedia->count() }} mapel dinilai</p>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-5 border border-slate-100 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl shrink-0">
                <i class="fas fa-award"></i>
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">NA Tertinggi</p>
                <p class="text-2xl font-black text-emerald-600 mt-0.5">
                    {{ $nilaiTertinggiObj ? $nilaiTertinggiObj->nilai_akhir : '-' }}
                </p>
                <p class="text-[11px] font-semibold text-slate-500 truncate">
                    {{ $nilaiTertinggiObj ? $nilaiTertinggiObj->nama_mapel : 'Belum ada nilai' }}
                </p>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-5 border border-slate-100 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl shrink-0">
                <i class="fas fa-check-circle"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Tuntas KKM</p>
                <p class="text-2xl font-black text-slate-800 mt-0.5">
                    {{ $jumlahTuntas }} <span class="text-sm font-bold text-slate-400">/ {{ $totalMapel }}</span>
                </p>
                <p class="text-[11px] font-semibold text-slate-500">Mata pelajaran kelas {{ $kelasSiswa }}</p>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-5 border border-slate-100 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center text-xl shrink-0">
                <i class="fas fa-user-tie"></i>
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Wali Kelas {{ $kelasSiswa }}</p>
                <p class="text-sm font-black text-slate-800 mt-1 truncate" title="{{ $namaWaliKelas }}">{{ $namaWaliKelas }}</p>
                <p class="text-[11px] font-semibold text-slate-500">TA {{ $labelTahunAjaran }}</p>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- KONTEN INTERAKTIF LAYAR                                   -->
    <!-- ========================================================= -->
    <div class="space-y-5 animate-fade-in-up no-print" style="animation-delay: 170ms;">

        <!-- BANNER IDENTITAS RAPOR SISWA -->
        <div class="bg-gradient-to-r from-amber-500 to-orange-600 rounded-3xl p-6 text-white shadow-md relative overflow-hidden">
            <i class="fas fa-graduation-cap absolute -right-4 -bottom-6 text-8xl text-white/10 pointer-events-none"></i>
            <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-3 py-1 rounded-lg bg-white/20 text-[10px] font-black uppercase tracking-wider border border-white/20">
                            SD GEMBALA BAIK 1 • TAHUN AJARAN {{ $labelTahunAjaran }}
                        </span>
                        <span class="px-2.5 py-1 rounded-lg bg-emerald-500/30 text-[10px] font-black uppercase tracking-wider border border-white/25">
                            <i class="fas fa-sync-alt mr-1"></i> Terhubung Penilaian Guru
                        </span>
                    </div>
                    <h2 class="text-xl sm:text-2xl font-black mt-2 tracking-tight">Laporan Capaian Hasil Belajar Siswa</h2>
                    <div class="flex flex-wrap items-center gap-x-6 gap-y-1 mt-2 text-xs text-white/95 font-semibold">
                        <span><i class="fas fa-user-graduate mr-1.5"></i> Nama: <strong>{{ $namaSiswa }}</strong></span>
                        <span><i class="fas fa-id-card mr-1.5"></i> NIS/NISN: <strong>{{ $nisnSiswa }}</strong></span>
                        <span><i class="fas fa-door-open mr-1.5"></i> Kelas: <strong>{{ $kelasSiswa }}</strong></span>
                    </div>
                </div>

                <div class="bg-white/15 backdrop-blur-sm border border-white/25 rounded-2xl px-4 py-3 text-right shrink-0">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-white/80">Wali Kelas</p>
                    <p class="text-sm font-black">{{ $namaWaliKelas }}</p>
                </div>
            </div>
        </div>

        @if($daftarNilai->count() > 0)
            <!-- BAR FILTER STATUS -->
            <div class="bg-white rounded-2xl px-5 py-3.5 border border-slate-100 shadow-sm flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach([
                        'semua'    => 'Semua Mapel (' . $daftarNilai->count() . ')',
                        'tuntas'   => 'Tuntas (' . $daftarNilai->where('status_filter', 'tuntas')->count() . ')',
                        'remedial' => 'Perlu Remedial (' . $daftarNilai->where('status_filter', 'remedial')->count() . ')',
                        'menunggu' => 'Menunggu Nilai (' . $daftarNilai->where('status_filter', 'menunggu')->count() . ')'
                    ] as $keyStatus => $labelStatus)
                        <button type="button"
                            @click="filterStatus = '{{ $keyStatus }}'"
                            :class="filterStatus === '{{ $keyStatus }}'
                                ? 'bg-slate-800 text-white shadow-sm'
                                : 'bg-slate-50 text-slate-600 hover:bg-amber-50 hover:text-amber-700 border border-slate-200/80'"
                            class="px-3.5 py-1.5 rounded-xl text-[11px] font-extrabold transition-all cursor-pointer">
                            {{ $labelStatus }}
                        </button>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold text-slate-500">
                    <span class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-100"><strong>NP</strong>: Nilai Pengetahuan</span>
                    <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-100"><strong>NK</strong>: Nilai Keterampilan</span>
                    <span class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 border border-amber-200"><strong>NA</strong>: Nilai Akhir</span>
                </div>
            </div>

            <!-- DAFTAR KARTU NILAI PER MATA PELAJARAN (NP, NK, NA) -->
            <div class="grid grid-cols-1 gap-5">
                @foreach($daftarNilai as $idx => $row)
                    @php
                        $hasRincian = count($row->kd_p_cards) > 0 || count($row->kd_k_cards) > 0;
                        $persenP = $row->nilai_pengetahuan !== null ? min(100, max(0, $row->nilai_pengetahuan)) : 0;
                        $persenK = $row->nilai_keterampilan !== null ? min(100, max(0, $row->nilai_keterampilan)) : 0;
                        $persenNas = $row->nilai_akhir !== null ? min(100, max(0, $row->nilai_akhir)) : 0;
                    @endphp

                    <div x-show="(filterSemester === 'Semua' || '{{ strtolower($row->semester) }}'.includes(filterSemester.toLowerCase()) || !{{ $row->sudah_dinilai ? 'true' : 'false' }})
                                && (filterStatus === 'semua' || filterStatus === '{{ $row->status_filter }}')"
                         class="bg-white rounded-3xl border border-slate-200/80 shadow-sm hover:shadow-md transition-all overflow-hidden">

                        <!-- HEADER KARTU MATA PELAJARAN -->
                        <div class="p-6 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                            <div class="flex items-start gap-4">
                                <div class="w-12 h-12 rounded-2xl {{ !$row->sudah_dinilai ? 'bg-slate-100 text-slate-400' : ($row->tuntas ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600') }} flex items-center justify-center text-lg font-black shrink-0">
                                    {{ $idx + 1 }}
                                </div>
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-lg font-black text-slate-800">{{ $row->nama_mapel }}</h3>
                                        <span class="px-2.5 py-0.5 rounded-lg bg-slate-100 text-slate-600 text-[10px] font-extrabold">
                                            KKM: {{ $row->kkm }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-500 font-semibold mt-1">
                                        <i class="far fa-user text-amber-500 mr-1"></i> Guru Pengajar: <strong class="text-slate-700">{{ $row->nama_guru }}</strong>
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2.5">
                                @if(!$row->sudah_dinilai)
                                    <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-slate-100 text-slate-500 text-xs font-black">
                                        <i class="far fa-clock"></i> Menunggu Penilaian Guru
                                    </span>
                                @elseif($row->tuntas)
                                    <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-black">
                                        <i class="fas fa-check-circle"></i> Tuntas KKM ({{ $row->keterangan_predikat }})
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-xs font-black">
                                        <i class="fas fa-exclamation-circle"></i> Perlu Remedial ({{ $row->keterangan_predikat }})
                                    </span>
                                @endif

                                @if($row->sudah_dinilai && $hasRincian)
                                    <button type="button"
                                            @click="if (openMapelIdx === {{ $idx }}) { openMapelIdx = null; } else { openMapelIdx = {{ $idx }}; activeKdTab = '{{ count($row->kd_p_cards) > 0 ? 'pengetahuan' : 'keterampilan' }}'; }"
                                            class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-black shadow-sm transition-all inline-flex items-center gap-2 cursor-pointer">
                                        <i class="fas fa-layer-group"></i>
                                        <span x-text="openMapelIdx === {{ $idx }} ? 'Tutup Rincian Nilai' : 'Lihat Rincian KD'"></span>
                                        <i class="fas fa-chevron-down text-[10px] transition-transform" :class="openMapelIdx === {{ $idx }} ? 'rotate-180' : ''"></i>
                                    </button>
                                @endif
                            </div>
                        </div>

                        <!-- 3 BLOK RINGKASAN NILAI: NP, NK, DAN NA -->
                        <div class="p-6 grid grid-cols-1 md:grid-cols-3 gap-4 bg-slate-50/40">

                            <!-- BLOK 1: NP -->
                            <div class="bg-white rounded-2xl p-5 border border-indigo-100 shadow-sm flex flex-col justify-between gap-3">
                                <div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] font-black uppercase tracking-wider text-indigo-600 flex items-center gap-1.5">
                                            <i class="fas fa-brain"></i> NP (Nilai Pengetahuan)
                                        </span>
                                        @if($row->nilai_pengetahuan !== null)
                                            <span class="px-2.5 py-0.5 rounded-lg bg-indigo-600 text-white text-[11px] font-black">
                                                Predikat {{ $row->predikat_p }}
                                            </span>
                                        @endif
                                    </div>

                                    <div class="mt-3 flex items-baseline justify-between">
                                        <div>
                                            <p class="text-4xl font-black tracking-tight {{ $row->nilai_pengetahuan !== null ? 'text-indigo-700' : 'text-slate-300' }}">
                                                {{ $row->nilai_pengetahuan !== null ? $row->nilai_pengetahuan : '-' }}
                                            </p>
                                            <p class="text-[10px] font-bold text-slate-400 mt-0.5">Nilai Keseluruhan NP</p>
                                        </div>
                                        <span class="text-[11px] font-bold text-slate-400">Skala 100</span>
                                    </div>

                                    <div class="w-full h-2 rounded-full bg-indigo-50 mt-3 overflow-hidden">
                                        <div class="h-full bg-indigo-500 rounded-full transition-all duration-500" style="width: {{ $persenP }}%"></div>
                                    </div>
                                </div>

                                <div class="pt-3 border-t border-slate-100">
                                    <p class="text-[10px] font-black uppercase tracking-wider text-slate-400 mb-2">
                                        Rincian PB, NPTS &amp; NPAS
                                    </p>
                                    @if(count($row->all_pb_pengetahuan) > 0 || count($row->all_ujian_pengetahuan) > 0)
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach($row->all_pb_pengetahuan as $pbItem)
                                                <span title="Kompetensi Dasar {{ $pbItem['kd'] }}"
                                                      class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-indigo-50/80 border border-indigo-100 text-[11px] font-bold text-slate-700">
                                                    <span class="text-indigo-500 font-extrabold">{{ $pbItem['label'] }}:</span>
                                                    <span class="text-indigo-900 font-black">{{ $pbItem['nilai'] }}</span>
                                                    <span class="text-[9px] text-slate-400 font-semibold">(KD{{ $pbItem['kd'] }})</span>
                                                </span>
                                            @endforeach
                                            @foreach($row->all_ujian_pengetahuan as $ujianItem)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200/80 text-[11px] font-bold text-amber-900">
                                                    <span class="text-amber-600 font-extrabold">{{ $ujianItem['label'] }}:</span>
                                                    <span class="font-black">{{ $ujianItem['nilai'] }}</span>
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <p class="text-[11px] text-slate-400 italic">
                                            {{ $row->nilai_pengetahuan !== null ? 'Nilai NP diinput langsung oleh guru.' : 'Belum ada nilai PB yang diinput.' }}
                                        </p>
                                    @endif
                                </div>
                            </div>

                            <!-- BLOK 2: NK -->
                            <div class="bg-white rounded-2xl p-5 border border-emerald-100 shadow-sm flex flex-col justify-between gap-3">
                                <div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] font-black uppercase tracking-wider text-emerald-600 flex items-center gap-1.5">
                                            <i class="fas fa-tools"></i> NK (Nilai Keterampilan)
                                        </span>
                                        @if($row->nilai_keterampilan !== null)
                                            <span class="px-2.5 py-0.5 rounded-lg bg-emerald-600 text-white text-[11px] font-black">
                                                Predikat {{ $row->predikat_k }}
                                            </span>
                                        @endif
                                    </div>

                                    <div class="mt-3 flex items-baseline justify-between">
                                        <div>
                                            <p class="text-4xl font-black tracking-tight {{ $row->nilai_keterampilan !== null ? 'text-emerald-700' : 'text-slate-300' }}">
                                                {{ $row->nilai_keterampilan !== null ? $row->nilai_keterampilan : '-' }}
                                            </p>
                                            <p class="text-[10px] font-bold text-slate-400 mt-0.5">Nilai Keseluruhan NK</p>
                                        </div>
                                        <span class="text-[11px] font-bold text-slate-400">Skala 100</span>
                                    </div>

                                    <div class="w-full h-2 rounded-full bg-emerald-50 mt-3 overflow-hidden">
                                        <div class="h-full bg-emerald-500 rounded-full transition-all duration-500" style="width: {{ $persenK }}%"></div>
                                    </div>
                                </div>

                                <div class="pt-3 border-t border-slate-100">
                                    <p class="text-[10px] font-black uppercase tracking-wider text-slate-400 mb-2">
                                        Rincian Produk, Praktik &amp; Proyek
                                    </p>
                                    @if(count($row->all_keterampilan_badges) > 0)
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach($row->all_keterampilan_badges as $kBadge)
                                                <span title="Kompetensi Dasar {{ $kBadge['kd'] }}"
                                                      class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50/80 border border-emerald-100 text-[11px] font-bold text-slate-700">
                                                    <span class="text-emerald-600 font-extrabold">{{ $kBadge['label'] }}:</span>
                                                    <span class="text-emerald-900 font-black">{{ $kBadge['nilai'] }}</span>
                                                    <span class="text-[9px] text-slate-400 font-semibold">(KD{{ $kBadge['kd'] }})</span>
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <p class="text-[11px] text-slate-400 italic">
                                            {{ $row->nilai_keterampilan !== null ? 'Nilai NK diinput langsung oleh guru.' : 'Belum ada nilai NK yang diinput.' }}
                                        </p>
                                    @endif
                                </div>
                            </div>

                            <!-- BLOK 3: NA -->
                            <div class="bg-white rounded-2xl p-5 border {{ !$row->sudah_dinilai ? 'border-slate-200' : ($row->tuntas ? 'border-amber-200 bg-gradient-to-br from-white to-amber-50/40' : 'border-rose-200 bg-gradient-to-br from-white to-rose-50/40') }} shadow-sm flex flex-col justify-between gap-3">
                                <div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] font-black uppercase tracking-wider text-amber-600 flex items-center gap-1.5">
                                            <i class="fas fa-star"></i> NA (Nilai Akhir)
                                        </span>
                                        @if($row->sudah_dinilai)
                                            <span class="px-2.5 py-0.5 rounded-lg {{ $row->tuntas ? 'bg-amber-500 text-white' : 'bg-rose-500 text-white' }} text-[11px] font-black">
                                                Predikat {{ $row->predikat }}
                                            </span>
                                        @endif
                                    </div>

                                    <div class="mt-3 flex items-baseline justify-between">
                                        <div>
                                            <p class="text-4xl font-black tracking-tight {{ !$row->sudah_dinilai ? 'text-slate-300' : ($row->tuntas ? 'text-slate-800' : 'text-rose-600') }}">
                                                {{ $row->sudah_dinilai ? $row->nilai_akhir : '-' }}
                                            </p>
                                            <p class="text-[10px] font-bold text-slate-400 mt-0.5">Nilai Akhir Rapor (NA)</p>
                                        </div>
                                        <span class="text-xs font-extrabold {{ !$row->sudah_dinilai ? 'text-slate-400' : ($row->tuntas ? 'text-emerald-600' : 'text-rose-600') }}">
                                            {{ $row->sudah_dinilai ? $row->keterangan_predikat : 'Belum dinilai' }}
                                        </span>
                                    </div>

                                    <div class="w-full h-2 rounded-full bg-slate-100 mt-3 overflow-hidden">
                                        <div class="h-full {{ $row->tuntas ? 'bg-amber-500' : 'bg-rose-500' }} rounded-full transition-all duration-500" style="width: {{ $persenNas }}%"></div>
                                    </div>
                                </div>

                                <div class="pt-3 border-t border-slate-100/80">
                                    <p class="text-[10px] font-black uppercase tracking-wider text-slate-400 mb-2">
                                        Komponen Pembentuk NA
                                    </p>
                                    @if($row->sudah_dinilai)
                                        <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-bold">
                                            @if($row->nilai_pengetahuan !== null)
                                                <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700">
                                                    NP: <strong class="text-indigo-700">{{ $row->nilai_pengetahuan }}</strong>
                                                </span>
                                            @endif
                                            @if($row->nilai_keterampilan !== null)
                                                <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700">
                                                    NK: <strong class="text-emerald-700">{{ $row->nilai_keterampilan }}</strong>
                                                </span>
                                            @endif
                                            @php $selisihKkm = round($row->nilai_akhir - (float) $row->kkm, 1); @endphp
                                            <span class="px-2.5 py-1 rounded-lg {{ $selisihKkm >= 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                                                {{ $selisihKkm >= 0 ? '+' . $selisihKkm . ' dari KKM' : $selisihKkm . ' dari KKM' }}
                                            </span>
                                        </div>
                                    @else
                                        <p class="text-[11px] text-slate-400 italic">Menunggu input nilai dari guru pengajar.</p>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- CATATAN & DESKRIPSI CAPAIAN GURU (NP & NK) -->
                        @if($row->deskripsi_p !== '' || $row->deskripsi_k !== '' || !$row->sudah_dinilai)
                            <div class="px-6 py-4 bg-white border-t border-slate-100 text-xs">
                                @if(!$row->sudah_dinilai)
                                    <p class="text-slate-400 font-semibold italic">
                                        <i class="fas fa-info-circle mr-1"></i> Guru pengajar belum menginput nilai untuk mata pelajaran ini.
                                    </p>
                                @else
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                        @if($row->deskripsi_p !== '')
                                            <div class="p-3.5 rounded-2xl bg-indigo-50/50 border border-indigo-100">
                                                <p class="text-[10px] font-black uppercase tracking-wider text-indigo-600 mb-1">
                                                    <i class="fas fa-comment-dots mr-1"></i> Catatan Capaian NP (Pengetahuan)
                                                </p>
                                                <p class="text-slate-700 font-medium leading-relaxed">{{ $row->deskripsi_p }}</p>
                                            </div>
                                        @endif
                                        @if($row->deskripsi_k !== '')
                                            <div class="p-3.5 rounded-2xl bg-emerald-50/50 border border-emerald-100">
                                                <p class="text-[10px] font-black uppercase tracking-wider text-emerald-600 mb-1">
                                                    <i class="fas fa-comment-dots mr-1"></i> Catatan Capaian NK (Keterampilan)
                                                </p>
                                                <p class="text-slate-700 font-medium leading-relaxed">{{ $row->deskripsi_k }}</p>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endif

                        <!-- PANEL RINCIAN NILAI PER KD -->
                        @if($row->sudah_dinilai && $hasRincian)
                            <div x-show="openMapelIdx === {{ $idx }}" style="display: none;"
                                 class="p-6 bg-slate-50 border-t border-slate-200/80 space-y-5">

                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div>
                                        <h4 class="text-sm font-black text-slate-800">Rincian Nilai Kompetensi Dasar (KD)</h4>
                                        <p class="text-[11px] text-slate-500 font-medium">Detail nilai PB 1–10, NPH, NPTS, NPAS, dan praktik per KD yang telah dinilai oleh guru.</p>
                                    </div>

                                    <div class="inline-flex p-1 rounded-xl bg-white border border-slate-200 shadow-sm">
                                        <button type="button"
                                                @click="activeKdTab = 'pengetahuan'"
                                                :class="activeKdTab === 'pengetahuan' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:text-indigo-700'"
                                                class="px-3.5 py-1.5 rounded-lg text-xs font-extrabold transition-all cursor-pointer">
                                            <i class="fas fa-brain mr-1"></i> Rincian NP ({{ count($row->kd_p_cards) }} KD)
                                        </button>
                                        <button type="button"
                                                @click="activeKdTab = 'keterampilan'"
                                                :class="activeKdTab === 'keterampilan' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-emerald-700'"
                                                class="px-3.5 py-1.5 rounded-lg text-xs font-extrabold transition-all cursor-pointer">
                                            <i class="fas fa-tools mr-1"></i> Rincian NK ({{ count($row->kd_k_cards) }} KD)
                                        </button>
                                    </div>
                                </div>

                                <!-- TAB 1: RINCIAN KD NP -->
                                <div x-show="activeKdTab === 'pengetahuan'" class="space-y-4">
                                    @if(count($row->kd_p_cards) > 0)
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            @foreach($row->kd_p_cards as $kdItem)
                                                <div class="bg-white rounded-2xl border border-indigo-100 p-4 shadow-sm space-y-3">
                                                    <div class="flex items-center justify-between pb-2.5 border-b border-slate-100">
                                                        <span class="px-3 py-1 rounded-xl bg-indigo-50 text-indigo-700 font-black text-xs">
                                                            Kompetensi Dasar {{ $kdItem->kd }} (KD {{ $kdItem->kd }})
                                                        </span>
                                                        <div class="flex items-center gap-1.5">
                                                            <span class="text-[11px] font-bold text-slate-400">Nilai KD:</span>
                                                            <span class="px-2.5 py-1 rounded-lg bg-indigo-600 text-white font-black text-xs">
                                                                {{ $kdItem->nilai_kd !== '' ? $kdItem->nilai_kd : '-' }} ({{ $kdItem->predikat }})
                                                            </span>
                                                        </div>
                                                    </div>

                                                    <div>
                                                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400 mb-2">
                                                            Penilaian Harian (PB 1 – PB 10)
                                                        </p>
                                                        @if(count($kdItem->pb) > 0)
                                                            <div class="flex flex-wrap gap-2">
                                                                @foreach($kdItem->pb as $pbNo => $pbVal)
                                                                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-50/70 border border-indigo-200/80 text-xs font-bold text-slate-700 shadow-2xs">
                                                                        <span class="text-indigo-600 font-extrabold">PB {{ $pbNo }}:</span>
                                                                        <span class="text-indigo-950 font-black">{{ $pbVal }}</span>
                                                                    </span>
                                                                @endforeach
                                                            </div>
                                                        @else
                                                            <p class="text-[11px] text-slate-400 italic">Tidak ada nilai PB pada KD ini.</p>
                                                        @endif
                                                    </div>

                                                    <div class="grid grid-cols-3 gap-2 pt-1 text-center">
                                                        <div class="p-2.5 rounded-xl bg-indigo-50/60 border border-indigo-100">
                                                            <p class="text-[10px] font-extrabold text-indigo-500 uppercase">NPH</p>
                                                            <p class="text-sm font-black text-indigo-900 mt-0.5">{{ $kdItem->nph !== '' ? $kdItem->nph : '-' }}</p>
                                                        </div>
                                                        <div class="p-2.5 rounded-xl bg-amber-50/60 border border-amber-100">
                                                            <p class="text-[10px] font-extrabold text-amber-600 uppercase">NPTS</p>
                                                            <p class="text-sm font-black text-amber-900 mt-0.5">{{ $kdItem->npts !== '' ? $kdItem->npts : '-' }}</p>
                                                        </div>
                                                        <div class="p-2.5 rounded-xl bg-blue-50/60 border border-blue-100">
                                                            <p class="text-[10px] font-extrabold text-blue-600 uppercase">NPAS</p>
                                                            <p class="text-sm font-black text-blue-900 mt-0.5">{{ $kdItem->npas !== '' ? $kdItem->npas : '-' }}</p>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <div class="p-6 text-center bg-white rounded-2xl border border-slate-200 text-xs text-slate-400 font-bold">
                                            Belum ada rincian KD NP yang diinput guru.
                                        </div>
                                    @endif
                                </div>

                                <!-- TAB 2: RINCIAN KD NK -->
                                <div x-show="activeKdTab === 'keterampilan'" style="display: none;" class="space-y-4">
                                    @if(count($row->kd_k_cards) > 0)
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            @foreach($row->kd_k_cards as $kdKItem)
                                                <div class="bg-white rounded-2xl border border-emerald-100 p-4 shadow-sm space-y-3">
                                                    <div class="flex items-center justify-between pb-2.5 border-b border-slate-100">
                                                        <span class="px-3 py-1 rounded-xl bg-emerald-50 text-emerald-700 font-black text-xs">
                                                            Kompetensi Dasar {{ $kdKItem->kd }} (KD {{ $kdKItem->kd }})
                                                        </span>
                                                        <div class="flex items-center gap-1.5">
                                                            <span class="text-[11px] font-bold text-slate-400">Nilai KD:</span>
                                                            <span class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white font-black text-xs">
                                                                {{ $kdKItem->nilai_kd !== '' ? $kdKItem->nilai_kd : '-' }} ({{ $kdKItem->predikat }})
                                                            </span>
                                                        </div>
                                                    </div>

                                                    <div class="space-y-2 text-xs">
                                                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-2">
                                                            <div>
                                                                <p class="text-[10px] font-black uppercase text-slate-500">Produk (1)</p>
                                                                <div class="flex flex-wrap gap-1 mt-1">
                                                                    @forelse($kdKItem->produk as $pNo => $pVal)
                                                                        <span class="px-2 py-0.5 rounded bg-white border border-slate-200 text-[11px] font-bold">P{{ $pNo }}: <strong class="text-emerald-700">{{ $pVal }}</strong></span>
                                                                    @empty
                                                                        <span class="text-[11px] text-slate-400">-</span>
                                                                    @endforelse
                                                                </div>
                                                            </div>
                                                            <div class="text-right shrink-0">
                                                                <p class="text-[9px] font-black uppercase text-emerald-600">Opt 1</p>
                                                                <p class="text-sm font-black text-emerald-800">{{ $kdKItem->opt1 !== '' ? $kdKItem->opt1 : '-' }}</p>
                                                            </div>
                                                        </div>

                                                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-2">
                                                            <div>
                                                                <p class="text-[10px] font-black uppercase text-slate-500">Praktik (2)</p>
                                                                <div class="flex flex-wrap gap-1 mt-1">
                                                                    @forelse($kdKItem->praktik as $pNo => $pVal)
                                                                        <span class="px-2 py-0.5 rounded bg-white border border-slate-200 text-[11px] font-bold">P{{ $pNo }}: <strong class="text-emerald-700">{{ $pVal }}</strong></span>
                                                                    @empty
                                                                        <span class="text-[11px] text-slate-400">-</span>
                                                                    @endforelse
                                                                </div>
                                                            </div>
                                                            <div class="text-right shrink-0">
                                                                <p class="text-[9px] font-black uppercase text-emerald-600">Opt 2</p>
                                                                <p class="text-sm font-black text-emerald-800">{{ $kdKItem->opt2 !== '' ? $kdKItem->opt2 : '-' }}</p>
                                                            </div>
                                                        </div>

                                                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-2">
                                                            <div>
                                                                <p class="text-[10px] font-black uppercase text-slate-500">Proyek (3)</p>
                                                                <div class="flex flex-wrap gap-1 mt-1">
                                                                    @forelse($kdKItem->proyek as $pNo => $pVal)
                                                                        <span class="px-2 py-0.5 rounded bg-white border border-slate-200 text-[11px] font-bold">P{{ $pNo }}: <strong class="text-emerald-700">{{ $pVal }}</strong></span>
                                                                    @empty
                                                                        <span class="text-[11px] text-slate-400">-</span>
                                                                    @endforelse
                                                                </div>
                                                            </div>
                                                            <div class="text-right shrink-0">
                                                                <p class="text-[9px] font-black uppercase text-emerald-600">Opt 3</p>
                                                                <p class="text-sm font-black text-emerald-800">{{ $kdKItem->opt3 !== '' ? $kdKItem->opt3 : '-' }}</p>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <div class="p-6 text-center bg-white rounded-2xl border border-slate-200 text-xs text-slate-400 font-bold">
                                            Belum ada rincian KD NK yang diinput guru.
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            <!-- KETERANGAN PREDIKAT -->
            <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4 text-[11px] text-slate-500">
                <div class="flex flex-wrap items-center gap-2.5 font-bold">
                    <span class="text-slate-700">Keterangan Predikat:</span>
                    <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200"><strong>A</strong> (90–100): Sangat Baik</span>
                    <span class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 border border-blue-200"><strong>B</strong> (80–89): Baik</span>
                    <span class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700 border border-amber-200"><strong>C</strong> (70–79): Cukup</span>
                    <span class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 border border-rose-200"><strong>D</strong> (&lt;70): Perlu Bimbingan</span>
                </div>

                <div class="font-extrabold text-slate-700">
                    Rata-Rata NA Keseluruhan: <span class="text-amber-600 text-sm">{{ $nilaiTersedia->count() > 0 ? number_format($rataRataKeseluruhan, 1) : '-' }}</span>
                </div>
            </div>
        @else
            <div class="bg-white rounded-3xl p-14 text-center text-slate-400 border border-slate-100 shadow-sm">
                <div class="w-16 h-16 rounded-2xl bg-amber-50 text-amber-500 flex items-center justify-center text-2xl mx-auto mb-4">
                    <i class="fas fa-book-open"></i>
                </div>
                <h3 class="text-base font-black text-slate-700">Belum Ada Data Mata Pelajaran &amp; Nilai</h3>
                <p class="text-xs text-slate-500 max-w-md mx-auto mt-1">
                    Data nilai untuk Kelas <strong>{{ $kelasSiswa }}</strong> belum tersedia saat ini. Nilai akan otomatis tampil setelah admin mengatur jadwal dan guru menginputnya di Buku Nilai.
                </p>
            </div>
        @endif

    </div>

    <!-- ===================================================================== -->
    <!-- DOKUMEN CETAK E-RAPOR RESMI A4 (KHUSUS SAAT PRINT / CTRL+P)           -->
    <!-- ===================================================================== -->
    <div id="dokumenCetakResmi" class="hidden bg-white text-black">

        <!-- KOP SURAT RESMI SEKOLAH -->
        <div class="flex items-center gap-4 border-b-4 border-double border-black pb-3 mb-4">
            <div class="w-20 h-20 shrink-0 flex items-center justify-center">
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="Logo SD Gembala Baik I Pontianak" class="w-20 h-20 object-contain">
                @else
                    <svg class="w-20 h-20" viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <ellipse cx="60" cy="60" rx="55" ry="57" stroke="#2c1810" stroke-width="3.5" fill="#fff"/>
                        <ellipse cx="60" cy="60" rx="41" ry="44" stroke="#2c1810" stroke-width="2" fill="#fff"/>
                        <text x="60" y="16" text-anchor="middle" font-size="8.5" font-weight="bold" fill="#2c1810">SD GEMBALA BAIK I</text>
                        <text x="60" y="111" text-anchor="middle" font-size="7.5" font-weight="bold" fill="#2c1810">PONTIANAK</text>
                        <text x="60" y="64" text-anchor="middle" font-size="15" font-weight="bold" fill="#2c1810">GB I</text>
                    </svg>
                @endif
            </div>

            <div class="flex-1 text-center pr-4">
                <p class="text-[11px] font-bold uppercase tracking-widest leading-tight">
                    Yayasan Pendidikan Gembala Baik Pontianak
                </p>
                <h1 class="text-[19px] font-black uppercase tracking-wide leading-tight mt-0.5">
                    Sekolah Dasar Swasta Gembala Baik 1
                </h1>
                <p class="text-[10.5px] font-semibold leading-snug mt-0.5">
                    Status: Terakreditasi "A" • Sistem Informasi Akademik &amp; e-Rapor Digital
                </p>
                <p class="text-[10px] leading-snug">
                    Jl. Jenderal Ahmad Yani, Kel. Bangka Belitung Laut, Kec. Pontianak Tenggara, Kota Pontianak, Kalimantan Barat
                </p>
            </div>
        </div>

        <!-- JUDUL RAPOR -->
        <div class="text-center mb-4">
            <h2 class="text-[13px] font-black uppercase tracking-wider underline">
                Laporan Capaian Hasil Belajar Peserta Didik (e-Rapor)
            </h2>
        </div>

        <!-- IDENTITAS PESERTA DIDIK -->
        <div class="grid grid-cols-2 gap-x-8 text-[11.5px] mb-4">
            <table class="w-full">
                <tr>
                    <td class="w-32 py-0.5 font-semibold">Nama Peserta Didik</td>
                    <td class="w-3 py-0.5">:</td>
                    <td class="py-0.5 font-bold uppercase">{{ $namaSiswa }}</td>
                </tr>
                <tr>
                    <td class="py-0.5 font-semibold">NIS / NISN</td>
                    <td class="py-0.5">:</td>
                    <td class="py-0.5 font-bold">{{ $nisnSiswa }}</td>
                </tr>
                <tr>
                    <td class="py-0.5 font-semibold">Kelas</td>
                    <td class="py-0.5">:</td>
                    <td class="py-0.5 font-bold">{{ $kelasSiswa }}</td>
                </tr>
            </table>

            <table class="w-full">
                <tr>
                    <td class="w-32 py-0.5 font-semibold">Nama Sekolah</td>
                    <td class="w-3 py-0.5">:</td>
                    <td class="py-0.5 font-bold">SD Swasta Gembala Baik 1</td>
                </tr>
                <tr>
                    <td class="py-0.5 font-semibold">Tahun Pelajaran</td>
                    <td class="py-0.5">:</td>
                    <td class="py-0.5 font-bold">{{ $labelTahunAjaran }}</td>
                </tr>
                <tr>
                    <td class="py-0.5 font-semibold">Semester</td>
                    <td class="py-0.5">:</td>
                    <td class="py-0.5 font-bold">{{ $semesterAktif }}</td>
                </tr>
            </table>
        </div>

        <!-- A. TABEL CAPAIAN NP, NK & NA -->
        <div class="mb-3.5">
            <p class="text-[11px] font-bold uppercase mb-1">A. Capaian Pengetahuan (NP) dan Keterampilan (NK)</p>
            <table class="w-full border-collapse border border-black text-[10.5px]">
                <thead>
                    <tr class="bg-gray-100 font-bold text-center uppercase">
                        <th rowspan="2" class="border border-black py-1.5 px-1 w-7">No</th>
                        <th rowspan="2" class="border border-black py-1.5 px-2 text-left">Mata Pelajaran</th>
                        <th rowspan="2" class="border border-black py-1.5 px-1 w-10">KKM</th>
                        <th colspan="2" class="border border-black py-1 px-1">NP</th>
                        <th colspan="2" class="border border-black py-1 px-1">NK</th>
                        <th colspan="2" class="border border-black py-1 px-1">NA</th>
                        <th rowspan="2" class="border border-black py-1.5 px-2 text-left w-[36%]">Deskripsi Capaian Kompetensi</th>
                    </tr>
                    <tr class="bg-gray-100 font-bold text-center text-[9.5px]">
                        <th class="border border-black py-0.5 px-1 w-10">Nilai</th>
                        <th class="border border-black py-0.5 px-1 w-9">Pred</th>
                        <th class="border border-black py-0.5 px-1 w-10">Nilai</th>
                        <th class="border border-black py-0.5 px-1 w-9">Pred</th>
                        <th class="border border-black py-0.5 px-1 w-10">Nilai</th>
                        <th class="border border-black py-0.5 px-1 w-9">Pred</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($daftarNilai as $idx => $row)
                        @php
                            $deskAutoCetak = $row->sudah_dinilai
                                ? 'Menunjukkan capaian ' . strtolower($row->keterangan_predikat) . ' pada mata pelajaran ' . $row->nama_mapel . '.'
                                : 'Menunggu penilaian guru mata pelajaran.';
                        @endphp
                        <tr>
                            <td class="border border-black py-1.5 px-1 text-center">{{ $idx + 1 }}</td>
                            <td class="border border-black py-1.5 px-2 font-bold">{{ $row->nama_mapel }}</td>
                            <td class="border border-black py-1.5 px-1 text-center">{{ $row->kkm }}</td>

                            <td class="border border-black py-1.5 px-1 text-center font-semibold">{{ $row->nilai_pengetahuan ?? '-' }}</td>
                            <td class="border border-black py-1.5 px-1 text-center font-semibold">{{ $row->predikat_p }}</td>

                            <td class="border border-black py-1.5 px-1 text-center font-semibold">{{ $row->nilai_keterampilan ?? '-' }}</td>
                            <td class="border border-black py-1.5 px-1 text-center font-semibold">{{ $row->predikat_k }}</td>

                            <td class="border border-black py-1.5 px-1 text-center font-bold bg-gray-50">{{ $row->nilai_akhir ?? '-' }}</td>
                            <td class="border border-black py-1.5 px-1 text-center font-bold bg-gray-50">{{ $row->predikat }}</td>

                            <td class="border border-black py-1.5 px-2 text-[10px] leading-snug">
                                @if($row->deskripsi_p !== '' || $row->deskripsi_k !== '')
                                    @if($row->deskripsi_p !== '')
                                        <p><strong>NP:</strong> {{ $row->deskripsi_p }}</p>
                                    @endif
                                    @if($row->deskripsi_k !== '')
                                        <p class="{{ $row->deskripsi_p !== '' ? 'mt-0.5' : '' }}"><strong>NK:</strong> {{ $row->deskripsi_k }}</p>
                                    @endif
                                @else
                                    <span>{{ $deskAutoCetak }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="border border-black py-5 text-center text-gray-500 italic">
                                Data nilai belum tersedia.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($daftarNilai->count() > 0)
                    <tfoot>
                        <tr class="bg-gray-50 font-bold text-center">
                            <td colspan="3" class="border border-black py-1 px-2 text-right uppercase text-[9.5px]">Jumlah Nilai</td>
                            <td colspan="2" class="border border-black py-1 px-1">{{ $jumlahNpCetak }}</td>
                            <td colspan="2" class="border border-black py-1 px-1">{{ $jumlahNkCetak }}</td>
                            <td colspan="2" class="border border-black py-1 px-1">{{ $jumlahNaCetak }}</td>
                            <td rowspan="2" class="border border-black py-1 px-2 text-left text-[9.5px] font-normal leading-snug">
                                <strong>Keterangan Singkatan:</strong><br>
                                <strong>NP</strong> = Nilai Pengetahuan • <strong>NK</strong> = Nilai Keterampilan<br>
                                <strong>NA</strong> = Nilai Akhir • <strong>KKM</strong> = Kriteria Ketuntasan Minimal
                            </td>
                        </tr>
                        <tr class="bg-gray-100 font-bold text-center">
                            <td colspan="3" class="border border-black py-1 px-2 text-right uppercase text-[9.5px]">Rata-Rata Nilai</td>
                            <td colspan="2" class="border border-black py-1 px-1">{{ $avgNpCetak }}</td>
                            <td colspan="2" class="border border-black py-1 px-1">{{ $avgNkCetak }}</td>
                            <td colspan="2" class="border border-black py-1 px-1">{{ $avgNaCetak }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        <!-- B. INTERVAL PREDIKAT, C. KETIDAKHADIRAN & D. CATATAN WALI KELAS -->
        <div class="grid grid-cols-12 gap-3 mb-4 avoid-break text-[10px]">
            <div class="col-span-4">
                <p class="font-bold uppercase mb-1">B. Interval Predikat</p>
                <table class="w-full border-collapse border border-black text-center">
                    <thead>
                        <tr class="bg-gray-100 font-bold">
                            <th class="border border-black py-0.5 px-1">Rentang</th>
                            <th class="border border-black py-0.5 px-1">Pred</th>
                            <th class="border border-black py-0.5 px-1">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td class="border border-black py-0.5 px-1">90 – 100</td><td class="border border-black py-0.5 px-1 font-bold">A</td><td class="border border-black py-0.5 px-1">Sangat Baik</td></tr>
                        <tr><td class="border border-black py-0.5 px-1">80 – 89</td><td class="border border-black py-0.5 px-1 font-bold">B</td><td class="border border-black py-0.5 px-1">Baik</td></tr>
                        <tr><td class="border border-black py-0.5 px-1">70 – 79</td><td class="border border-black py-0.5 px-1 font-bold">C</td><td class="border border-black py-0.5 px-1">Cukup</td></tr>
                        <tr><td class="border border-black py-0.5 px-1">&lt; 70</td><td class="border border-black py-0.5 px-1 font-bold">D</td><td class="border border-black py-0.5 px-1">Perlu Bimbingan</td></tr>
                    </tbody>
                </table>
            </div>

            <div class="col-span-3 flex flex-col">
                <p class="font-bold uppercase mb-1">C. Ketidakhadiran</p>
                <table class="w-full flex-1 border-collapse border border-black">
                    <tr>
                        <td class="border border-black py-1 px-2">Sakit</td>
                        <td class="border border-black py-1 px-2 text-center font-bold">{{ $sakitCount }} hari</td>
                    </tr>
                    <tr>
                        <td class="border border-black py-1 px-2">Izin</td>
                        <td class="border border-black py-1 px-2 text-center font-bold">{{ $izinCount }} hari</td>
                    </tr>
                    <tr>
                        <td class="border border-black py-1 px-2">Tanpa Ket.</td>
                        <td class="border border-black py-1 px-2 text-center font-bold">{{ $alphaCount }} hari</td>
                    </tr>
                </table>
            </div>

            <div class="col-span-5 flex flex-col">
                <p class="font-bold uppercase mb-1">D. Catatan Wali Kelas</p>
                <div class="flex-1 border border-black p-2 flex items-center">
                    <p class="leading-relaxed italic">
                        Terus pertahankan semangat belajar, kedisiplinan, dan keaktifan dalam mengikuti setiap kegiatan pembelajaran di kelas.
                    </p>
                </div>
            </div>
        </div>

        <!-- E. BLOK TANDA TANGAN RESMI -->
        <div class="avoid-break text-[11px] mt-4">
            <div class="grid grid-cols-3 gap-4 text-center items-start">
                <div>
                    <p>&nbsp;</p>
                    <p>Mengetahui,</p>
                    <p class="font-bold">Orang Tua / Wali Peserta Didik</p>
                    <div class="h-14"></div>
                    <p class="font-bold">( ...................................... )</p>
                </div>

                <div class="pt-4">
                    <p>Mengetahui,</p>
                    <p class="font-bold">Kepala SD Swasta Gembala Baik 1</p>
                    <div class="h-14"></div>
                    @if($namaKepsek !== '')
                        <p class="font-bold underline">{{ $namaKepsek }}</p>
                        @if($nipKepsek !== '')
                            <p class="text-[9.5px]">NIP/NUPTK. {{ $nipKepsek }}</p>
                        @endif
                    @else
                        <p class="font-bold">( ...................................... )</p>
                    @endif
                </div>

                <div>
                    <p>Pontianak, {{ $tanggalCetakIndo }}</p>
                    <p>&nbsp;</p>
                    <p class="font-bold">Wali Kelas {{ $kelasSiswa }}</p>
                    <div class="h-14"></div>
                    @if($namaWaliKelas !== '')
                        <p class="font-bold underline">{{ $namaWaliKelas }}</p>
                        @if($nipWaliKelas !== '')
                            <p class="text-[9.5px]">NIP/NUPTK. {{ $nipWaliKelas }}</p>
                        @endif
                    @else
                        <p class="font-bold">( ...................................... )</p>
                    @endif
                </div>
            </div>
        </div>

    </div>

</div>
@endsection
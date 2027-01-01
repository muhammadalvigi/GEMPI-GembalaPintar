@extends('layouts.ortu')

@section('title', 'Ringkasan Akademik')

@push('styles')
<style>
    @keyframes fadeInUp {
        0% { opacity: 0; transform: translateY(22px); }
        100% { opacity: 1; transform: translateY(0); }
    }
    .animate-fade-in-up {
        opacity: 0;
        animation: fadeInUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    @keyframes popIn {
        0% { opacity: 0; transform: scale(0.92) translateY(15px); }
        100% { opacity: 1; transform: scale(1) translateY(0); }
    }
    .animate-pop-in {
        opacity: 0;
        animation: popIn 0.55s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    @keyframes slideInRight {
        0% { opacity: 0; transform: translateX(25px); }
        100% { opacity: 1; transform: translateX(0); }
    }
    .animate-slide-right {
        opacity: 0;
        animation: slideInRight 0.65s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    @keyframes moveWelcome {
        0% { transform: translateY(0); opacity: 0.95; }
        50% { transform: translateY(-4px); opacity: 1; text-shadow: 0 0 12px rgba(255,255,255,0.4); }
        100% { transform: translateY(0); opacity: 0.95; }
    }
    .animate-welcome {
        display: inline-block;
        animation: moveWelcome 3s ease-in-out infinite;
    }

    .btn-hover-timbul {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    .btn-hover-timbul:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 24px -6px rgba(245, 158, 11, 0.2);
    }
</style>
@endpush

@section('content')
    @php
        $normalizeKelas = function ($val) {
            return trim(preg_replace('/^kelas\s*/i', '', trim((string) $val)));
        };

        // =================================================================
        // 0. TAHUN AJARAN AKTIF (ISOLASI DATA PER SEMESTER / TAHUN AJARAN)
        // =================================================================
        $taAktifObj = null;
        if (class_exists(\App\Models\TahunAjaran::class) && method_exists(\App\Models\TahunAjaran::class, 'aktif')) {
            $taAktifObj = \App\Models\TahunAjaran::aktif();
        }
        if (!$taAktifObj && \Illuminate\Support\Facades\Schema::hasTable('tahun_ajaran')) {
            $taAktifObj = \Illuminate\Support\Facades\DB::table('tahun_ajaran')->where('is_active', true)->orderByDesc('id')->first()
                ?? \Illuminate\Support\Facades\DB::table('tahun_ajaran')->orderByDesc('id')->first();
        }
        $ta        = $taAktifObj;
        $taAktifId = isset($taAktifObj->id) ? (int) $taAktifObj->id : null;

        $filterByTa = function ($query, string $table) use ($taAktifId) {
            if ($taAktifId !== null && \Illuminate\Support\Facades\Schema::hasColumn($table, 'tahun_ajaran_id')) {
                $query->where($table . '.tahun_ajaran_id', $taAktifId);
            }
            return $query;
        };

        $userLogin       = auth()->user();
        $siswaAktif      = $siswa ?? $userLogin;
        $namaSiswa       = !empty($siswaAktif->anak_name)
            ? $siswaAktif->anak_name
            : ($siswaAktif->name ?? ($userLogin->name ?? 'Siswa'));
        $kelasSiswa      = $siswaAktif->kelas ?? ($userLogin->kelas ?? '1');
        $kelasSiswaClean = $normalizeKelas($kelasSiswa);

        // 1. Resolusi Data Siswa & NIS/NISN
        $siswaTableId = !empty($siswaAktif->siswa_id) ? (int) $siswaAktif->siswa_id : null;
        $siswaModel   = null;
        if (class_exists(\App\Models\Siswa::class) && \Illuminate\Support\Facades\Schema::hasTable('siswas')) {
            $siswaModel = \App\Models\Siswa::where(function ($q) use ($userLogin, $siswaAktif, $namaSiswa) {
                if (\Illuminate\Support\Facades\Schema::hasColumn('siswas', 'user_id')) {
                    $q->orWhere('user_id', $siswaAktif->id ?? $userLogin->id);
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('siswas', 'nama')) {
                    $q->orWhereRaw('LOWER(TRIM(nama)) = ?', [strtolower(trim((string) $namaSiswa))]);
                } elseif (\Illuminate\Support\Facades\Schema::hasColumn('siswas', 'name')) {
                    $q->orWhereRaw('LOWER(TRIM(name)) = ?', [strtolower(trim((string) $namaSiswa))]);
                }
            })->first();

            if ($siswaModel && !$siswaTableId) {
                $siswaTableId = (int) $siswaModel->id;
            }
        }

        $nisnSiswa = collect([
            $siswaModel->nisn ?? null,
            $siswaModel->nis ?? null,
            $siswaModel->nomor_induk ?? null,
            $siswaAktif->nisn ?? null,
            $siswaAktif->nis ?? null,
            $siswaAktif->nomor_induk ?? null,
            $siswaAktif->username ?? null,
            $userLogin->nisn ?? null,
            $userLogin->nis ?? null,
            $userLogin->nomor_induk ?? null,
            $userLogin->username ?? null,
        ])->first(function ($v) {
            $val = trim((string) $v);
            return $val !== '' && $val !== '-' && $val !== '0' && strtolower($val) !== 'null';
        }) ?? '-';

        $targetUserId = (int) ($siswaAktif->id ?? $userLogin->id ?? 0);

        $linkedChildUsers = collect([$siswaAktif]);
        if (isset($siswas) && is_iterable($siswas)) {
            $linkedChildUsers = $linkedChildUsers->merge($siswas);
        }
        $userTblName = \Illuminate\Support\Facades\Schema::hasTable('user') ? 'user' : 'users';
        if (\Illuminate\Support\Facades\Schema::hasTable($userTblName)) {
            $parentEmail = trim((string) ($userLogin->email ?? ''));
            $hasOrtuIdCol = \Illuminate\Support\Facades\Schema::hasColumn($userTblName, 'ortu_id');
            if ($parentEmail !== '' || $hasOrtuIdCol) {
                $extraChildren = \Illuminate\Support\Facades\DB::table($userTblName)
                    ->whereIn('role', ['ortu', 'siswa'])
                    ->where(function ($q) use ($parentEmail, $hasOrtuIdCol, $userLogin) {
                        if ($parentEmail !== '') {
                            $q->orWhere('email', $parentEmail);
                        }
                        if ($hasOrtuIdCol && !empty($userLogin->id)) {
                            $q->orWhere('ortu_id', (int) $userLogin->id);
                        }
                    })
                    ->get();
                $linkedChildUsers = $linkedChildUsers->merge($extraChildren);
            }
        }
        $linkedChildUsers = $linkedChildUsers->filter()->unique('id')->values();
        $hasMultipleChildren = $linkedChildUsers->count() > 1;

        $childNameByUserId = [];
        $candidateNamesLower = [];
        foreach ($linkedChildUsers as $cu) {
            $cName = !empty($cu->anak_name) ? trim((string) $cu->anak_name) : trim((string) ($cu->name ?? 'Siswa'));
            $childNameByUserId[(int) $cu->id] = $cName;
            if ($cName !== '') $candidateNamesLower[] = mb_strtolower($cName);
            if (!empty($cu->name)) $candidateNamesLower[] = mb_strtolower(trim((string) $cu->name));
        }
        if ($namaSiswa !== '') $candidateNamesLower[] = mb_strtolower(trim((string) $namaSiswa));
        $candidateNamesLower = array_values(array_unique(array_filter($candidateNamesLower)));

        $possibleUserIds = array_values(array_unique(array_filter(array_map('intval', array_merge(
            [$targetUserId, (int) ($userLogin->id ?? 0), (int) ($siswaModel->user_id ?? 0)],
            $linkedChildUsers->pluck('id')->all()
        )))));

        $possibleSiswaIds = array_values(array_unique(array_filter(array_map('intval', array_merge(
            [$siswaTableId ?? 0, (int) ($siswaModel->id ?? 0), (int) ($userLogin->siswa_id ?? 0), $targetUserId],
            $linkedChildUsers->pluck('siswa_id')->all(),
            $possibleUserIds
        )))));

        $matchStudentRow = function ($row) use ($possibleUserIds, $possibleSiswaIds, $candidateNamesLower) {
            if (isset($row->user_id) && in_array((int) $row->user_id, $possibleUserIds, true)) return true;
            if (isset($row->siswa_id) && in_array((int) $row->siswa_id, $possibleSiswaIds, true)) return true;
            if (!empty($row->nama_siswa)) {
                $nm = mb_strtolower(trim((string) $row->nama_siswa));
                if (in_array($nm, $candidateNamesLower, true)) return true;
            }
            return false;
        };

        // 2. Hari Ini (Bahasa Indonesia)
        \Carbon\Carbon::setLocale('id');
        $mappingHari = [
            'Monday'    => 'Senin',
            'Tuesday'   => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday'  => 'Kamis',
            'Friday'    => 'Jumat',
            'Saturday'  => 'Sabtu',
            'Sunday'    => 'Minggu'
        ];
        $hariIni = $mappingHari[date('l')] ?? 'Senin';

        // 3. Jadwal Pelajaran Kelas Siswa (Terfilter Tahun Ajaran Aktif)
        $kelasIdToNama = \Illuminate\Support\Facades\Schema::hasTable('kelas')
            ? \Illuminate\Support\Facades\DB::table('kelas')->pluck('nama_kelas', 'id')->toArray()
            : [];

        $matchingKelasIds = [];
        foreach ($kelasIdToNama as $kId => $kNama) {
            if ($normalizeKelas($kNama) === $kelasSiswaClean) {
                $matchingKelasIds[] = (int) $kId;
            }
        }

        $qJadwalKelas = \App\Models\Jadwal::with(['kelas', 'guru']);
        $filterByTa($qJadwalKelas, 'jadwal');

        $jadwalKelasAll = $qJadwalKelas
            ->get()
            ->filter(function ($j) use ($kelasSiswaClean, $matchingKelasIds, $kelasIdToNama, $normalizeKelas) {
                if (!empty($j->kelas_id) && in_array((int) $j->kelas_id, $matchingKelasIds, true)) {
                    return true;
                }
                $namaK = $j->kelas->nama_kelas ?? ($kelasIdToNama[$j->kelas_id ?? 0] ?? ($j->kelas ?? ''));
                return $normalizeKelas($namaK) === $kelasSiswaClean;
            })
            ->sortBy('jam_mulai')
            ->values();

        $jadwalIdsKelasSiswa = $jadwalKelasAll->pluck('id')->map(fn ($v) => (int) $v)->toArray();

        $jadwalHariIni = $jadwalKelasAll->filter(function ($j) use ($hariIni) {
            return stripos((string) $j->hari, $hariIni) !== false;
        })->values();

        // 4. Nama Wali Kelas
        $waliKelasUser = \App\Models\User::where('role', 'guru')
            ->get()
            ->first(fn ($g) => $normalizeKelas($g->wali_kelas ?? '') === $kelasSiswaClean);
        $waliKelasObj  = $jadwalKelasAll->first();
        $namaWaliKelas = $waliKelasUser->name
            ?? ($waliKelasObj && $waliKelasObj->guru ? $waliKelasObj->guru->name : 'Tim Pengajar SD Gembala Baik 1');

        // 5. Sinkronisasi Tugas Kelas & Progres Pengumpulan Siswa (Terfilter Tahun Ajaran Aktif)
        $resolveTaskForStudentClass = function ($row) use ($jadwalIdsKelasSiswa, $matchingKelasIds, $kelasIdToNama, $kelasSiswaClean, $normalizeKelas) {
            $jid = (int) ($row->jadwal_id ?? 0);
            if ($jid > 0 && in_array($jid, $jadwalIdsKelasSiswa, true)) {
                return true;
            }
            if (!empty($row->kelas_id)) {
                if (in_array((int) $row->kelas_id, $matchingKelasIds, true)) return true;
                if (isset($kelasIdToNama[$row->kelas_id]) && $normalizeKelas($kelasIdToNama[$row->kelas_id]) === $kelasSiswaClean) return true;
            }
            if (!empty($row->kelas) && $normalizeKelas($row->kelas) === $kelasSiswaClean) {
                return true;
            }
            return false;
        };

        $daftarTugasKelas  = collect();
        $daftarMateriKelas = collect();

        foreach (['tugas', 'penugasans', 'penugasan'] as $tugasTbl) {
            if (\Illuminate\Support\Facades\Schema::hasTable($tugasTbl)) {
                $qTgs = \Illuminate\Support\Facades\DB::table($tugasTbl)->orderByDesc('id');
                $filterByTa($qTgs, $tugasTbl);
                foreach ($qTgs->get() as $tRow) {
                    if ($resolveTaskForStudentClass($tRow)) {
                        $tRow->_source_table = $tugasTbl;
                        $daftarTugasKelas->push($tRow);
                    }
                }
            }
        }

        foreach (['materis', 'materi', 'bahan_ajars', 'bahan_ajar'] as $materiTbl) {
            if (\Illuminate\Support\Facades\Schema::hasTable($materiTbl)) {
                $qMtr = \Illuminate\Support\Facades\DB::table($materiTbl)->orderByDesc('id');
                $filterByTa($qMtr, $materiTbl);
                foreach ($qMtr->get() as $mRow) {
                    if ($resolveTaskForStudentClass($mRow)) {
                        $mRow->_source_table = $materiTbl;
                        $daftarMateriKelas->push($mRow);
                    }
                }
            }
        }

        foreach (['materi_tugas', 'moduls', 'modul'] as $combTbl) {
            if (\Illuminate\Support\Facades\Schema::hasTable($combTbl)) {
                $hasTipeCol     = \Illuminate\Support\Facades\Schema::hasColumn($combTbl, 'tipe');
                $hasJenisCol    = \Illuminate\Support\Facades\Schema::hasColumn($combTbl, 'jenis');
                $hasKategoriCol = \Illuminate\Support\Facades\Schema::hasColumn($combTbl, 'kategori');

                $qComb = \Illuminate\Support\Facades\DB::table($combTbl)->orderByDesc('id');
                $filterByTa($qComb, $combTbl);

                foreach ($qComb->get() as $cRow) {
                    if (!$resolveTaskForStudentClass($cRow)) continue;
                    $cRow->_source_table = $combTbl;
                    $typeStr = mb_strtolower(trim((string) (
                        ($hasTipeCol ? $cRow->tipe : null)
                        ?? ($hasJenisCol ? $cRow->jenis : null)
                        ?? ($hasKategoriCol ? $cRow->kategori : null)
                        ?? ''
                    )));
                    $isTask = str_contains($typeStr, 'tugas') || !empty($cRow->deadline) || !empty($cRow->batas_waktu) || !empty($cRow->tenggat_waktu);
                    if ($isTask) {
                        $daftarTugasKelas->push($cRow);
                    } else {
                        $daftarMateriKelas->push($cRow);
                    }
                }
            }
        }

        $semuaItemTugasKelas = $daftarTugasKelas->isNotEmpty() ? $daftarTugasKelas : $daftarMateriKelas;
        $totalTugasKelasCount = $semuaItemTugasKelas->count();

        // Cek pengumpulan tugas siswa (Terfilter Tahun Ajaran Aktif)
        $kumpulSiswaRows = collect();
        $hasTugasIdColKumpul       = false;
        $hasMateriIdColKumpul      = false;
        $hasMateriTugasIdColKumpul = false;
        if (\Illuminate\Support\Facades\Schema::hasTable('pengumpulan_tugas')) {
            $hasTugasIdColKumpul       = \Illuminate\Support\Facades\Schema::hasColumn('pengumpulan_tugas', 'tugas_id');
            $hasMateriIdColKumpul      = \Illuminate\Support\Facades\Schema::hasColumn('pengumpulan_tugas', 'materi_id');
            $hasMateriTugasIdColKumpul = \Illuminate\Support\Facades\Schema::hasColumn('pengumpulan_tugas', 'materi_tugas_id');

            $qKumpul = \Illuminate\Support\Facades\DB::table('pengumpulan_tugas');
            $filterByTa($qKumpul, 'pengumpulan_tugas');

            $kumpulSiswaRows = $qKumpul->get()
                ->filter(function ($kp) use ($matchStudentRow, $jadwalIdsKelasSiswa) {
                    if (!$matchStudentRow($kp)) return false;
                    if (!empty($jadwalIdsKelasSiswa) && isset($kp->jadwal_id) && (int) $kp->jadwal_id > 0) {
                        return in_array((int) $kp->jadwal_id, $jadwalIdsKelasSiswa, true);
                    }
                    return true;
                })
                ->values();
        }

        $submittedTaskIds = [];
        if ($hasTugasIdColKumpul && $kumpulSiswaRows->whereNotNull('tugas_id')->count() > 0) {
            $submittedTaskIds = $kumpulSiswaRows->pluck('tugas_id')->filter()->map(fn ($v) => (int) $v)->unique()->values()->toArray();
            $tugasSelesaiSiswaCount = count($submittedTaskIds);
        } elseif ($hasMateriIdColKumpul && $kumpulSiswaRows->whereNotNull('materi_id')->count() > 0) {
            $submittedTaskIds = $kumpulSiswaRows->pluck('materi_id')->filter()->map(fn ($v) => (int) $v)->unique()->values()->toArray();
            $tugasSelesaiSiswaCount = count($submittedTaskIds);
        } elseif ($hasMateriTugasIdColKumpul && $kumpulSiswaRows->whereNotNull('materi_tugas_id')->count() > 0) {
            $submittedTaskIds = $kumpulSiswaRows->pluck('materi_tugas_id')->filter()->map(fn ($v) => (int) $v)->unique()->values()->toArray();
            $tugasSelesaiSiswaCount = count($submittedTaskIds);
        } else {
            $tugasSelesaiSiswaCount = $kumpulSiswaRows->count();
        }

        $tugasBelumDikerjakanCount = max(0, $totalTugasKelasCount - $tugasSelesaiSiswaCount);
        $tugasMenungguNilaiCount   = $kumpulSiswaRows->filter(function ($kp) {
            $hasNp = isset($kp->nilai_pengetahuan) && $kp->nilai_pengetahuan !== '' && $kp->nilai_pengetahuan !== null;
            $hasNk = isset($kp->nilai_keterampilan) && $kp->nilai_keterampilan !== '' && $kp->nilai_keterampilan !== null;
            $hasN  = isset($kp->nilai) && $kp->nilai !== '' && $kp->nilai !== null;
            return !$hasNp && !$hasNk && !$hasN;
        })->count();

        if ($totalTugasKelasCount === 0) {
            $tugasAktifCount = 0;
            $labelTugasDasbor = 'Belum Ada Tugas';
            $warnaTugasDasbor = 'text-slate-400';
        } elseif ($tugasBelumDikerjakanCount > 0) {
            $tugasAktifCount = $tugasBelumDikerjakanCount;
            $labelTugasDasbor = $tugasBelumDikerjakanCount . ' Belum Dikerjakan (' . $tugasSelesaiSiswaCount . '/' . $totalTugasKelasCount . ')';
            $warnaTugasDasbor = 'text-amber-600';
        } elseif ($tugasMenungguNilaiCount > 0) {
            $tugasAktifCount = $tugasMenungguNilaiCount;
            $labelTugasDasbor = 'Menunggu Dinilai (' . $tugasSelesaiSiswaCount . '/' . $totalTugasKelasCount . ')';
            $warnaTugasDasbor = 'text-blue-600';
        } else {
            $tugasAktifCount = 0;
            $labelTugasDasbor = 'Semua Tuntas (' . $tugasSelesaiSiswaCount . '/' . $totalTugasKelasCount . ')';
            $warnaTugasDasbor = 'text-emerald-600';
        }

        // 6. Data Penilaian dari penilaian_k13, pengumpulan_tugas & nilais (Terfilter Tahun Ajaran Aktif)
        $penilaianK13List = collect();
        $hasMapelIdCol    = false;
        if (\Illuminate\Support\Facades\Schema::hasTable('penilaian_k13')) {
            $hasUserIdCol    = \Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'user_id');
            $hasSiswaIdCol   = \Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'siswa_id');
            $hasNamaSiswaCol = \Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'nama_siswa');
            $hasNisnCol      = \Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'nisn');
            $hasMapelIdCol   = \Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'mapel_id');

            $qK13 = \Illuminate\Support\Facades\DB::table('penilaian_k13')
                ->where(function ($q) use ($possibleUserIds, $possibleSiswaIds, $candidateNamesLower, $nisnSiswa, $hasUserIdCol, $hasSiswaIdCol, $hasNamaSiswaCol, $hasNisnCol) {
                    if ($hasUserIdCol && !empty($possibleUserIds)) $q->orWhereIn('user_id', $possibleUserIds);
                    if ($hasSiswaIdCol && !empty($possibleSiswaIds)) $q->orWhereIn('siswa_id', $possibleSiswaIds);
                    if ($hasNisnCol && $nisnSiswa !== '-') $q->orWhere('nisn', $nisnSiswa);
                    if ($hasNamaSiswaCol && !empty($candidateNamesLower)) {
                        foreach ($candidateNamesLower as $nmLow) {
                            $q->orWhereRaw('LOWER(TRIM(nama_siswa)) = ?', [$nmLow]);
                        }
                    }
                });
            $filterByTa($qK13, 'penilaian_k13');

            $penilaianK13List = $qK13->orderByDesc('id')->get();
        }

        $extractNilaiValidDasbor = function ($record) {
            if (!$record) return null;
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
                        if ($v !== null && $v !== '' && is_numeric($v)) $hasAnyInput = true;
                    });
                    if (!$hasAnyInput) return null;
                    return count($kdScores) > 0 ? round(array_sum($kdScores) / count($kdScores)) : 0.0;
                }
                return $val;
            }
            return count($kdScores) > 0 ? round(array_sum($kdScores) / count($kdScores)) : null;
        };

        $mapelDasborMap = collect();
        $jadwalMapelLabelById = [];
        foreach ($jadwalKelasAll as $j) {
            $mapelObj = (!empty($j->mapel_id) && class_exists(\App\Models\MataPelajaran::class))
                ? \App\Models\MataPelajaran::find($j->mapel_id)
                : null;
            $namaMpl = !empty($j->mata_pelajaran) ? $j->mata_pelajaran : ($mapelObj->nama_mapel ?? 'Mata Pelajaran');
            $jadwalMapelLabelById[(int) $j->id] = $namaMpl;

            $key = strtolower(trim($namaMpl));
            if (!$mapelDasborMap->has($key)) {
                $mapelDasborMap->put($key, [
                    'mapel_id'   => $j->mapel_id ?? ($mapelObj->id ?? null),
                    'jadwal_ids' => [(int) $j->id],
                    'nama_mapel' => $namaMpl,
                    'kkm'        => $mapelObj->kkm ?? 75,
                    'nama_guru'  => $j->guru->name ?? '-',
                ]);
            } else {
                $ex = $mapelDasborMap->get($key);
                $ex['jadwal_ids'][] = (int) $j->id;
                $mapelDasborMap->put($key, $ex);
            }
        }

        $ringkasanMapelDasbor = $mapelDasborMap->values()->map(function ($m) use ($penilaianK13List, $kumpulSiswaRows, $extractNilaiValidDasbor, $hasMapelIdCol) {
            $match = function ($n) use ($m, $hasMapelIdCol) {
                if (in_array((int) ($n->jadwal_id ?? 0), $m['jadwal_ids'], true)) return true;
                if ($hasMapelIdCol && !empty($m['mapel_id']) && (int) ($n->mapel_id ?? 0) === (int) $m['mapel_id']) return true;
                return false;
            };
            $recP = $penilaianK13List->first(fn ($n) => $match($n) && ($n->jenis === 'pengetahuan'));
            $recK = $penilaianK13List->first(fn ($n) => $match($n) && ($n->jenis === 'keterampilan'));

            $np = $extractNilaiValidDasbor($recP);
            $nk = $extractNilaiValidDasbor($recK);

            if ($np === null && $kumpulSiswaRows->isNotEmpty()) {
                $kpMatch = $kumpulSiswaRows->filter(fn ($kp) => in_array((int) ($kp->jadwal_id ?? 0), $m['jadwal_ids'], true));
                $kpNpVals = [];
                foreach ($kpMatch as $kp) {
                    $vNp = $kp->nilai_pengetahuan ?? (($kp->nilai_keterampilan === null && $kp->nilai !== null) ? $kp->nilai : null);
                    if ($vNp !== null && $vNp !== '' && is_numeric($vNp)) $kpNpVals[] = (float) $vNp;
                }
                if (!empty($kpNpVals)) $np = round(array_sum($kpNpVals) / count($kpNpVals), 1);
            }
            if ($nk === null && $kumpulSiswaRows->isNotEmpty()) {
                $kpMatch = $kumpulSiswaRows->filter(fn ($kp) => in_array((int) ($kp->jadwal_id ?? 0), $m['jadwal_ids'], true));
                $kpNkVals = [];
                foreach ($kpMatch as $kp) {
                    if (isset($kp->nilai_keterampilan) && $kp->nilai_keterampilan !== '' && is_numeric($kp->nilai_keterampilan)) {
                        $kpNkVals[] = (float) $kp->nilai_keterampilan;
                    }
                }
                if (!empty($kpNkVals)) $nk = round(array_sum($kpNkVals) / count($kpNkVals), 1);
            }

            $na = ($np !== null && $nk !== null) ? round(($np + $nk) / 2, 1) : ($np ?? $nk);

            $pred = '-';
            if ($na !== null) {
                $pred = $na >= 90 ? 'A' : ($na >= 80 ? 'B' : ($na >= 70 ? 'C' : 'D'));
            }

            return (object) [
                'nama_mapel' => $m['nama_mapel'],
                'nama_guru'  => $m['nama_guru'],
                'kkm'        => $m['kkm'],
                'np'         => $np,
                'nk'         => $nk,
                'na'         => $na,
                'predikat'   => $pred,
                'tuntas'     => $na !== null ? ($na >= (float) $m['kkm']) : null,
            ];
        });

        $mapelDinilaiDasbor = $ringkasanMapelDasbor->whereNotNull('na');
        $nilaiModelTable    = (new \App\Models\Nilai)->getTable();
        $qLegacyNilai       = \App\Models\Nilai::whereIn('user_id', $possibleUserIds)->where('nilai_tugas', '>', 0);
        $filterByTa($qLegacyNilai, $nilaiModelTable);
        $rataRataLegacy     = $qLegacyNilai->avg('nilai_tugas');

        $rataRataNilai = $mapelDinilaiDasbor->count() > 0
            ? number_format($mapelDinilaiDasbor->avg('na'), 1)
            : ($rataRataLegacy ? number_format($rataRataLegacy, 1) : '0.0');

        $nilaiNumericDasbor = (float) $rataRataNilai;
        if ($nilaiNumericDasbor <= 0) {
            $predikatRataDasbor = 'Belum Dinilai';
            $warnaNilaiDasbor    = 'text-slate-400';
        } elseif ($nilaiNumericDasbor >= 90) {
            $predikatRataDasbor = 'Predikat A';
            $warnaNilaiDasbor    = 'text-orange-600';
        } elseif ($nilaiNumericDasbor >= 80) {
            $predikatRataDasbor = 'Predikat B';
            $warnaNilaiDasbor    = 'text-blue-600';
        } elseif ($nilaiNumericDasbor >= 70) {
            $predikatRataDasbor = 'Predikat C';
            $warnaNilaiDasbor    = 'text-amber-600';
        } else {
            $predikatRataDasbor = 'Predikat D';
            $warnaNilaiDasbor    = 'text-rose-600';
        }

        // 7. Data Kehadiran Siswa Bulan Ini (Terfilter Tahun Ajaran Aktif)
        $hadirBulanIni = 0;
        $sakitBulanIni = 0;
        $izinBulanIni  = 0;
        $alphaBulanIni = 0;

        foreach (['absensis', 'absensi', 'absensi_siswa', 'kehadirans', 'kehadiran'] as $absTbl) {
            if (!\Illuminate\Support\Facades\Schema::hasTable($absTbl)) continue;

            $absCols        = \Illuminate\Support\Facades\Schema::getColumnListing($absTbl);
            $hasAbsUserId   = in_array('user_id', $absCols, true);
            $hasAbsSiswaId  = in_array('siswa_id', $absCols, true);
            $hasAbsNama     = in_array('nama_siswa', $absCols, true);
            $hasAbsTanggal  = in_array('tanggal', $absCols, true);
            $hasAbsCreated  = in_array('created_at', $absCols, true);

            $bulanIni = date('m');
            $tahunIni = date('Y');

            $absQuery = \Illuminate\Support\Facades\DB::table($absTbl)
                ->where(function ($q) use ($hasAbsUserId, $hasAbsSiswaId, $hasAbsNama, $possibleUserIds, $possibleSiswaIds, $candidateNamesLower) {
                    if ($hasAbsUserId && !empty($possibleUserIds)) {
                        $q->orWhereIn('user_id', $possibleUserIds);
                    }
                    if ($hasAbsSiswaId && !empty($possibleSiswaIds)) {
                        $q->orWhereIn('siswa_id', $possibleSiswaIds);
                    }
                    if ($hasAbsNama && !empty($candidateNamesLower)) {
                        foreach ($candidateNamesLower as $nmLow) {
                            $q->orWhereRaw('LOWER(TRIM(nama_siswa)) = ?', [$nmLow]);
                        }
                    }
                });

            $filterByTa($absQuery, $absTbl);

            if ($hasAbsTanggal) {
                $absQuery->whereMonth('tanggal', $bulanIni)->whereYear('tanggal', $tahunIni);
            } elseif ($hasAbsCreated) {
                $absQuery->whereMonth('created_at', $bulanIni)->whereYear('created_at', $tahunIni);
            }

            foreach ($absQuery->get() as $ab) {
                $st = strtolower(trim((string) ($ab->status ?? ($ab->keterangan ?? ''))));
                if (in_array($st, ['hadir', 'h'], true)) $hadirBulanIni++;
                elseif (in_array($st, ['sakit', 's'], true)) $sakitBulanIni++;
                elseif (in_array($st, ['izin', 'i'], true)) $izinBulanIni++;
                elseif (in_array($st, ['alpha', 'alpa', 'a', 'tanpa keterangan'], true)) $alphaBulanIni++;
            }
            break;
        }

        $totalAbsenBulanIni = $hadirBulanIni + $sakitBulanIni + $izinBulanIni + $alphaBulanIni;
        if ($totalAbsenBulanIni === 0) {
            $persenKehadiran     = 0;
            $labelKehadiran      = 'Belum Ada Data';
            $warnaLabelKehadiran = 'text-slate-400';
            $ikonKehadiran       = 'fa-minus';
        } else {
            $persenKehadiran = (int) round(($hadirBulanIni / $totalAbsenBulanIni) * 100);
            if ($persenKehadiran >= 90) {
                $labelKehadiran      = 'Sangat Baik';
                $warnaLabelKehadiran = 'text-emerald-600';
                $ikonKehadiran       = 'fa-arrow-up';
            } elseif ($persenKehadiran >= 75) {
                $labelKehadiran      = 'Baik';
                $warnaLabelKehadiran = 'text-blue-600';
                $ikonKehadiran       = 'fa-check';
            } else {
                $labelKehadiran      = 'Perlu Perhatian';
                $warnaLabelKehadiran = 'text-rose-600';
                $ikonKehadiran       = 'fa-arrow-down';
            }
        }

        // 8. Kumpulkan Catatan Perilaku & Evaluasi KHUSUS Tahun Ajaran Aktif
        $daftarCatatanPerilaku = collect();
        $seenNoteKeys = [];
        $noteColumnCandidates = ['catatan_perilaku', 'catatan', 'catatan_guru', 'catatan_evaluasi', 'evaluasi', 'keterangan'];
        $hasScopedNoteTable = false;

        foreach (['nilais', 'nilai'] as $nilaiTableName) {
            if (!\Illuminate\Support\Facades\Schema::hasTable($nilaiTableName)) continue;

            $cols            = \Illuminate\Support\Facades\Schema::getColumnListing($nilaiTableName);
            $hasNilaiUserId  = in_array('user_id', $cols, true);
            $hasNilaiSiswaId = in_array('siswa_id', $cols, true);
            $hasNilaiNama    = in_array('nama_siswa', $cols, true);
            $hasNilaiNisn    = in_array('nisn', $cols, true);
            $hasNilaiGuruId  = in_array('guru_id', $cols, true);
            $hasNilaiUpdated = in_array('updated_at', $cols, true);
            $activeNoteCols  = array_values(array_intersect($noteColumnCandidates, $cols));

            if (empty($activeNoteCols)) continue;
            if (in_array('tahun_ajaran_id', $cols, true)) {
                $hasScopedNoteTable = true;
            }

            $qCatatan = \Illuminate\Support\Facades\DB::table($nilaiTableName)
                ->where(function ($q) use ($hasNilaiUserId, $hasNilaiSiswaId, $hasNilaiNama, $hasNilaiNisn, $possibleUserIds, $possibleSiswaIds, $candidateNamesLower, $nisnSiswa) {
                    if ($hasNilaiUserId && !empty($possibleUserIds)) {
                        $q->orWhereIn('user_id', $possibleUserIds);
                    }
                    if ($hasNilaiSiswaId && !empty($possibleSiswaIds)) {
                        $q->orWhereIn('siswa_id', $possibleSiswaIds);
                    }
                    if ($hasNilaiNisn && $nisnSiswa !== '-') {
                        $q->orWhere('nisn', $nisnSiswa);
                    }
                    if ($hasNilaiNama && !empty($candidateNamesLower)) {
                        foreach ($candidateNamesLower as $nmLow) {
                            $q->orWhereRaw('LOWER(TRIM(nama_siswa)) = ?', [$nmLow]);
                        }
                    }
                });

            // Filter ketat berdasarkan Tahun Ajaran Aktif agar catatan semester lama teriset saat ganti TA
            $filterByTa($qCatatan, $nilaiTableName);

            if ($hasNilaiUpdated) {
                $qCatatan->orderByDesc('updated_at');
            }
            $rowsCatatan = $qCatatan->orderByDesc('id')->get();

            $guruIdsCatatan = $hasNilaiGuruId
                ? $rowsCatatan->pluck('guru_id')->filter()->unique()->values()->toArray()
                : [];
            $gurusCatatanMap = !empty($guruIdsCatatan)
                ? \App\Models\User::whereIn('id', $guruIdsCatatan)->get()->keyBy('id')
                : collect();

            foreach ($rowsCatatan as $rowCat) {
                $rawSegments = [];
                foreach ($activeNoteCols as $cName) {
                    $val = trim((string) ($rowCat->{$cName} ?? ''));
                    if ($val !== '') {
                        $rawSegments[] = $val;
                    }
                }
                if (empty($rawSegments)) continue;

                $guruObj = ($hasNilaiGuruId && !empty($rowCat->guru_id))
                    ? $gurusCatatanMap->get((int) $rowCat->guru_id)
                    : null;

                $namaPengirim = $guruObj->name ?? $namaWaliKelas;
                $peranPengirim = !empty($guruObj->mata_pelajaran)
                    ? 'Guru ' . trim(explode(',', (string) $guruObj->mata_pelajaran)[0])
                    : 'Wali Kelas ' . $kelasSiswaClean;

                $rowUid = (int) ($rowCat->user_id ?? $rowCat->siswa_id ?? 0);
                $namaAnakLabel = $childNameByUserId[$rowUid] ?? $namaSiswa;

                $tanggalRaw = $rowCat->updated_at ?? $rowCat->created_at ?? null;
                $tanggalLabel = $tanggalRaw
                    ? \Carbon\Carbon::parse($tanggalRaw)->translatedFormat('d M Y')
                    : 'Semester Aktif';

                foreach ($rawSegments as $seg) {
                    foreach (preg_split('/\r\n|\r|\n|\s*•\s*/', $seg) as $part) {
                        $cleanNote = trim($part);
                        if ($cleanNote === '') continue;
                        $dedupKey = $rowUid . '|' . mb_strtolower($cleanNote);
                        if (in_array($dedupKey, $seenNoteKeys, true)) continue;
                        $seenNoteKeys[] = $dedupKey;

                        $daftarCatatanPerilaku->push((object) [
                            'isi'       => $cleanNote,
                            'pengirim'  => $namaPengirim,
                            'peran'     => $peranPengirim,
                            'nama_anak' => $namaAnakLabel,
                            'tanggal'   => $tanggalLabel,
                        ]);
                    }
                }
            }
        }

        // Ambil juga catatan wali dari tabel nilai_rapor khusus Tahun Ajaran Aktif (jika ada)
        if (\Illuminate\Support\Facades\Schema::hasTable('nilai_rapor') && \Illuminate\Support\Facades\Schema::hasColumn('nilai_rapor', 'catatan_wali')) {
            $qRaporCat = \Illuminate\Support\Facades\DB::table('nilai_rapor')
                ->where(function ($q) use ($possibleUserIds, $possibleSiswaIds) {
                    if (\Illuminate\Support\Facades\Schema::hasColumn('nilai_rapor', 'user_id') && !empty($possibleUserIds)) {
                        $q->orWhereIn('user_id', $possibleUserIds);
                    }
                    if (\Illuminate\Support\Facades\Schema::hasColumn('nilai_rapor', 'siswa_id') && !empty($possibleSiswaIds)) {
                        $q->orWhereIn('siswa_id', $possibleSiswaIds);
                    }
                });
            $filterByTa($qRaporCat, 'nilai_rapor');

            foreach ($qRaporCat->orderByDesc('id')->get() as $rCatRow) {
                $txtWali = trim((string) ($rCatRow->catatan_wali ?? ''));
                if ($txtWali === '') continue;
                $rUid = (int) ($rCatRow->user_id ?? $rCatRow->siswa_id ?? 0);
                $namaAnakR = $childNameByUserId[$rUid] ?? $namaSiswa;
                $tglR = !empty($rCatRow->updated_at)
                    ? \Carbon\Carbon::parse($rCatRow->updated_at)->translatedFormat('d M Y')
                    : 'Semester Aktif';

                foreach (preg_split('/\r\n|\r|\n|\s*•\s*/', $txtWali) as $partR) {
                    $cleanR = trim($partR);
                    if ($cleanR === '') continue;
                    $dedupKey = $rUid . '|' . mb_strtolower($cleanR);
                    if (in_array($dedupKey, $seenNoteKeys, true)) continue;
                    $seenNoteKeys[] = $dedupKey;

                    $daftarCatatanPerilaku->push((object) [
                        'isi'       => $cleanR,
                        'pengirim'  => $namaWaliKelas,
                        'peran'     => 'Wali Kelas ' . $kelasSiswaClean,
                        'nama_anak' => $namaAnakR,
                        'tanggal'   => $tglR,
                    ]);
                }
            }
        }

        // Fallback ke tabel user hanya jika tabel nilais belum memiliki kolom tahun_ajaran_id
        if (!$hasScopedNoteTable) {
            foreach ($linkedChildUsers as $cuRow) {
                foreach (['catatan_perilaku', 'catatan', 'catatan_guru'] as $uCol) {
                    $uNote = trim((string) ($cuRow->{$uCol} ?? ''));
                    if ($uNote === '') continue;
                    $cName = !empty($cuRow->anak_name) ? trim((string) $cuRow->anak_name) : trim((string) ($cuRow->name ?? $namaSiswa));
                    foreach (preg_split('/\r\n|\r|\n|\s*•\s*/', $uNote) as $partU) {
                        $cleanU = trim($partU);
                        if ($cleanU === '') continue;
                        $dedupKey = ((int) $cuRow->id) . '|' . mb_strtolower($cleanU);
                        if (in_array($dedupKey, $seenNoteKeys, true)) continue;
                        $seenNoteKeys[] = $dedupKey;

                        $daftarCatatanPerilaku->push((object) [
                            'isi'       => $cleanU,
                            'pengirim'  => $namaWaliKelas,
                            'peran'     => 'Wali Kelas ' . $kelasSiswaClean,
                            'nama_anak' => $cName,
                            'tanggal'   => 'Semester Aktif',
                        ]);
                    }
                }
            }
        }

        // Catatan deskripsi dari penilaian_k13 (sudah terfilter Tahun Ajaran Aktif)
        foreach ($penilaianK13List as $k13Item) {
            $desk = trim((string) ($k13Item->deskripsi ?? ''));
            if ($desk === '') continue;

            $jid = (int) ($k13Item->jadwal_id ?? 0);
            $mapelLabel = $jadwalMapelLabelById[$jid] ?? ($k13Item->mata_pelajaran ?? 'Evaluasi Mapel');
            $jenisLabel = !empty($k13Item->jenis) ? ucfirst(trim((string) $k13Item->jenis)) : '';
            $peranLabel = $jenisLabel !== '' ? ($mapelLabel . ' (' . $jenisLabel . ')') : $mapelLabel;

            $k13Uid = (int) ($k13Item->user_id ?? $k13Item->siswa_id ?? 0);
            $namaAnakK13 = $childNameByUserId[$k13Uid] ?? (!empty($k13Item->nama_siswa) ? $k13Item->nama_siswa : $namaSiswa);

            $tglK13 = !empty($k13Item->updated_at)
                ? \Carbon\Carbon::parse($k13Item->updated_at)->translatedFormat('d M Y')
                : 'Semester Aktif';

            foreach (preg_split('/\r\n|\r|\n|\s*•\s*/', $desk) as $partK13) {
                $cleanK13 = trim($partK13);
                if ($cleanK13 === '') continue;
                $dedupKey = $k13Uid . '|' . mb_strtolower($cleanK13);
                if (in_array($dedupKey, $seenNoteKeys, true)) continue;
                $seenNoteKeys[] = $dedupKey;

                $daftarCatatanPerilaku->push((object) [
                    'isi'       => $cleanK13,
                    'pengirim'  => $namaWaliKelas,
                    'peran'     => $peranLabel,
                    'nama_anak' => $namaAnakK13,
                    'tanggal'   => $tglK13,
                ]);
            }
        }
    @endphp

<div class="max-w-7xl mx-auto space-y-6">
    
    <!-- ========================================================= -->
    <!-- BANNER UTAMA                                              -->
    <!-- ========================================================= -->
    <div class="relative bg-gradient-to-r from-amber-500 via-orange-500 to-amber-500 rounded-[2.5rem] p-8 lg:p-10 shadow-xl shadow-amber-500/20 overflow-hidden animate-fade-in-up" style="animation-delay: 50ms;">
        <div class="absolute top-0 right-0 w-72 h-72 bg-white/10 rounded-full blur-3xl animate-pulse"></div>
        <div class="absolute -bottom-10 left-10 w-40 h-40 bg-orange-300/20 rounded-full blur-2xl"></div>
        
        <div class="relative z-10 flex flex-col xl:flex-row justify-between items-start xl:items-center gap-8">
            
            <div class="animate-fade-in-up" style="animation-delay: 150ms;">
                <div class="flex flex-wrap items-center gap-2.5 mb-3">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/20 text-white text-[10px] font-black uppercase tracking-widest backdrop-blur-md border border-white/25">
                        <i class="fas fa-graduation-cap"></i> Portal Akademik Siswa
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 text-white text-[10px] font-extrabold tracking-wider backdrop-blur-md border border-white/20">
                        <i class="fas fa-id-card"></i> NIS/NISN: {{ $nisnSiswa }}
                    </span>
                </div>

                <h1 class="text-3xl lg:text-4xl font-black text-white tracking-tight leading-tight drop-shadow-sm mb-3">
                    <span class="animate-welcome block">Selamat datang,</span>
                    {{ $namaSiswa }}!
                </h1>
                
                <p class="text-amber-50 text-sm font-medium max-w-xl opacity-95 leading-relaxed mt-2">
                    Pantau perkembangan belajar, kehadiran, jadwal pelajaran, serta catatan evaluasi guru untuk <strong>{{ $namaSiswa }}</strong> (NISN: <strong>{{ $nisnSiswa }}</strong>) di Kelas <strong>{{ $kelasSiswaClean }}</strong>.
                </p>
            </div>

            <div class="flex flex-col gap-3 w-full xl:w-auto shrink-0 animate-slide-right" style="animation-delay: 250ms;">
                <div class="bg-white/15 backdrop-blur-md px-6 py-4 rounded-2xl border border-white/30 text-center shadow-sm">
                    <p class="text-[10px] font-bold text-amber-100 uppercase tracking-widest mb-1">Tahun Ajaran Aktif</p>
                    <p class="text-lg font-black text-white">
                        {{ $ta ? $ta->nama_tahun . ' - Smt ' . $ta->semester : '2026/2027 - Smt Ganjil' }}
                    </p>
                </div>

                <div class="bg-white/15 backdrop-blur-md border border-white/30 rounded-2xl px-5 py-2.5 text-center text-xs text-white font-bold flex items-center justify-center gap-2 shadow-sm">
                    <i class="fas fa-chalkboard-teacher text-amber-100"></i>
                    <span>Wali Kelas: <strong class="underline decoration-amber-200">{{ $namaWaliKelas }}</strong></span>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- 3 KARTU STATISTIK RINGKASAN (POSISI TETAP & TERHUBUNG)    -->
    <!-- ========================================================= -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <a href="{{ url('/ortu/kehadiran') }}" class="bg-white rounded-3xl p-6 border border-slate-100 shadow-sm flex items-center gap-4 btn-hover-timbul animate-pop-in" style="animation-delay: 200ms;">
            <div class="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl shrink-0">
                <i class="fas fa-user-check"></i>
            </div>
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Kehadiran Bulan Ini</p>
                <h3 class="text-2xl font-black text-slate-800 mt-0.5"
                    x-data="{ current: 0, target: {{ $persenKehadiran }}, init() { if (this.target === 0) return; let step = Math.max(1, Math.ceil(this.target / 25)); let timer = setInterval(() => { this.current += step; if (this.current >= this.target) { this.current = this.target; clearInterval(timer); } }, 25); } }">
                    <span x-text="current">0</span>% <span class="text-xs {{ $warnaLabelKehadiran }} font-bold ml-1"><i class="fas {{ $ikonKehadiran }}"></i> {{ $labelKehadiran }}</span>
                </h3>
            </div>
        </a>

        <a href="{{ url('/ortu/materi-tugas') }}" class="bg-white rounded-3xl p-6 border border-slate-100 shadow-sm flex items-center gap-4 btn-hover-timbul animate-pop-in" style="animation-delay: 320ms;">
            <div class="w-14 h-14 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl shrink-0">
                <i class="fas fa-tasks"></i>
            </div>
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Tugas Aktif (Belum Dinilai)</p>
                <h3 class="text-2xl font-black text-slate-800 mt-0.5"
                    x-data="{ current: 0, target: {{ (int) $tugasAktifCount }}, init() { if (this.target === 0) return; let step = Math.max(1, Math.ceil(this.target / 20)); let timer = setInterval(() => { this.current += step; if (this.current >= this.target) { this.current = this.target; clearInterval(timer); } }, 30); } }">
                    <span x-text="current">0</span> <span class="text-xs font-bold {{ $warnaTugasDasbor }}">{{ $labelTugasDasbor }}</span>
                </h3>
            </div>
        </a>

        <a href="{{ url('/ortu/nilai') }}" class="bg-white rounded-3xl p-6 border border-slate-100 shadow-sm flex items-center gap-4 btn-hover-timbul animate-pop-in" style="animation-delay: 440ms;">
            <div class="w-14 h-14 rounded-2xl bg-orange-50 text-orange-600 flex items-center justify-center text-xl shrink-0">
                <i class="fas fa-star"></i>
            </div>
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Rata-Rata Nilai Akhir (NA)</p>
                <h3 class="text-2xl font-black text-slate-800 mt-0.5"
                    x-data="{ current: 0, target: {{ floatval($rataRataNilai) }}, init() { if (this.target === 0) return; let step = this.target / 25; let timer = setInterval(() => { this.current += step; if (this.current >= this.target) { this.current = this.target; clearInterval(timer); } }, 25); } }">
                    <span x-text="current.toFixed(1)">0.0</span> <span class="text-xs font-bold {{ $warnaNilaiDasbor }}">{{ $predikatRataDasbor }}</span>
                </h3>
            </div>
        </a>
    </div>

    <!-- ========================================================= -->
    <!-- BAGIAN BAWAH: JADWAL, TUGAS, NILAI, KALENDER & CATATAN    -->
    <!-- ========================================================= -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        
        <!-- KOLOM KIRI -->
        <div class="lg:col-span-2 space-y-6">
            
            <!-- JADWAL PELAJARAN HARI INI -->
            <div class="bg-white rounded-3xl p-6 lg:p-8 border border-slate-100 shadow-sm animate-fade-in-up" style="animation-delay: 350ms;">
                <div class="flex items-center justify-between mb-6 border-b border-slate-100 pb-4">
                    <h2 class="text-lg font-black text-slate-800 flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shadow-inner">
                            <i class="fas fa-calendar-day"></i>
                        </div>
                        Jadwal Pelajaran Hari Ini
                    </h2>
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-slate-500 font-bold bg-slate-100 px-3 py-1 rounded-full">
                            {{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}
                        </span>
                        <a href="{{ url('/ortu/jadwal') }}" class="text-xs font-extrabold text-amber-600 hover:underline">
                            Semua Jadwal &rarr;
                        </a>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @php
                        $warnaKartu = [
                            'from-amber-500 to-orange-600',
                            'from-emerald-600 to-teal-700',
                            'from-blue-600 to-indigo-700',
                            'from-purple-600 to-pink-600'
                        ];
                    @endphp

                    @forelse($jadwalHariIni as $index => $j)
                        @php 
                            $gradasi = $warnaKartu[$index % count($warnaKartu)];
                            $namaMapel = !empty($j->mata_pelajaran)
                                ? $j->mata_pelajaran
                                : (\App\Models\MataPelajaran::find($j->mapel_id)->nama_mapel ?? 'Mata Pelajaran');
                            $delayKartu = 450 + ($index * 100);
                        @endphp
                        <div class="rounded-3xl shadow-md overflow-hidden border border-slate-100 btn-hover-timbul bg-white animate-pop-in" style="animation-delay: {{ $delayKartu }}ms;">
                            <div class="bg-gradient-to-r {{ $gradasi }} p-4 text-white flex justify-between items-center">
                                <h4 class="font-black text-sm tracking-wide">{{ strtoupper($namaMapel) }}</h4>
                                <span class="bg-white/20 text-white text-[10px] font-black px-2.5 py-1 rounded-lg uppercase">
                                    {{ $j->hari }}
                                </span>
                            </div>
                            <div class="p-4 space-y-2 text-xs text-slate-600">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-slate-400"><i class="far fa-clock text-amber-500 mr-1"></i> Jam:</span>
                                    <span class="font-mono font-extrabold text-slate-700">{{ date('H:i', strtotime($j->jam_mulai)) }} - {{ date('H:i', strtotime($j->jam_selesai)) }} WIB</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-slate-400"><i class="far fa-user text-amber-500 mr-1"></i> Pengajar:</span>
                                    <span class="font-extrabold text-slate-700 truncate max-w-[160px]">{{ $j->guru->name ?? '-' }}</span>
                                </div>
                                <div class="pt-2 border-t border-slate-100 flex justify-between items-center">
                                    <span class="text-[10px] font-bold text-slate-400">Kelas: <strong class="text-slate-700">{{ $j->kelas->nama_kelas ?? $kelasSiswaClean }}</strong></span>
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-600 text-[10px] font-black uppercase">
                                        Aktif
                                    </span>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-2 text-center py-12 text-slate-400 bg-slate-50 rounded-2xl border border-dashed border-slate-200 animate-fade-in-up" style="animation-delay: 450ms;">
                            <i class="fas fa-calendar-day text-4xl mb-2 opacity-30 block"></i>
                            <p class="text-xs font-bold">Tidak ada jadwal pelajaran untuk hari ini ({{ $hariIni }}).</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- TUGAS & PR AKTIF (TERHUBUNG DENGAN PROGRES TUGAS KELAS) -->
            <div class="bg-white rounded-3xl p-6 lg:p-8 border border-slate-100 shadow-sm space-y-4 animate-fade-in-up" style="animation-delay: 500ms;">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="font-black text-slate-800 text-sm flex items-center gap-2">
                        <i class="fas fa-bell text-amber-500"></i> Tugas &amp; PR Aktif
                        @if($totalTugasKelasCount > 0)
                            <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-extrabold">
                                {{ $tugasSelesaiSiswaCount }}/{{ $totalTugasKelasCount }} Selesai
                            </span>
                        @endif
                    </h3>
                    <a href="{{ url('/ortu/jadwal') }}" class="text-xs font-bold text-amber-600 hover:underline">Lihat Semua</a>
                </div>

                <div class="space-y-3">
                    @php
                        $tugasList = $semuaItemTugasKelas->take(3);
                    @endphp

                    @forelse($tugasList as $idxTugas => $tugas)
                        @php
                            $judulTugas   = $tugas->judul ?? $tugas->nama_tugas ?? $tugas->nama_materi ?? 'Tugas Pembelajaran';
                            $deskTugas    = $tugas->deskripsi ?? $tugas->keterangan ?? $tugas->isi ?? 'Silakan periksa detail tugas pada halaman Materi & Tugas.';
                            $deadlineRaw  = $tugas->tenggat_waktu ?? $tugas->deadline ?? $tugas->batas_waktu ?? null;
                            $sudahKumpul  = in_array((int) ($tugas->id ?? 0), $submittedTaskIds, true);
                        @endphp
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-2 btn-hover-timbul animate-fade-in-up" style="animation-delay: {{ 580 + ($idxTugas * 90) }}ms;">
                            <div class="flex justify-between items-start gap-2">
                                <h4 class="font-black text-slate-800 text-xs">{{ $judulTugas }}</h4>
                                @if($sudahKumpul)
                                    <span class="px-2 py-0.5 rounded-md bg-emerald-500 text-white text-[9px] font-black uppercase shrink-0">Sudah Dikumpulkan</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-md bg-amber-500 text-white text-[9px] font-black uppercase shrink-0">Tugas Aktif</span>
                                @endif
                            </div>
                            <p class="text-[10px] text-slate-500 line-clamp-1">{{ $deskTugas }}</p>
                            <div class="flex justify-between items-center text-[10px] pt-1">
                                @if($deadlineRaw)
                                    <span class="text-rose-600 font-bold"><i class="far fa-clock mr-1"></i> Deadline: {{ date('d/m/Y H:i', strtotime($deadlineRaw)) }} WIB</span>
                                @else
                                    <span class="text-slate-500 font-bold"><i class="fas fa-book-reader text-amber-500 mr-1"></i> Kelas {{ $kelasSiswaClean }}</span>
                                @endif
                                <a href="{{ url('/ortu/materi-tugas') }}" class="text-amber-600 font-bold hover:underline">Buka &rarr;</a>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-10 text-slate-400 bg-slate-50 rounded-2xl border border-dashed border-slate-200 animate-fade-in-up" style="animation-delay: 580ms;">
                            <i class="fas fa-check-circle text-3xl mb-2 text-emerald-400 block"></i>
                            <p class="text-xs font-bold">Hebat! Belum ada tugas baru.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- RINGKASAN CAPAIAN NILAI & E-RAPOR -->
            <div class="bg-white rounded-3xl p-6 lg:p-8 border border-slate-100 shadow-sm space-y-4 animate-fade-in-up" style="animation-delay: 600ms;">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <h3 class="font-black text-slate-800 text-sm flex items-center gap-2">
                        <i class="fas fa-book-open text-amber-500"></i> Ringkasan Capaian Nilai &amp; Rapor
                    </h3>
                    <div class="flex items-center gap-3">
                        <span class="text-[11px] font-bold text-slate-400">
                            Tuntas KKM: <strong class="text-emerald-600">{{ $mapelDinilaiDasbor->where('tuntas', true)->count() }}/{{ $ringkasanMapelDasbor->count() }}</strong>
                        </span>
                        <a href="{{ url('/ortu/nilai') }}" class="text-xs font-extrabold text-amber-600 hover:underline">
                            Buka Rapor &rarr;
                        </a>
                    </div>
                </div>

                @if($ringkasanMapelDasbor->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="border-b border-slate-100 text-[10px] font-black uppercase tracking-wider text-slate-400">
                                    <th class="py-2.5 pr-3">Mata Pelajaran</th>
                                    <th class="py-2.5 px-2 text-center">KKM</th>
                                    <th class="py-2.5 px-2 text-center">NP</th>
                                    <th class="py-2.5 px-2 text-center">NK</th>
                                    <th class="py-2.5 px-2 text-center">NA</th>
                                    <th class="py-2.5 pl-2 text-right">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($ringkasanMapelDasbor as $mRow)
                                    <tr class="hover:bg-amber-50/40 transition-colors">
                                        <td class="py-3 pr-3">
                                            <p class="font-extrabold text-slate-800">{{ $mRow->nama_mapel }}</p>
                                            <p class="text-[10px] text-slate-400 font-semibold">{{ $mRow->nama_guru }}</p>
                                        </td>
                                        <td class="py-3 px-2 text-center font-bold text-slate-500">{{ $mRow->kkm }}</td>
                                        <td class="py-3 px-2 text-center font-extrabold text-indigo-600">{{ $mRow->np ?? '-' }}</td>
                                        <td class="py-3 px-2 text-center font-extrabold text-emerald-600">{{ $mRow->nk ?? '-' }}</td>
                                        <td class="py-3 px-2 text-center">
                                            @if($mRow->na !== null)
                                                <span class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 font-black">
                                                    {{ $mRow->na }} ({{ $mRow->predikat }})
                                                </span>
                                            @else
                                                <span class="text-slate-300 font-bold">-</span>
                                            @endif
                                        </td>
                                        <td class="py-3 pl-2 text-right">
                                            @if($mRow->na === null)
                                                <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-500 text-[10px] font-bold">Menunggu</span>
                                            @elseif($mRow->tuntas)
                                                <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-extrabold">Tuntas</span>
                                            @else
                                                <span class="px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 text-[10px] font-extrabold">Remedial</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="text-center py-8 text-slate-400 bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                        <p class="text-xs font-bold">Belum ada data mata pelajaran untuk kelas {{ $kelasSiswaClean }}.</p>
                    </div>
                @endif
            </div>
        </div>

        <!-- KOLOM KANAN: KALENDER AKADEMIK, REKAP KEHADIRAN & CATATAN PERILAKU GURU -->
        <div class="space-y-6">
            <!-- KALENDER AKADEMIK -->
            <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-100 animate-fade-in-up" style="animation-delay: 420ms;">
                <div class="flex items-center justify-between mb-4 border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="font-black text-lg text-slate-800">{{ \Carbon\Carbon::now()->translatedFormat('F Y') }}</h3>
                        <p class="text-[10px] text-amber-600 uppercase tracking-widest font-bold">Agenda &amp; Kegiatan</p>
                    </div>
                    <a href="https://sdgembalabaik1ptk.sch.id/kalender-akademik" target="_blank" class="bg-amber-50 hover:bg-amber-100 text-amber-600 px-3 py-1.5 rounded-lg text-[10px] font-black uppercase tracking-wider transition-colors border border-amber-200 btn-hover-timbul">
                        Lihat Lengkap
                    </a>
                </div>
                
                <div class="grid grid-cols-7 gap-1 text-center mb-2">
                    <div class="text-[10px] font-black text-rose-500 py-1">MIN</div>
                    <div class="text-[10px] font-black text-slate-400 py-1">SEN</div>
                    <div class="text-[10px] font-black text-slate-400 py-1">SEL</div>
                    <div class="text-[10px] font-black text-slate-400 py-1">RAB</div>
                    <div class="text-[10px] font-black text-slate-400 py-1">KAM</div>
                    <div class="text-[10px] font-black text-slate-400 py-1">JUM</div>
                    <div class="text-[10px] font-black text-slate-400 py-1">SAB</div>
                </div>
                
                @php
                    $startOfMonth = \Carbon\Carbon::now()->startOfMonth();
                    $endOfMonth = \Carbon\Carbon::now()->endOfMonth();
                    $dayOfWeek = $startOfMonth->dayOfWeek;
                    $dayOfWeek = $dayOfWeek == 0 ? 7 : $dayOfWeek;
                    $currentDay = \Carbon\Carbon::now()->day;
                @endphp
                
                <div class="grid grid-cols-7 gap-1 text-center text-xs font-bold text-slate-600">
                    @for($i = 1; $i < $dayOfWeek; $i++)
                        <div class="py-2"></div>
                    @endfor
                    
                    @for($i = 1; $i <= $endOfMonth->day; $i++)
                        @if($i == $currentDay)
                            <div class="py-2 bg-amber-500 text-white rounded-full shadow-md shadow-amber-500/30">{{ $i }}</div>
                        @else
                            <div class="py-2 hover:bg-amber-50 hover:text-amber-600 rounded-full cursor-pointer transition-colors">{{ $i }}</div>
                        @endif
                    @endfor
                </div>
            </div>

            <!-- REKAP KEHADIRAN SISWA BULAN INI -->
            <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-100 space-y-4 animate-fade-in-up" style="animation-delay: 540ms;">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div>
                        <h3 class="font-black text-sm text-slate-800">Rekap Kehadiran Siswa</h3>
                        <p class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Bulan {{ \Carbon\Carbon::now()->translatedFormat('F Y') }}</p>
                    </div>
                    <a href="{{ url('/ortu/kehadiran') }}" class="text-xs font-extrabold text-amber-600 hover:underline">
                        Detail &rarr;
                    </a>
                </div>

                <div class="grid grid-cols-2 gap-3 text-center">
                    <div class="p-3 rounded-2xl bg-emerald-50/80 border border-emerald-100">
                        <p class="text-[10px] font-black uppercase text-emerald-600">Hadir</p>
                        <p class="text-xl font-black text-emerald-700 mt-0.5">{{ $hadirBulanIni }}</p>
                    </div>
                    <div class="p-3 rounded-2xl bg-amber-50/80 border border-amber-100">
                        <p class="text-[10px] font-black uppercase text-amber-600">Sakit</p>
                        <p class="text-xl font-black text-amber-700 mt-0.5">{{ $sakitBulanIni }}</p>
                    </div>
                    <div class="p-3 rounded-2xl bg-blue-50/80 border border-blue-100">
                        <p class="text-[10px] font-black uppercase text-blue-600">Izin</p>
                        <p class="text-xl font-black text-blue-700 mt-0.5">{{ $izinBulanIni }}</p>
                    </div>
                    <div class="p-3 rounded-2xl bg-rose-50/80 border border-rose-100">
                        <p class="text-[10px] font-black uppercase text-rose-600">Alpha</p>
                        <p class="text-xl font-black text-rose-700 mt-0.5">{{ $alphaBulanIni }}</p>
                    </div>
                </div>
            </div>

            <!-- CATATAN PERILAKU & EVALUASI GURU (TERFILTER TAHUN AJARAN AKTIF) -->
            <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-100 space-y-4 animate-fade-in-up"
                 style="animation-delay: 640ms;">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center border border-amber-100 shrink-0">
                            <i class="fas fa-comment-dots text-sm"></i>
                        </div>
                        <div>
                            <h3 class="font-black text-sm text-slate-800 leading-tight">Catatan Perilaku &amp; Evaluasi</h3>
                            <p class="text-[10px] text-slate-400 font-bold uppercase tracking-wider mt-0.5">
                                {{ $daftarCatatanPerilaku->count() > 0 ? $daftarCatatanPerilaku->count() . ' Catatan Guru' : 'Evaluasi Perkembangan' }}
                            </p>
                        </div>
                    </div>
                    <a href="{{ url('/ortu/nilai') }}" class="text-xs font-extrabold text-amber-600 hover:underline shrink-0">
                        Rapor &rarr;
                    </a>
                </div>

                @if($daftarCatatanPerilaku->count() > 0)
                    <div class="space-y-3">
                        @foreach($daftarCatatanPerilaku as $idxCat => $catItem)
                            <div class="p-4 rounded-2xl bg-gradient-to-br from-amber-50/75 via-orange-50/40 to-white border border-amber-200/70 space-y-2.5 btn-hover-timbul">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="w-6 h-6 rounded-lg bg-amber-500 text-white flex items-center justify-center text-[10px] font-black shrink-0">
                                            {{ $idxCat + 1 }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="text-[11px] font-extrabold text-slate-800 truncate">{{ $catItem->pengirim }}</p>
                                            <p class="text-[9px] font-bold text-amber-700 truncate">
                                                {{ $catItem->peran }}
                                                @if($hasMultipleChildren)
                                                    &bull; {{ $catItem->nama_anak }}
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-md bg-white border border-amber-200/80 text-[9px] font-bold text-slate-500 shrink-0">
                                        {{ $catItem->tanggal }}
                                    </span>
                                </div>

                                <p class="text-xs text-slate-700 font-medium leading-relaxed bg-white/85 rounded-xl p-3 border border-amber-100/80">
                                    <i class="fas fa-quote-left text-amber-400 text-[9px] mr-1"></i>{{ $catItem->isi }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-7 px-4 text-slate-400 bg-slate-50/80 rounded-2xl border border-dashed border-slate-200 space-y-1.5">
                        <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center mx-auto text-sm">
                            <i class="fas fa-smile-beam"></i>
                        </div>
                        <p class="text-xs font-extrabold text-slate-600">Belum Ada Catatan Perilaku</p>
                        <p class="text-[11px] text-slate-400 leading-relaxed">
                            Catatan sikap dan evaluasi belajar dari guru pada semester ini akan tampil di bagian ini.
                        </p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
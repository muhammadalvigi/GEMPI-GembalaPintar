@extends('layouts.guru')

@section('title', 'Data Siswa Diajar')

@push('styles')
<style>
    @keyframes fadeInUp {
        0% { opacity: 0; transform: translateY(14px); }
        100% { opacity: 1; transform: translateY(0); }
    }
    .animate-fade-in-up {
        opacity: 0;
        animation: fadeInUp 0.45s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
    .scroll-hide::-webkit-scrollbar { display: none; }
    .scroll-hide { -ms-overflow-style: none; scrollbar-width: none; }
</style>
<script>
    window.decodeNotesBase64 = function (b64) {
        try {
            if (!b64) return [];
            const bin = atob(b64);
            const bytes = Uint8Array.from(bin, function (c) { return c.charCodeAt(0); });
            const jsonStr = new TextDecoder().decode(bytes);
            const parsed = JSON.parse(jsonStr);
            return Array.isArray(parsed) ? parsed : [];
        } catch (e) {
            return [];
        }
    };
</script>
@endpush

@section('content')
@php
    $normalizeKelas = function ($val) {
        return trim(preg_replace('/^kelas\s*/i', '', trim((string) $val)));
    };

    $guruAktif = $guru ?? auth()->user();
    $guruId    = (int) ($guruAktif->id ?? 0);
    $waliKelasGuruClean = $normalizeKelas($guruAktif->wali_kelas ?? '');

    // =================================================================
    // 1. SINKRONISASI TAHUN AKADEMIK AKTIF (TERHUBUNG KE PORTAL ADMIN)
    // =================================================================
    $taAktifObj = $ta_aktif ?? null;
    if (!$taAktifObj) {
        if (\Illuminate\Support\Facades\Schema::hasTable('tahun_ajaran')) {
            $taAktifObj = \Illuminate\Support\Facades\DB::table('tahun_ajaran')->where('is_active', true)->orderByDesc('id')->first()
                ?? \Illuminate\Support\Facades\DB::table('tahun_ajaran')->orderByDesc('id')->first();
        } elseif (\Illuminate\Support\Facades\Schema::hasTable('tahun_akademiks')) {
            $taAktifObj = \Illuminate\Support\Facades\DB::table('tahun_akademiks')->orderByDesc('id')->first();
        }
    }
    $taAktifId = isset($taAktifObj->id) ? (int) $taAktifObj->id : null;
    $labelTa   = $taAktifObj->nama_tahun ?? $taAktifObj->tahun_akademik ?? $taAktifObj->tahun ?? (date('Y') . '/' . (date('Y') + 1));
    $labelSmt  = $taAktifObj->semester ?? 'Ganjil';

    $filterByTa = function ($query, string $table) use ($taAktifId) {
        if ($taAktifId !== null && \Illuminate\Support\Facades\Schema::hasColumn($table, 'tahun_ajaran_id')) {
            $query->where(function ($q) use ($table, $taAktifId) {
                $q->where($table . '.tahun_ajaran_id', $taAktifId)
                  ->orWhereNull($table . '.tahun_ajaran_id');
            });
        }
        return $query;
    };

    // =================================================================
    // 2. DATA MASTER KELAS, MAPEL & JADWAL MENGAJAR DARI ADMIN
    // =================================================================
    $kelasIdToNama = \Illuminate\Support\Facades\Schema::hasTable('kelas')
        ? \Illuminate\Support\Facades\DB::table('kelas')->pluck('nama_kelas', 'id')->toArray()
        : [];

    $masterMapels = \Illuminate\Support\Facades\Schema::hasTable('mata_pelajaran')
        ? \Illuminate\Support\Facades\DB::table('mata_pelajaran')->get()
        : collect();
    $mapelById = $masterMapels->keyBy('id');
    $mapelByLowerName = $masterMapels->keyBy(fn ($m) => mb_strtolower(trim((string) $m->nama_mapel)));

    $allJadwalsDb = collect();
    if (\Illuminate\Support\Facades\Schema::hasTable('jadwal')) {
        $qJadwal = \Illuminate\Support\Facades\DB::table('jadwal');
        $allJadwalsDb = $filterByTa($qJadwal, 'jadwal')->get();
    }

    $allJadwalsGuru = $allJadwalsDb->where('guru_id', $guruId)->values();
    $guruJadwalIds  = $allJadwalsGuru->pluck('id')->map(fn ($v) => (int) $v)->toArray();

    $kelasToJadwalIds = [];
    $kelasToKkmList   = [];

    foreach ($allJadwalsGuru as $jg) {
        $kRaw  = $kelasIdToNama[$jg->kelas_id] ?? ($jg->kelas ?? '');
        $kNorm = $normalizeKelas($kRaw);
        if ($kNorm === '') continue;

        $mObj = (!empty($jg->mapel_id) && $mapelById->has((int) $jg->mapel_id))
            ? $mapelById->get((int) $jg->mapel_id)
            : null;
        if (!$mObj && !empty($jg->mata_pelajaran)) {
            $mObj = $mapelByLowerName->get(mb_strtolower(trim((string) $jg->mata_pelajaran)));
        }

        $kkmVal = (float) ($mObj->kkm ?? 75);
        $kelasToJadwalIds[$kNorm][] = (int) $jg->id;
        $kelasToKkmList[$kNorm][]   = $kkmVal;
    }

    // Jika guru adalah Wali Kelas, hubungkan juga semua jadwal di kelas perwaliannya untuk rekap rapor/absensi
    $waliKelasJadwalIds = [];
    if ($waliKelasGuruClean !== '') {
        foreach ($allJadwalsDb as $jAll) {
            $kNormAll = $normalizeKelas($kelasIdToNama[$jAll->kelas_id] ?? ($jAll->kelas ?? ''));
            if ($kNormAll === $waliKelasGuruClean) {
                $waliKelasJadwalIds[] = (int) $jAll->id;
            }
        }
    }

    $kelasSet = collect($kelasDiajar ?? [])
        ->map(fn ($k) => $normalizeKelas($k))
        ->merge(array_keys($kelasToJadwalIds))
        ->when($waliKelasGuruClean !== '', fn ($c) => $c->push($waliKelasGuruClean))
        ->filter(fn ($k) => $k !== '' && !in_array(mb_strtolower($k), ['alumni', 'lulus'], true))
        ->unique()
        ->sort(function ($a, $b) {
            preg_match('/\d+/', $a, $mA);
            preg_match('/\d+/', $b, $mB);
            $nA = isset($mA[0]) ? (int) $mA[0] : 999;
            $nB = isset($mB[0]) ? (int) $mB[0] : 999;
            return $nA !== $nB ? ($nA <=> $nB) : strcasecmp($a, $b);
        })
        ->values();

    $profilMapelGuru = array_values(array_filter(array_map(
        fn ($x) => trim($x),
        explode(',', (string) ($guruAktif->mata_pelajaran ?? ''))
    )));

    // =================================================================
    // 3. DATA SISWA AKTIF DARI ADMIN (TERFILTER KELAS DIAMPU)
    // =================================================================
    $userTable = \Illuminate\Support\Facades\Schema::hasTable('user') ? 'user' : 'users';
    $rawSiswasAll = \Illuminate\Support\Facades\DB::table($userTable)
        ->whereIn('role', ['ortu', 'siswa'])
        ->get();

    $semuaSiswaDiampu = $rawSiswasAll->filter(function ($s) use ($kelasSet, $normalizeKelas) {
        $kClean = $normalizeKelas($s->kelas ?? '');
        if ($kClean === '' || in_array(mb_strtolower($kClean), ['alumni', 'lulus'], true)) {
            return false;
        }
        if (isset($s->status) && in_array(mb_strtolower(trim((string) $s->status)), ['alumni', 'lulus', 'nonaktif'], true)) {
            return false;
        }
        return $kelasSet->contains($kClean);
    })->sort(function ($a, $b) use ($normalizeKelas) {
        $kA = $normalizeKelas($a->kelas ?? '');
        $kB = $normalizeKelas($b->kelas ?? '');
        preg_match('/\d+/', $kA, $mA);
        preg_match('/\d+/', $kB, $mB);
        $nA = isset($mA[0]) ? (int) $mA[0] : 999;
        $nB = isset($mB[0]) ? (int) $mB[0] : 999;
        if ($nA !== $nB) return $nA <=> $nB;
        $nameA = !empty($a->anak_name) ? $a->anak_name : $a->name;
        $nameB = !empty($b->anak_name) ? $b->anak_name : $b->name;
        return strcasecmp((string) $nameA, (string) $nameB);
    })->values();

    $countPerKelas = [];
    foreach ($kelasSet as $kItem) {
        $countPerKelas[$kItem] = $semuaSiswaDiampu->filter(fn ($s) => $normalizeKelas($s->kelas ?? '') === $kItem)->count();
    }

    $filterKelasReq = $normalizeKelas(request('kelas', ''));
    $daftarSiswaTampil = $filterKelasReq !== ''
        ? $semuaSiswaDiampu->filter(fn ($s) => $normalizeKelas($s->kelas ?? '') === $filterKelasReq)->values()
        : $semuaSiswaDiampu;

    // =================================================================
    // 4. DATA PRESENSI, PENILAIAN (NP, NK, NA) & CATATAN EVALUASI
    // =================================================================
    $allowedJadwalIds = array_values(array_unique(array_merge($guruJadwalIds, $waliKelasJadwalIds)));

    $allAbsensi = collect();
    foreach (['absensis', 'absensi', 'absensi_siswa', 'kehadirans', 'kehadiran'] as $absTbl) {
        if (\Illuminate\Support\Facades\Schema::hasTable($absTbl)) {
            $qAbs = \Illuminate\Support\Facades\DB::table($absTbl);
            $filterByTa($qAbs, $absTbl);
            if (\Illuminate\Support\Facades\Schema::hasColumn($absTbl, 'jadwal_id') && !empty($allowedJadwalIds)) {
                $qAbs->whereIn('jadwal_id', $allowedJadwalIds);
            }
            $allAbsensi = $qAbs->get();
            break;
        }
    }

    $allPengumpulan = collect();
    if (\Illuminate\Support\Facades\Schema::hasTable('pengumpulan_tugas')) {
        $qKumpul = \Illuminate\Support\Facades\DB::table('pengumpulan_tugas');
        $filterByTa($qKumpul, 'pengumpulan_tugas');
        if (\Illuminate\Support\Facades\Schema::hasColumn('pengumpulan_tugas', 'jadwal_id') && !empty($allowedJadwalIds)) {
            $qKumpul->whereIn('jadwal_id', $allowedJadwalIds);
        }
        $allPengumpulan = $qKumpul->get();
    }

    $allPenilaianK13 = collect();
    if (\Illuminate\Support\Facades\Schema::hasTable('penilaian_k13')) {
        $qK13 = \Illuminate\Support\Facades\DB::table('penilaian_k13');
        $filterByTa($qK13, 'penilaian_k13');
        if (\Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'jadwal_id') && !empty($allowedJadwalIds)) {
            $qK13->whereIn('jadwal_id', $allowedJadwalIds);
        }
        $allPenilaianK13 = $qK13->orderByDesc('updated_at')->orderByDesc('id')->get();
    }

    $allNilaiRapor = collect();
    if (\Illuminate\Support\Facades\Schema::hasTable('nilai_rapor')) {
        $qRapor = \Illuminate\Support\Facades\DB::table('nilai_rapor');
        $filterByTa($qRapor, 'nilai_rapor');
        $allNilaiRapor = $qRapor->orderByDesc('id')->get();
    }

    $nilaisAllRows = collect();
    foreach (['nilais', 'nilai'] as $nTblCandidate) {
        if (\Illuminate\Support\Facades\Schema::hasTable($nTblCandidate)) {
            $qNil = \Illuminate\Support\Facades\DB::table($nTblCandidate);
            $filterByTa($qNil, $nTblCandidate);
            $nilaisAllRows = $nilaisAllRows->merge($qNil->orderByDesc('id')->get());
        }
    }
    if ($nilaisAllRows->isEmpty() && !empty($nilais)) {
        $nilaisAllRows = collect($nilais);
    }

    $extractK13Score = function ($rec) {
        if (!$rec) return null;
        $decoded = !empty($rec->rincian_kd) ? json_decode($rec->rincian_kd, true) : [];
        $kdScores = [];
        if (is_array($decoded) && !empty($decoded['kd']) && is_array($decoded['kd'])) {
            foreach ($decoded['kd'] as $kdItem) {
                if (isset($kdItem['nilai_kd']) && $kdItem['nilai_kd'] !== '' && is_numeric($kdItem['nilai_kd'])) {
                    $kdScores[] = (float) $kdItem['nilai_kd'];
                }
            }
        }
        if ($rec->nilai_akhir !== null && $rec->nilai_akhir !== '' && is_numeric($rec->nilai_akhir)) {
            $val = (float) $rec->nilai_akhir;
            if ($val == 0 && !empty($decoded)) {
                return count($kdScores) > 0 ? round(array_sum($kdScores) / count($kdScores), 1) : null;
            }
            return $val;
        }
        return count($kdScores) > 0 ? round(array_sum($kdScores) / count($kdScores), 1) : null;
    };

    // =================================================================
    // 5. SUSUN DATA RINGKAS PER SISWA
    // =================================================================
    $enrichedSiswas = $daftarSiswaTampil->map(function ($s) use (
        $normalizeKelas,
        $waliKelasGuruClean,
        $kelasToJadwalIds,
        $waliKelasJadwalIds,
        $kelasToKkmList,
        $allAbsensi,
        $allPengumpulan,
        $allPenilaianK13,
        $allNilaiRapor,
        $nilaisAllRows,
        $extractK13Score
    ) {
        $sid        = (int) $s->id;
        $sSiswaId   = (int) ($s->siswa_id ?? 0);
        $namaAnak   = !empty($s->anak_name) ? trim((string) $s->anak_name) : trim((string) $s->name);
        $namaWali   = trim((string) $s->name);
        $nisDisplay = collect([$s->nisn ?? null, $s->nis ?? null, $s->nomor_induk ?? null, $s->username ?? null])
            ->first(fn ($v) => trim((string) $v) !== '' && trim((string) $v) !== '-') ?? '-';

        $kelasClean  = $normalizeKelas($s->kelas ?? '');
        $isWaliKelas = ($waliKelasGuruClean !== '' && $kelasClean === $waliKelasGuruClean);
        $jadwalScope = $isWaliKelas
            ? array_values(array_unique(array_merge($kelasToJadwalIds[$kelasClean] ?? [], $waliKelasJadwalIds)))
            : ($kelasToJadwalIds[$kelasClean] ?? []);

        $kkmRata = !empty($kelasToKkmList[$kelasClean])
            ? round(array_sum($kelasToKkmList[$kelasClean]) / count($kelasToKkmList[$kelasClean]))
            : 75;

        $matchStudent = function ($row) use ($sid, $sSiswaId, $namaAnak, $namaWali) {
            if (isset($row->user_id) && (int) $row->user_id === $sid) return true;
            if (isset($row->siswa_id) && ((int) $row->siswa_id === $sid || ($sSiswaId > 0 && (int) $row->siswa_id === $sSiswaId))) return true;
            if (!empty($row->nama_siswa)) {
                $nm = mb_strtolower(trim((string) $row->nama_siswa));
                if ($nm === mb_strtolower($namaAnak) || $nm === mb_strtolower($namaWali)) return true;
            }
            return false;
        };

        // A. Rekap Presensi (Total & Persentase)
        $hadir = 0; $sakit = 0; $izin = 0; $alpha = 0;
        $absensiSiswa = $allAbsensi->filter(function ($ab) use ($matchStudent, $jadwalScope) {
            if (!$matchStudent($ab)) return false;
            if (!empty($jadwalScope) && isset($ab->jadwal_id) && (int) $ab->jadwal_id > 0) {
                return in_array((int) $ab->jadwal_id, $jadwalScope, true);
            }
            return true;
        });

        foreach ($absensiSiswa as $ab) {
            $st = mb_strtolower(trim((string) ($ab->status ?? $ab->keterangan ?? '')));
            if ($st === 'hadir' || $st === 'h') $hadir++;
            elseif ($st === 'sakit' || $st === 's') $sakit++;
            elseif ($st === 'izin' || $st === 'i') $izin++;
            elseif (in_array($st, ['alpha', 'alpa', 'a', 'tanpa keterangan'], true)) $alpha++;
        }
        $totalAbsen  = $hadir + $sakit + $izin + $alpha;
        $persenHadir = $totalAbsen > 0 ? round(($hadir / $totalAbsen) * 100) : null;

        // B. Rekap Nilai NP, NK, NA (Terhubung ke Penilaian K13, Tugas, Nilais, dan E-Rapor Admin)
        $k13Rows = $allPenilaianK13->filter(function ($k13) use ($matchStudent, $jadwalScope) {
            if (!$matchStudent($k13)) return false;
            if (!empty($jadwalScope) && isset($k13->jadwal_id) && (int) $k13->jadwal_id > 0) {
                return in_array((int) $k13->jadwal_id, $jadwalScope, true);
            }
            return true;
        });

        $npScores = [];
        $nkScores = [];
        $k13Notes = [];

        foreach ($k13Rows as $kr) {
            $jenis = mb_strtolower(trim((string) ($kr->jenis ?? '')));
            $sc    = $extractK13Score($kr);
            if ($sc !== null) {
                if ($jenis === 'pengetahuan') $npScores[] = $sc;
                elseif ($jenis === 'keterampilan') $nkScores[] = $sc;
            }
            if (!empty($kr->deskripsi) && trim((string) $kr->deskripsi) !== '') {
                $k13Notes[] = trim((string) $kr->deskripsi);
            }
        }

        // Fallback dari Nilai Rapor Admin (jika sudah diinput di E-Rapor)
        $raporRows = $allNilaiRapor->filter($matchStudent);
        if (empty($npScores) && $raporRows->isNotEmpty()) {
            foreach ($raporRows as $rr) {
                $vNpRapor = $rr->nilai_pengetahuan ?? $rr->pengetahuan ?? null;
                if ($vNpRapor !== null && $vNpRapor !== '' && is_numeric($vNpRapor)) {
                    $npScores[] = (float) $vNpRapor;
                }
            }
        }
        if (empty($nkScores) && $raporRows->isNotEmpty()) {
            foreach ($raporRows as $rr) {
                $vNkRapor = $rr->nilai_keterampilan ?? $rr->keterampilan ?? null;
                if ($vNkRapor !== null && $vNkRapor !== '' && is_numeric($vNkRapor)) {
                    $nkScores[] = (float) $vNkRapor;
                }
            }
        }

        // Fallback dari Pengumpulan Tugas
        $kumpulRows = $allPengumpulan->filter(function ($kp) use ($matchStudent, $jadwalScope) {
            if (!$matchStudent($kp)) return false;
            if (!empty($jadwalScope) && isset($kp->jadwal_id) && (int) $kp->jadwal_id > 0) {
                return in_array((int) $kp->jadwal_id, $jadwalScope, true);
            }
            return true;
        });

        if (empty($npScores) && $kumpulRows->isNotEmpty()) {
            foreach ($kumpulRows as $kp) {
                $vNp = $kp->nilai_pengetahuan ?? (($kp->nilai_keterampilan === null && $kp->nilai !== null) ? $kp->nilai : null);
                if ($vNp !== null && $vNp !== '' && is_numeric($vNp)) {
                    $npScores[] = (float) $vNp;
                }
            }
        }
        if (empty($nkScores) && $kumpulRows->isNotEmpty()) {
            foreach ($kumpulRows as $kp) {
                if (isset($kp->nilai_keterampilan) && $kp->nilai_keterampilan !== '' && is_numeric($kp->nilai_keterampilan)) {
                    $nkScores[] = (float) $kp->nilai_keterampilan;
                }
            }
        }

        $matchedNilais  = $nilaisAllRows->filter($matchStudent)->values();
        $nilaiLegacy    = $matchedNilais->first();
        $nilaiTugasLama = $nilaiLegacy->nilai_tugas ?? '';

        if (empty($npScores) && $nilaiLegacy) {
            $vLeg = $nilaiLegacy->nilai_pengetahuan ?? $nilaiLegacy->nilai_tugas ?? $nilaiLegacy->nilai_akhir ?? null;
            if ($vLeg !== null && $vLeg !== '' && is_numeric($vLeg)) {
                $npScores[] = (float) $vLeg;
            }
        }
        if (empty($nkScores) && $nilaiLegacy && isset($nilaiLegacy->nilai_keterampilan) && is_numeric($nilaiLegacy->nilai_keterampilan)) {
            $nkScores[] = (float) $nilaiLegacy->nilai_keterampilan;
        }

        $avgNp = !empty($npScores) ? round(array_sum($npScores) / count($npScores), 1) : null;
        $avgNk = !empty($nkScores) ? round(array_sum($nkScores) / count($nkScores), 1) : null;

        $avgNa = null;
        if ($avgNp !== null && $avgNk !== null) {
            $avgNa = round(($avgNp + $avgNk) / 2, 1);
        } elseif ($avgNp !== null) {
            $avgNa = $avgNp;
        } elseif ($avgNk !== null) {
            $avgNa = $avgNk;
        }

        $predikat    = '-';
        $ketPredikat = 'Belum Dinilai';
        $badgeColor  = 'bg-slate-100 text-slate-500 border-slate-200';
        $tuntas      = null;

        if ($avgNa !== null) {
            $tuntas = $avgNa >= $kkmRata;
            if ($avgNa >= 90) {
                $predikat = 'A';
                $ketPredikat = 'Sangat Baik';
                $badgeColor = 'bg-emerald-50 text-emerald-700 border-emerald-200';
            } elseif ($avgNa >= 80) {
                $predikat = 'B';
                $ketPredikat = 'Baik';
                $badgeColor = 'bg-blue-50 text-blue-700 border-blue-200';
            } elseif ($avgNa >= 70) {
                $predikat = 'C';
                $ketPredikat = 'Cukup';
                $badgeColor = 'bg-amber-50 text-amber-700 border-amber-200';
            } else {
                $predikat = 'D';
                $ketPredikat = 'Perlu Bimbingan';
                $badgeColor = 'bg-rose-50 text-rose-700 border-rose-200';
            }
        }

        // C. Rekap Catatan Evaluasi (Sinkron antara Guru, Rapor Admin & Portal Ortu)
        $allRawCatatanLines = [];
        if ($matchedNilais->isNotEmpty()) {
            $latestCatatanRow = $matchedNilais->first(function ($nRow) {
                return isset($nRow->catatan_perilaku) || isset($nRow->catatan) || isset($nRow->catatan_guru);
            }) ?? $nilaiLegacy;

            $txt = trim((string) ($latestCatatanRow->catatan_perilaku ?? $latestCatatanRow->catatan ?? $latestCatatanRow->catatan_guru ?? ''));
            if ($txt !== '') {
                foreach (preg_split('/\r\n|\r|\n|\s*•\s*/', $txt) as $p) {
                    $pClean = trim($p);
                    if ($pClean !== '') {
                        $allRawCatatanLines[] = $pClean;
                    }
                }
            }
        } elseif ($raporRows->isNotEmpty()) {
            foreach ($raporRows as $rr) {
                $txtRapor = trim((string) ($rr->catatan_wali ?? $rr->catatan ?? ''));
                if ($txtRapor !== '') {
                    foreach (preg_split('/\r\n|\r|\n|\s*•\s*/', $txtRapor) as $p) {
                        $pClean = trim($p);
                        if ($pClean !== '') {
                            $allRawCatatanLines[] = $pClean;
                        }
                    }
                    break;
                }
            }
        } elseif (!empty($k13Notes)) {
            foreach ($k13Notes as $kn) {
                foreach (preg_split('/\r\n|\r|\n|\s*•\s*/', $kn) as $p) {
                    $pClean = trim($p);
                    if ($pClean !== '') {
                        $allRawCatatanLines[] = $pClean;
                    }
                }
            }
        }

        $catatanList = array_values(array_unique($allRawCatatanLines));

        $initials = collect(explode(' ', $namaAnak))
            ->filter()
            ->take(2)
            ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
            ->implode('') ?: 'SW';

        return (object) [
            'id'               => $sid,
            'initials'         => $initials,
            'nama_anak'        => $namaAnak,
            'nama_wali'        => $namaWali,
            'nis'              => $nisDisplay,
            'kelas'            => $kelasClean,
            'is_wali_kelas'    => $isWaliKelas,
            'kkm'              => $kkmRata,
            'hadir'            => $hadir,
            'sakit'            => $sakit,
            'izin'             => $izin,
            'alpha'            => $alpha,
            'total_absen'      => $totalAbsen,
            'persen_hadir'     => $persenHadir,
            'np'               => $avgNp,
            'nk'               => $avgNk,
            'na'               => $avgNa,
            'predikat'         => $predikat,
            'ket_predikat'     => $ketPredikat,
            'badge_color'      => $badgeColor,
            'tuntas'           => $tuntas,
            'nilai_tugas_lama' => $nilaiTugasLama,
            'catatan_list'     => $catatanList,
        ];
    });

    // =================================================================
    // 6. STATISTIK RINGKASAN ATAS
    // =================================================================
    $totalSiswaCount     = $enrichedSiswas->count();
    $siswaAbsenValid     = $enrichedSiswas->whereNotNull('persen_hadir');
    $rataKehadiran       = $siswaAbsenValid->count() > 0 ? round($siswaAbsenValid->avg('persen_hadir')) : null;
    $totalHadirSemua     = $enrichedSiswas->sum('hadir');
    $totalPertemuanSemua = $enrichedSiswas->sum('total_absen');

    $siswaNilaiValid     = $enrichedSiswas->whereNotNull('na');
    $rataNilaiNa         = $siswaNilaiValid->count() > 0 ? round($siswaNilaiValid->avg('na'), 1) : null;
    $jumlahTuntasKkm     = $siswaNilaiValid->where('tuntas', true)->count();
    $jumlahAdaCatatan    = $enrichedSiswas->filter(fn ($x) => count($x->catatan_list) > 0)->count();
@endphp

<div class="max-w-7xl mx-auto space-y-6 animate-fade-in-up" x-data="{ searchQuery: '', statusFilter: 'semua' }">

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-5 py-3.5 rounded-2xl flex items-center justify-between gap-3 shadow-sm">
            <div class="flex items-center gap-2.5 text-sm font-bold">
                <i class="fas fa-check-circle text-emerald-600 text-base"></i>
                <span>{{ session('success') }}</span>
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-600 px-5 py-3.5 rounded-2xl flex flex-col gap-1 shadow-sm">
            @foreach($errors->all() as $error)
                <span class="font-bold text-sm"><i class="fas fa-exclamation-triangle mr-2"></i> {{ $error }}</span>
            @endforeach
        </div>
    @endif

    <!-- ========================================================= -->
    <!-- 1. BANNER HEADER PORTAL GURU                              -->
    <!-- ========================================================= -->
    <div class="relative bg-gradient-to-r from-blue-600 via-blue-500 to-indigo-600 rounded-[2.25rem] p-7 lg:p-9 shadow-xl shadow-blue-600/20 overflow-hidden">
        <div class="absolute top-0 right-0 -mr-12 -mt-12 w-72 h-72 bg-white/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-10 left-12 w-44 h-44 bg-indigo-300/20 rounded-full blur-2xl pointer-events-none"></div>
        <i class="fas fa-users absolute -right-4 -bottom-6 text-9xl text-white opacity-10 transform rotate-12 pointer-events-none"></i>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-3">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/20 text-white text-[10px] font-black uppercase tracking-widest backdrop-blur-md border border-white/25">
                        <i class="fas fa-graduation-cap"></i> Akademik Siswa
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-400/25 text-white text-[10px] font-black uppercase tracking-widest backdrop-blur-md border border-white/25">
                        <i class="fas fa-sync-alt"></i> Terhubung Data Admin &amp; Ortu
                    </span>
                </div>

                <h1 class="text-2xl sm:text-3xl lg:text-4xl font-black text-white tracking-tight leading-tight drop-shadow-sm">
                    Daftar Siswa Diajar
                </h1>
                <p class="text-blue-50 text-xs sm:text-sm font-medium max-w-2xl opacity-95 leading-relaxed mt-2">
                    Rekapitulasi ringkas presensi, capaian nilai (NP, NK, NA), predikat, dan catatan evaluasi siswa pada Tahun Ajaran <strong>{{ $labelTa }}</strong> (Semester {{ $labelSmt }}).
                </p>
            </div>

            <div class="bg-white/15 backdrop-blur-md border border-white/25 rounded-2xl p-4 sm:p-5 text-white shrink-0 lg:min-w-[260px]">
                <div class="flex items-center justify-between gap-3 border-b border-white/15 pb-3 mb-3">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-blue-100">Status Perwalian</p>
                        <p class="text-sm font-black mt-0.5">
                            {{ $waliKelasGuruClean !== '' ? 'Wali Kelas ' . $waliKelasGuruClean : 'Guru Mata Pelajaran' }}
                        </p>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-white/20 flex items-center justify-center text-base">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                </div>
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-wider text-blue-100 mb-1.5">Mapel Diampu</p>
                    <div class="flex flex-wrap gap-1.5">
                        @forelse($profilMapelGuru as $mp)
                            <span class="px-2.5 py-0.5 rounded-lg bg-white/20 text-white text-[10px] font-extrabold border border-white/20">
                                {{ $mp }}
                            </span>
                        @empty
                            <span class="text-xs text-blue-100 italic">Sesuai Jadwal Mengajar</span>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- 2. KARTU RINGKASAN STATISTIK                              -->
    <!-- ========================================================= -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 animate-fade-in-up" style="animation-delay: 80ms;">
        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl shrink-0 border border-blue-100">
                <i class="fas fa-user-graduate"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Siswa Diajar</p>
                <p class="text-2xl font-black text-slate-800 mt-0.5">{{ $totalSiswaCount }} <span class="text-xs font-bold text-slate-400">Siswa</span></p>
                <p class="text-[11px] font-semibold text-slate-500">Tersebar di {{ $kelasSet->count() }} ruang kelas</p>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl shrink-0 border border-emerald-100">
                <i class="fas fa-user-check"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Presensi Rata-Rata</p>
                <p class="text-2xl font-black text-emerald-600 mt-0.5">
                    {{ $rataKehadiran !== null ? $rataKehadiran . '%' : '-' }}
                </p>
                <p class="text-[11px] font-semibold text-slate-500">
                    {{ $totalPertemuanSemua > 0 ? $totalHadirSemua . ' / ' . $totalPertemuanSemua . ' kehadiran tercatat' : 'Belum ada data presensi' }}
                </p>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl shrink-0 border border-amber-100">
                <i class="fas fa-award"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Rata-Rata Nilai (NA)</p>
                <p class="text-2xl font-black text-slate-800 mt-0.5">
                    {{ $rataNilaiNa !== null ? number_format($rataNilaiNa, 1) : '-' }}
                </p>
                <p class="text-[11px] font-semibold text-slate-500">
                    {{ $jumlahTuntasKkm }} dari {{ $siswaNilaiValid->count() }} siswa tuntas KKM
                </p>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl shrink-0 border border-indigo-100">
                <i class="fas fa-comment-dots"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Catatan Evaluasi</p>
                <p class="text-2xl font-black text-indigo-600 mt-0.5">
                    {{ $jumlahAdaCatatan }} <span class="text-sm font-bold text-slate-400">/ {{ $totalSiswaCount }}</span>
                </p>
                <p class="text-[11px] font-semibold text-slate-500">Siswa memiliki catatan guru</p>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- 3. FILTER KELAS, STATUS & PENCARIAN NAMA/NIS              -->
    <!-- ========================================================= -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 space-y-4 animate-fade-in-up" style="animation-delay: 140ms;">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex flex-col sm:flex-row sm:items-center gap-3.5">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 border border-blue-100">
                        <i class="fas fa-filter text-sm"></i>
                    </div>
                    <div>
                        <h3 class="font-black text-slate-800 text-sm leading-tight">Filter Tampilan Kelas</h3>
                        <p class="text-[11px] text-slate-400 font-medium">Menampilkan kelas sesuai jadwal &amp; perwalian</p>
                    </div>
                </div>

                <div class="flex items-center gap-2 overflow-x-auto pb-1 sm:pb-0 scroll-hide sm:ml-2">
                    <a href="{{ route('guru.siswa') }}"
                       class="shrink-0 px-4 py-2 rounded-xl text-xs font-extrabold transition-all flex items-center gap-2 {{ $filterKelasReq === '' ? 'bg-blue-600 text-white shadow-md shadow-blue-500/20' : 'bg-slate-50 text-slate-600 hover:bg-blue-50 hover:text-blue-600 border border-slate-200/70' }}">
                        <span>Semua Kelas</span>
                        <span class="px-1.5 py-0.5 rounded-md text-[10px] {{ $filterKelasReq === '' ? 'bg-white/20 text-white' : 'bg-slate-200/70 text-slate-600' }}">
                            {{ $semuaSiswaDiampu->count() }}
                        </span>
                    </a>

                    @foreach($kelasSet as $kItem)
                        <a href="{{ route('guru.siswa', ['kelas' => $kItem]) }}"
                           class="shrink-0 px-4 py-2 rounded-xl text-xs font-extrabold transition-all flex items-center gap-2 {{ $filterKelasReq === $kItem ? 'bg-blue-600 text-white shadow-md shadow-blue-500/20' : 'bg-slate-50 text-slate-600 hover:bg-blue-50 hover:text-blue-600 border border-slate-200/70' }}">
                            <span>Kelas {{ $kItem }}</span>
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] {{ $filterKelasReq === $kItem ? 'bg-white/20 text-white' : 'bg-slate-200/70 text-slate-600' }}">
                                {{ $countPerKelas[$kItem] ?? 0 }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="relative w-full lg:w-72">
                <input type="text"
                       x-model="searchQuery"
                       placeholder="Cari nama siswa atau NIS..."
                       class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-4 py-2.5 text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all placeholder-slate-400">
                <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
            </div>
        </div>

        <div class="pt-3.5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-[11px] font-bold text-slate-400 mr-1">Filter Status:</span>
                @foreach([
                    'semua'         => 'Semua Siswa',
                    'tuntas'        => 'Tuntas KKM',
                    'remedial'      => 'Perlu Bimbingan',
                    'belum_dinilai' => 'Belum Dinilai',
                    'ada_catatan'   => 'Ada Catatan',
                ] as $stKey => $stLabel)
                    <button type="button"
                            @click="statusFilter = '{{ $stKey }}'"
                            :class="statusFilter === '{{ $stKey }}'
                                ? 'bg-slate-800 text-white shadow-xs'
                                : 'bg-slate-50 text-slate-600 hover:bg-blue-50 hover:text-blue-700 border border-slate-200/70'"
                            class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold transition-all cursor-pointer">
                        {{ $stLabel }}
                    </button>
                @endforeach
            </div>

            <div class="flex items-center gap-2 text-[11px] font-bold text-slate-400">
                <span>KKM Kelas: <strong class="text-slate-600">75</strong></span>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- 4. TABEL RINGKAS: IDENTITAS, PRESENSI, NILAI & CATATAN    -->
    <!-- ========================================================= -->
    <form x-ref="formEvaluasi" action="{{ route('guru.siswa.simpan-nilai') }}" method="POST"
          class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden animate-fade-in-up" style="animation-delay: 200ms;">
        @csrf
        @if($taAktifId !== null)
            <input type="hidden" name="tahun_ajaran_id" value="{{ $taAktifId }}">
        @endif

        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-blue-600 text-white flex items-center justify-center text-xs shadow-sm">
                    <i class="fas fa-table"></i>
                </div>
                <div>
                    <h2 class="text-sm font-black text-slate-800 tracking-tight">
                        Rekapitulasi Akademik Siswa {{ $filterKelasReq !== '' ? '— Kelas ' . $filterKelasReq : '— Semua Kelas Diampu' }}
                    </h2>
                    <p class="text-[11px] text-slate-400 font-medium">Ringkasan presensi, capaian nilai NP/NK/NA, dan catatan evaluasi siswa</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-50 text-blue-700 border border-blue-200/80 text-[11px] font-extrabold">
                    <i class="fas fa-calendar-check text-blue-500"></i>
                    <span>TA. {{ $labelTa }} &bull; Smt {{ $labelSmt }}</span>
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200/80 text-[11px] font-extrabold">
                    <i class="fas fa-sync-alt text-emerald-500"></i>
                    <span>Tersinkron Admin &amp; Ortu</span>
                </span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-white border-b border-slate-200/80 text-[10px] font-black uppercase tracking-wider text-slate-400">
                        <th class="px-4 py-3.5 text-center w-12">No</th>
                        <th class="px-4 py-3.5">Identitas Siswa</th>
                        <th class="px-4 py-3.5 text-center">Presensi</th>
                        <th class="px-4 py-3.5 text-center">Capaian Nilai &amp; Predikat</th>
                        <th class="px-4 py-3.5 min-w-[250px]">Catatan Evaluasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($enrichedSiswas as $idx => $item)
                        @php
                            $searchKeywords     = mb_strtolower($item->nama_anak . ' ' . $item->nama_wali . ' ' . $item->nis . ' kelas ' . $item->kelas);
                            $isTuntasFlag       = ($item->tuntas === true) ? '1' : '0';
                            $isRemedialFlag     = ($item->tuntas === false) ? '1' : '0';
                            $isBelumDinilaiFlag = ($item->na === null) ? '1' : '0';
                            $hasCatatanFlag     = (count($item->catatan_list) > 0) ? '1' : '0';
                            $notesB64           = base64_encode(json_encode(array_values($item->catatan_list), JSON_UNESCAPED_UNICODE));

                            $presensiBadgeClass = 'bg-slate-50 text-slate-500 border-slate-200';
                            if ($item->persen_hadir !== null) {
                                if ($item->persen_hadir >= 90) {
                                    $presensiBadgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                                } elseif ($item->persen_hadir >= 75) {
                                    $presensiBadgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
                                } else {
                                    $presensiBadgeClass = 'bg-rose-50 text-rose-700 border-rose-200';
                                }
                            }
                        @endphp
                        <tr data-notes-b64="{{ $notesB64 }}"
                            data-search="{{ $searchKeywords }}"
                            data-tuntas="{{ $isTuntasFlag }}"
                            data-remedial="{{ $isRemedialFlag }}"
                            data-belum="{{ $isBelumDinilaiFlag }}"
                            data-catatan="{{ $hasCatatanFlag }}"
                            x-data="{
                                notesList: window.decodeNotesBase64($el.dataset.notesB64),
                                draftNotes: [],
                                newNoteText: '',
                                modalCatatan: false
                            }"
                            x-show="(searchQuery.trim() === '' || $el.dataset.search.includes(searchQuery.toLowerCase().trim()))
                                    && (statusFilter === 'semua'
                                        || (statusFilter === 'tuntas' && $el.dataset.tuntas === '1')
                                        || (statusFilter === 'remedial' && $el.dataset.remedial === '1')
                                        || (statusFilter === 'belum_dinilai' && $el.dataset.belum === '1')
                                        || (statusFilter === 'ada_catatan' && $el.dataset.catatan === '1'))"
                            class="hover:bg-blue-50/25 transition-colors">

                            <input type="hidden" name="nilai[{{ $item->id }}]" value="{{ $item->nilai_tugas_lama }}">
                            <input type="hidden" name="catatan_submitted[{{ $item->id }}]" value="1">
                            <input type="hidden" name="catatan[{{ $item->id }}]" :value="notesList.map(n => String(n).trim()).filter(n => n !== '').join('\n')">

                            <!-- 1. NO -->
                            <td class="px-4 py-4 text-center font-extrabold text-slate-400">
                                {{ $idx + 1 }}
                            </td>

                            <!-- 2. IDENTITAS SISWA + BADGE KELAS RINGKAS -->
                            <td class="px-4 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-600 text-white flex items-center justify-center text-xs font-black shadow-sm shrink-0">
                                        {{ $item->initials }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <p class="font-black text-slate-800 text-[13px] leading-tight truncate">{{ $item->nama_anak }}</p>
                                            <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-100 font-black text-[9px]">
                                                Kelas {{ $item->kelas }}
                                            </span>
                                            @if($item->is_wali_kelas)
                                                <span class="px-1.5 py-0.5 rounded-md bg-indigo-50 text-indigo-700 border border-indigo-100 font-extrabold text-[9px] uppercase">
                                                    Wali
                                                </span>
                                            @endif
                                        </div>
                                        <p class="text-[10px] text-slate-400 font-mono mt-0.5">NIS/ID: {{ $item->nis }}</p>
                                        @if($item->nama_wali !== '' && mb_strtolower($item->nama_wali) !== mb_strtolower($item->nama_anak))
                                            <p class="text-[10px] text-slate-400 font-medium truncate">Ortu/Wali: {{ $item->nama_wali }}</p>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <!-- 3. PRESENSI (TOTAL & PERSENTASE) -->
                            <td class="px-4 py-4 text-center">
                                @if($item->total_absen > 0)
                                    <div class="inline-flex flex-col items-center gap-1">
                                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl border font-black text-xs {{ $presensiBadgeClass }}">
                                            <span>{{ $item->persen_hadir }}%</span>
                                            <span class="opacity-40">&bull;</span>
                                            <span class="text-[11px]">{{ $item->hadir }}/{{ $item->total_absen }} Hadir</span>
                                        </div>
                                        <p class="text-[10px] font-bold text-slate-400">
                                            <span class="text-emerald-600">H:{{ $item->hadir }}</span> &bull;
                                            <span class="text-amber-600">S:{{ $item->sakit }}</span> &bull;
                                            <span class="text-blue-600">I:{{ $item->izin }}</span> &bull;
                                            <span class="text-rose-600">A:{{ $item->alpha }}</span>
                                        </p>
                                    </div>
                                @else
                                    <span class="inline-block px-3 py-1.5 rounded-xl bg-slate-50 text-slate-400 border border-slate-200/70 text-[10px] font-bold">
                                        Belum ada presensi
                                    </span>
                                @endif
                            </td>

                            <!-- 4. CAPAIAN NILAI (NP, NK, NA) & PREDIKAT -->
                            <td class="px-4 py-4 text-center">
                                <div class="inline-flex flex-col items-center gap-1.5">
                                    <div class="inline-flex items-center gap-1.5">
                                        <div class="px-2.5 py-1 rounded-xl bg-indigo-50/80 border border-indigo-100 text-center min-w-[44px]" title="Nilai Pengetahuan (NP)">
                                            <p class="text-[8px] font-extrabold text-indigo-400 uppercase">NP</p>
                                            <p class="text-xs font-black text-indigo-700">{{ $item->np !== null ? $item->np : '-' }}</p>
                                        </div>
                                        <div class="px-2.5 py-1 rounded-xl bg-emerald-50/80 border border-emerald-100 text-center min-w-[44px]" title="Nilai Keterampilan (NK)">
                                            <p class="text-[8px] font-extrabold text-emerald-500 uppercase">NK</p>
                                            <p class="text-xs font-black text-emerald-700">{{ $item->nk !== null ? $item->nk : '-' }}</p>
                                        </div>
                                        <div class="px-2.5 py-1 rounded-xl bg-amber-50 border border-amber-200 text-center min-w-[46px]" title="Nilai Akhir (NA)">
                                            <p class="text-[8px] font-extrabold text-amber-600 uppercase">NA</p>
                                            <p class="text-xs font-black text-slate-800">{{ $item->na !== null ? $item->na : '-' }}</p>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-1.5">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg text-[10px] font-black border {{ $item->badge_color }}">
                                            @if($item->na !== null)
                                                <span>{{ $item->predikat }}</span>
                                                <span class="opacity-60">&bull;</span>
                                                <span>{{ $item->ket_predikat }}</span>
                                            @else
                                                <span>Belum Dinilai</span>
                                            @endif
                                        </span>
                                        @if($item->tuntas !== null)
                                            <span class="text-[9px] font-extrabold {{ $item->tuntas ? 'text-emerald-600' : 'text-rose-600' }}">
                                                {{ $item->tuntas ? 'Tuntas' : 'Remedial' }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <!-- 5. CATATAN EVALUASI -->
                            <td class="px-4 py-4">
                                <div class="space-y-2 max-w-[270px]">
                                    <template x-if="notesList.length > 0">
                                        <div class="space-y-1.5">
                                            <template x-for="(noteItem, nIdx) in notesList" :key="nIdx">
                                                <div class="p-2.5 rounded-xl bg-amber-50/80 border border-amber-200/80 text-[11px] text-slate-700 leading-relaxed flex items-start gap-1.5">
                                                    <span class="px-1.5 py-0.5 rounded bg-amber-500 text-white text-[9px] font-black shrink-0 mt-0.5" x-text="nIdx + 1"></span>
                                                    <span x-text="noteItem"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </template>

                                    <button type="button"
                                            @click="draftNotes = [...notesList]; newNoteText = ''; modalCatatan = true"
                                            :class="notesList.length > 0
                                                ? 'bg-amber-50 text-amber-700 border-amber-200 hover:bg-amber-500 hover:text-white'
                                                : 'bg-white text-amber-600 border-amber-200/80 hover:bg-amber-500 hover:text-white'"
                                            class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-xl border text-[10px] font-black uppercase tracking-wider transition-all shadow-2xs cursor-pointer">
                                        <i class="fas" :class="notesList.length > 0 ? 'fa-plus-circle' : 'fa-plus'"></i>
                                        <span x-text="notesList.length > 0 ? 'Tambah / Kelola (' + notesList.length + ')' : 'Tulis Catatan'"></span>
                                    </button>
                                </div>

                                <!-- MODAL KELOLA MULTI-CATATAN EVALUASI -->
                                <template x-teleport="body">
                                    <div x-show="modalCatatan" style="display: none;" class="fixed inset-0 z-[999] flex items-center justify-center p-4">
                                        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" @click="modalCatatan = false"></div>

                                        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg relative z-10 p-6 md:p-7 border border-slate-100 space-y-4 max-h-[90vh] overflow-y-auto">
                                            <div class="flex items-center justify-between pb-3.5 border-b border-slate-100">
                                                <div class="flex items-center gap-3">
                                                    <div class="w-10 h-10 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center border border-amber-100">
                                                        <i class="fas fa-comment-dots"></i>
                                                    </div>
                                                    <div>
                                                        <h3 class="font-black text-slate-800 text-base">Catatan Evaluasi &amp; Perilaku</h3>
                                                        <p class="text-[11px] text-slate-400 font-medium">Tersinkron ke E-Rapor Admin &amp; Portal Ortu (TA. {{ $labelTa }})</p>
                                                    </div>
                                                </div>
                                                <button type="button" @click="modalCatatan = false"
                                                        class="w-8 h-8 rounded-full bg-slate-50 hover:bg-rose-50 text-slate-400 hover:text-rose-500 flex items-center justify-center transition-colors cursor-pointer">
                                                    <i class="fas fa-times text-xs"></i>
                                                </button>
                                            </div>

                                            <!-- Identitas Siswa -->
                                            <div class="flex items-center gap-3.5 p-3.5 rounded-2xl bg-blue-50/50 border border-blue-100/80">
                                                <div class="w-10 h-10 rounded-2xl bg-blue-600 text-white flex items-center justify-center text-xs font-black shrink-0">
                                                    {{ $item->initials }}
                                                </div>
                                                <div>
                                                    <p class="font-black text-slate-800 text-sm">{{ $item->nama_anak }}</p>
                                                    <p class="text-[11px] font-bold text-blue-600 mt-0.5">
                                                        Kelas {{ $item->kelas }} &bull; NIS: {{ $item->nis }}
                                                    </p>
                                                </div>
                                            </div>

                                            <!-- Daftar Catatan Tersimpan -->
                                            <div x-show="draftNotes.length > 0" class="space-y-2">
                                                <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">
                                                    Daftar Catatan (<span x-text="draftNotes.length"></span>):
                                                </p>
                                                <template x-for="(dNote, dIdx) in draftNotes" :key="dIdx">
                                                    <div class="flex items-start gap-2 p-2.5 rounded-2xl bg-amber-50/70 border border-amber-200/80">
                                                        <span class="px-2 py-0.5 rounded-lg bg-amber-500 text-white text-[10px] font-black shrink-0 mt-1" x-text="'#' + (dIdx + 1)"></span>
                                                        <textarea x-model="draftNotes[dIdx]" rows="2"
                                                                  class="flex-1 bg-white border border-amber-200 rounded-xl px-3 py-1.5 text-xs font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500"></textarea>
                                                        <button type="button" @click="draftNotes.splice(dIdx, 1)" title="Hapus catatan ini"
                                                                class="w-7 h-7 rounded-lg bg-white hover:bg-rose-50 text-slate-400 hover:text-rose-600 border border-slate-200 flex items-center justify-center shrink-0 mt-1 transition-colors cursor-pointer">
                                                            <i class="fas fa-trash-alt text-[10px]"></i>
                                                        </button>
                                                    </div>
                                                </template>
                                            </div>

                                            <!-- Tambah Catatan Baru -->
                                            <div class="space-y-2 pt-1">
                                                <label class="block text-[11px] font-black uppercase tracking-wider text-slate-500">
                                                    Tambah Catatan Baru
                                                </label>
                                                <textarea x-model="newNoteText" rows="3"
                                                          placeholder="Tuliskan catatan evaluasi atau perilaku baru untuk siswa ini..."
                                                          class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-4 py-3 text-xs font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:bg-white transition-all placeholder-slate-400"></textarea>

                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <div class="flex flex-wrap gap-1.5">
                                                        @foreach([
                                                            'Sangat aktif, disiplin, dan menunjukkan pemahaman materi dengan sangat baik.',
                                                            'Perkembangan belajar baik, pertahankan semangat dalam mengerjakan tugas tepat waktu.',
                                                            'Perlu lebih teliti dan aktif berlatih agar capaian kompetensi semakin optimal.'
                                                        ] as $tpl)
                                                            <button type="button"
                                                                    data-tpl="{{ $tpl }}"
                                                                    @click="newNoteText = $el.dataset.tpl"
                                                                    class="px-2.5 py-1 rounded-lg bg-slate-50 hover:bg-amber-50 text-slate-600 hover:text-amber-700 border border-slate-200 hover:border-amber-200 text-[10px] font-bold text-left transition-all cursor-pointer">
                                                                + {{ \Illuminate\Support\Str::limit($tpl, 38) }}
                                                            </button>
                                                        @endforeach
                                                    </div>

                                                    <button type="button"
                                                            x-show="newNoteText.trim() !== ''"
                                                            @click="draftNotes.push(newNoteText.trim()); newNoteText = ''"
                                                            class="px-3 py-1.5 rounded-xl bg-amber-100 hover:bg-amber-200 text-amber-800 text-[11px] font-extrabold inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                                                        <i class="fas fa-plus"></i> Tambahkan ke Daftar
                                                    </button>
                                                </div>
                                            </div>

                                            <div class="pt-3.5 border-t border-slate-100 flex items-center justify-end gap-2">
                                                <button type="button" @click="modalCatatan = false"
                                                        class="px-4 py-2.5 rounded-xl font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 text-xs transition-colors cursor-pointer">
                                                    Batal
                                                </button>
                                                <button type="button"
                                                        @click="if (newNoteText.trim() !== '') { draftNotes.push(newNoteText.trim()); newNoteText = ''; } notesList = draftNotes.map(n => String(n).trim()).filter(n => n !== ''); modalCatatan = false; $nextTick(() => $refs.formEvaluasi.submit());"
                                                        class="px-5 py-2.5 rounded-xl font-black bg-blue-600 hover:bg-blue-700 text-white text-xs shadow-md shadow-blue-500/20 inline-flex items-center gap-2 transition-all cursor-pointer">
                                                    <i class="fas fa-save"></i> Simpan Semua Catatan
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-16 text-center text-slate-400">
                                <div class="w-16 h-16 rounded-2xl bg-blue-50 text-blue-500 flex items-center justify-center text-2xl mx-auto mb-3">
                                    <i class="fas fa-users-slash"></i>
                                </div>
                                <p class="font-black text-base text-slate-700">Belum Ada Data Siswa</p>
                                <p class="text-xs text-slate-500 mt-1">
                                    Tidak ditemukan siswa pada kelas yang Anda ampu saat ini.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- FOOTER KETERANGAN -->
        <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/60 flex flex-col lg:flex-row lg:items-center justify-between gap-3 text-[11px] text-slate-500">
            <div class="font-extrabold text-slate-600">
                Total Ditampilkan: <span class="text-blue-600">{{ $enrichedSiswas->count() }}</span> Siswa Diajar
            </div>

            <div class="flex flex-wrap items-center gap-2 font-bold">
                <span class="px-2 py-0.5 rounded bg-white border border-slate-200 text-slate-600"><strong>H/S/I/A</strong>: Hadir, Sakit, Izin, Alpha</span>
                <span class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-100 text-indigo-700"><strong>NP</strong>: Pengetahuan</span>
                <span class="px-2 py-0.5 rounded bg-emerald-50 border border-emerald-100 text-emerald-700"><strong>NK</strong>: Keterampilan</span>
                <span class="px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-800"><strong>NA</strong>: Nilai Akhir (A: 90–100, B: 80–89, C: 70–79, D: &lt;70)</span>
            </div>
        </div>
    </form>

</div>
@endsection
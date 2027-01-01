@extends('layouts.admin')

@section('content')
@php
    $taAktifObj     = $ta_aktif ?? \App\Models\TahunAjaran::aktif();
    $taTerpilihObj   = $ta_terpilih ?? $taAktifObj;
    $taTerpilihId    = (int) ($taTerpilihObj->id ?? 0);
    $isPeriodeAktif  = isset($is_periode_aktif)
        ? (bool) $is_periode_aktif
        : ($taAktifObj && (int) $taAktifObj->id === $taTerpilihId);

    $daftarTaList = $daftar_ta ?? \App\Models\TahunAjaran::orderByDesc('is_active')
        ->orderByDesc('nama_tahun')
        ->orderByRaw("CASE WHEN LOWER(TRIM(semester)) = 'ganjil' THEN 1 ELSE 2 END ASC")
        ->get();

    // =========================================================================
    // KONEKTOR OTOMATIS KE DATA NILAI GURU & ADMIN (TERFILTER PER TAHUN AJARAN)
    // =========================================================================
    $tblMapel = \Illuminate\Support\Facades\Schema::hasTable('mata_pelajaran')
        ? 'mata_pelajaran'
        : (\Illuminate\Support\Facades\Schema::hasTable('mata_pelajarans') ? 'mata_pelajarans' : null);

    $daftarMapelAdmin = $tblMapel
        ? \Illuminate\Support\Facades\DB::table($tblMapel)->get()->keyBy('id')
        : collect();

    $mapelByNameAdmin = $daftarMapelAdmin->keyBy(fn ($m) => mb_strtolower(trim((string) $m->nama_mapel)));

    $tblJadwal = \Illuminate\Support\Facades\Schema::hasTable('jadwal')
        ? 'jadwal'
        : (\Illuminate\Support\Facades\Schema::hasTable('jadwals') ? 'jadwals' : null);

    if ($tblJadwal) {
        $qJadwalAdmin = \Illuminate\Support\Facades\DB::table($tblJadwal);
        if ($taTerpilihId > 0 && \Illuminate\Support\Facades\Schema::hasColumn($tblJadwal, 'tahun_ajaran_id')) {
            $qJadwalAdmin->where(function ($q) use ($taTerpilihId, $isPeriodeAktif) {
                $q->where('tahun_ajaran_id', $taTerpilihId);
                if ($isPeriodeAktif) {
                    $q->orWhereNull('tahun_ajaran_id');
                }
            });
        }
        $daftarJadwalAdmin = $qJadwalAdmin->get()->keyBy('id');
    } else {
        $daftarJadwalAdmin = collect();
    }

    $validJadwalIdsTerpilih = $daftarJadwalAdmin->keys()->map(fn ($id) => (int) $id)->toArray();
    $daftarGuruAdmin = \App\Models\User::where('role', 'guru')->get()->keyBy('id');

    $excludedGuruTables  = ['nilais', 'nilai_rapor', 'nilai_rapors', 'rapor', 'rapors'];
    $candidateGuruTables = ['penilaian_k13', 'penilaians', 'nilai_k13', 'nilai_gurus', 'nilai_siswas', 'nilai_mapels'];
    try {
        $dbName = \Illuminate\Support\Facades\DB::getDatabaseName();
        $foundTables = \Illuminate\Support\Facades\DB::table('information_schema.tables')
            ->where('table_schema', $dbName)
            ->where(function ($q) {
                $q->where('table_name', 'like', '%penilaian%')
                  ->orWhere('table_name', 'like', '%nilai%');
            })
            ->pluck('table_name')
            ->toArray();
        foreach ($foundTables as $ft) {
            $ftLower = mb_strtolower((string) $ft);
            if (!in_array($ftLower, $excludedGuruTables, true) && !in_array($ft, $candidateGuruTables, true)) {
                $candidateGuruTables[] = $ft;
            }
        }
    } catch (\Throwable $e) {
        // Fallback jika information_schema dibatasi
    }

    $guruRecordsAll = collect();
    foreach ($candidateGuruTables as $tblGuru) {
        if (\Illuminate\Support\Facades\Schema::hasTable($tblGuru)) {
            $qTbl = \Illuminate\Support\Facades\DB::table($tblGuru)->orderByDesc('id');

            if ($taTerpilihId > 0 && \Illuminate\Support\Facades\Schema::hasColumn($tblGuru, 'tahun_ajaran_id')) {
                $qTbl->where(function ($q) use ($taTerpilihId, $isPeriodeAktif) {
                    $q->where('tahun_ajaran_id', $taTerpilihId);
                    if ($isPeriodeAktif) {
                        $q->orWhereNull('tahun_ajaran_id');
                    }
                });
            } elseif (\Illuminate\Support\Facades\Schema::hasColumn($tblGuru, 'jadwal_id') && $tblJadwal && \Illuminate\Support\Facades\Schema::hasColumn($tblJadwal, 'tahun_ajaran_id')) {
                if (!empty($validJadwalIdsTerpilih)) {
                    $qTbl->whereIn('jadwal_id', $validJadwalIdsTerpilih);
                } else {
                    $qTbl->whereRaw('1 = 0');
                }
            }

            $rowsTbl = $qTbl->get();
            foreach ($rowsTbl as $rt) {
                $rt->_source_table = $tblGuru;
                $guruRecordsAll->push($rt);
            }
        }
    }

    $allNilaiAdmin = collect();
    foreach (['nilai_rapor', 'nilais'] as $tblRaporAdm) {
        if (\Illuminate\Support\Facades\Schema::hasTable($tblRaporAdm)) {
            $qAdm = \Illuminate\Support\Facades\DB::table($tblRaporAdm);
            if ($taTerpilihId > 0 && \Illuminate\Support\Facades\Schema::hasColumn($tblRaporAdm, 'tahun_ajaran_id')) {
                $qAdm->where(function ($q) use ($taTerpilihId, $isPeriodeAktif) {
                    $q->where('tahun_ajaran_id', $taTerpilihId);
                    if ($isPeriodeAktif) {
                        $q->orWhereNull('tahun_ajaran_id');
                    }
                });
            }
            $allNilaiAdmin = $allNilaiAdmin->merge($qAdm->get());
        }
    }

    $hitungPredikatAdmin = function ($n) {
        if ($n === null || $n === '' || !is_numeric($n)) return '-';
        $num = (float) $n;
        if ($num >= 90) return 'A';
        if ($num >= 80) return 'B';
        if ($num >= 70) return 'C';
        return 'D';
    };

    $extractNilaiAngka = function ($rec, $preferredCols = []) {
        $cols = array_merge($preferredCols, ['nilai_akhir', 'na', 'nilai', 'rata_rata', 'nilai_rapor', 'skor', 'nilai_kd']);
        foreach ($cols as $col) {
            if (isset($rec->$col) && $rec->$col !== '' && is_numeric($rec->$col)) {
                return round((float) $rec->$col, 2);
            }
        }
        $komponen = [];
        foreach (['nph', 'npts', 'npas', 'nilai_harian', 'nilai_uts', 'nilai_uas'] as $kc) {
            if (isset($rec->$kc) && $rec->$kc !== '' && is_numeric($rec->$kc)) {
                $komponen[] = (float) $rec->$kc;
            }
        }
        return count($komponen) > 0 ? round(array_sum($komponen) / count($komponen), 2) : null;
    };

    $rekapPerSiswa = [];
    $allClassNa = [];

    foreach ($siswas as $s) {
        $byMapel = [];

        $recordsGuruSiswa = $guruRecordsAll->filter(function ($r) use ($s) {
            if (isset($r->siswa_id) && $r->siswa_id !== '' && (int) $r->siswa_id === (int) $s->id) return true;
            if (isset($r->user_id) && $r->user_id !== '' && (int) $r->user_id === (int) $s->id) return true;
            if (isset($r->murid_id) && $r->murid_id !== '' && (int) $r->murid_id === (int) $s->id) return true;
            if (isset($r->student_id) && $r->student_id !== '' && (int) $r->student_id === (int) $s->id) return true;
            if (!empty($s->siswa_id) && isset($r->siswa_id) && $r->siswa_id !== '' && (int) $r->siswa_id === (int) $s->siswa_id) return true;
            if (!empty($s->username) && isset($r->nisn) && trim((string) $r->nisn) === trim((string) $s->username)) return true;
            if (!empty($s->username) && isset($r->nis) && trim((string) $r->nis) === trim((string) $s->username)) return true;
            if (!empty($s->name) && isset($r->nama_siswa) && mb_strtolower(trim((string) $r->nama_siswa)) === mb_strtolower(trim((string) $s->name))) return true;
            return false;
        });

        foreach ($recordsGuruSiswa as $rec) {
            $jadwalObj = !empty($rec->jadwal_id) ? $daftarJadwalAdmin->get((int) $rec->jadwal_id) : null;
            $mapelId   = $rec->mapel_id ?? ($rec->mata_pelajaran_id ?? ($jadwalObj->mapel_id ?? null));
            $mapelObj  = $mapelId ? $daftarMapelAdmin->get((int) $mapelId) : null;

            $namaMapel = $mapelObj->nama_mapel
                ?? ($rec->mata_pelajaran ?? ($rec->nama_mapel ?? ($jadwalObj->mata_pelajaran ?? null)));

            if (!$namaMapel) continue;

            if (!$mapelObj) {
                $mapelObj = $mapelByNameAdmin->get(mb_strtolower(trim((string) $namaMapel)));
            }

            $kkmMapel = $mapelObj->kkm ?? 75;
            $keyMpl   = mb_strtolower(trim((string) $namaMapel));

            $guruId   = $rec->guru_id ?? ($jadwalObj->guru_id ?? null);
            $guruObj  = $guruId ? $daftarGuruAdmin->get((int) $guruId) : null;
            $namaGuru = $guruObj->name ?? ($rec->nama_guru ?? '');

            if (!isset($byMapel[$keyMpl])) {
                $byMapel[$keyMpl] = [
                    'nama_mapel' => $namaMapel,
                    'nama_guru'  => $namaGuru,
                    'kkm'        => $kkmMapel,
                    'np_list'    => [],
                    'nk_list'    => [],
                    'np'         => null,
                    'nk'         => null,
                    'desk_np'    => '',
                    'desk_nk'    => '',
                    'rincian_np' => [],
                    'rincian_nk' => [],
                ];
            } elseif ($byMapel[$keyMpl]['nama_guru'] === '' && $namaGuru !== '') {
                $byMapel[$keyMpl]['nama_guru'] = $namaGuru;
            }

            $jenisRaw   = mb_strtolower(trim((string) ($rec->jenis ?? ($rec->aspek ?? ($rec->kategori ?? '')))));
            $rincianRaw = $rec->rincian_kd ?? ($rec->detail_kd ?? ($rec->data_kd ?? null));
            $decodedRin = is_string($rincianRaw) ? json_decode($rincianRaw, true) : $rincianRaw;
            $rincianArr = is_array($decodedRin) ? array_values($decodedRin) : [];

            if (isset($rec->np) || isset($rec->nilai_pengetahuan) || isset($rec->nk) || isset($rec->nilai_keterampilan)) {
                $npDirect = $extractNilaiAngka($rec, ['np', 'nilai_pengetahuan', 'nilai_p']);
                $nkDirect = $extractNilaiAngka($rec, ['nk', 'nilai_keterampilan', 'nilai_k']);
                if ($npDirect !== null && $byMapel[$keyMpl]['np'] === null) {
                    $byMapel[$keyMpl]['np'] = $npDirect;
                }
                if ($nkDirect !== null && $byMapel[$keyMpl]['nk'] === null) {
                    $byMapel[$keyMpl]['nk'] = $nkDirect;
                }
                if ($byMapel[$keyMpl]['desk_np'] === '') {
                    $deskNpCandidate = trim((string) ($rec->deskripsi_np ?? ($rec->deskripsi ?? '')));
                    if ($deskNpCandidate !== '') {
                        $byMapel[$keyMpl]['desk_np'] = $deskNpCandidate;
                    }
                }
                if ($byMapel[$keyMpl]['desk_nk'] === '' && !empty($rec->deskripsi_nk)) {
                    $byMapel[$keyMpl]['desk_nk'] = trim((string) $rec->deskripsi_nk);
                }
                continue;
            }

            $val  = $extractNilaiAngka($rec);
            $desk = trim((string) ($rec->deskripsi ?? ($rec->catatan ?? ($rec->keterangan ?? ''))));

            $isPengetahuan  = str_contains($jenisRaw, 'pengetahuan') || $jenisRaw === 'np' || str_contains($jenisRaw, 'ki3') || str_contains($jenisRaw, 'ki-3');
            $isKeterampilan = str_contains($jenisRaw, 'keterampilan') || $jenisRaw === 'nk' || str_contains($jenisRaw, 'ki4') || str_contains($jenisRaw, 'ki-4');

            if (!$isPengetahuan && !$isKeterampilan && !empty($rec->kode_kd)) {
                $kodeKdStr = trim((string) $rec->kode_kd);
                if (str_starts_with($kodeKdStr, '3')) $isPengetahuan = true;
                elseif (str_starts_with($kodeKdStr, '4')) $isKeterampilan = true;
            }

            if ($isPengetahuan) {
                if ($val !== null) {
                    $byMapel[$keyMpl]['np_list'][] = $val;
                    if ($byMapel[$keyMpl]['np'] === null) $byMapel[$keyMpl]['np'] = $val;
                }
                if ($byMapel[$keyMpl]['desk_np'] === '' && $desk !== '') {
                    $byMapel[$keyMpl]['desk_np'] = $desk;
                }
                if (!empty($rincianArr) && empty($byMapel[$keyMpl]['rincian_np'])) {
                    $byMapel[$keyMpl]['rincian_np'] = $rincianArr;
                } elseif (!empty($rec->kode_kd)) {
                    $byMapel[$keyMpl]['rincian_np'][] = [
                        'kd'   => $rec->kode_kd,
                        'nph'  => $rec->nph ?? '-',
                        'npts' => $rec->npts ?? '-',
                        'npas' => $rec->npas ?? '-',
                        'na'   => $val ?? '-',
                    ];
                }
            } elseif ($isKeterampilan) {
                if ($val !== null) {
                    $byMapel[$keyMpl]['nk_list'][] = $val;
                    if ($byMapel[$keyMpl]['nk'] === null) $byMapel[$keyMpl]['nk'] = $val;
                }
                if ($byMapel[$keyMpl]['desk_nk'] === '' && $desk !== '') {
                    $byMapel[$keyMpl]['desk_nk'] = $desk;
                }
                if (!empty($rincianArr) && empty($byMapel[$keyMpl]['rincian_nk'])) {
                    $byMapel[$keyMpl]['rincian_nk'] = $rincianArr;
                } elseif (!empty($rec->kode_kd)) {
                    $byMapel[$keyMpl]['rincian_nk'][] = [
                        'kd'   => $rec->kode_kd,
                        'opt1' => $rec->opt1 ?? ($rec->nph ?? '-'),
                        'opt2' => $rec->opt2 ?? ($rec->npts ?? '-'),
                        'opt3' => $rec->opt3 ?? ($rec->npas ?? '-'),
                        'na'   => $val ?? '-',
                    ];
                }
            } else {
                if ($val !== null && $byMapel[$keyMpl]['np'] === null) {
                    $byMapel[$keyMpl]['np'] = $val;
                    if ($desk !== '') $byMapel[$keyMpl]['desk_np'] = $desk;
                }
            }
        }

        $recordsAdminSiswa = $allNilaiAdmin->filter(function ($r) use ($s) {
            return (isset($r->user_id) && $r->user_id !== '' && (int) $r->user_id === (int) $s->id)
                || (isset($r->siswa_id) && $r->siswa_id !== '' && (int) $r->siswa_id === (int) $s->id);
        });

        foreach ($recordsAdminSiswa as $ra) {
            $namaMpl = $ra->mata_pelajaran ?? null;
            if (!$namaMpl) continue;
            $keyMpl = mb_strtolower(trim((string) $namaMpl));
            $mplObj = $mapelByNameAdmin->get($keyMpl);

            $npAdm = $ra->np ?? $ra->nilai_pengetahuan ?? ((isset($ra->nilai_tugas) && is_numeric($ra->nilai_tugas) && (float) $ra->nilai_tugas > 0) ? $ra->nilai_tugas : null);
            $nkAdm = $ra->nk ?? $ra->nilai_keterampilan ?? ((isset($ra->nilai_uts) && is_numeric($ra->nilai_uts) && (float) $ra->nilai_uts > 0) ? $ra->nilai_uts : null);
            $naAdmVal = (isset($ra->nilai_akhir) && is_numeric($ra->nilai_akhir)) ? (float) $ra->nilai_akhir : 0.0;

            if ($npAdm === null && $nkAdm === null && $naAdmVal <= 0) continue;

            if (!isset($byMapel[$keyMpl])) {
                $byMapel[$keyMpl] = [
                    'nama_mapel' => $namaMpl,
                    'nama_guru'  => '',
                    'kkm'        => $ra->kkm ?? ($mplObj->kkm ?? 75),
                    'np_list'    => [],
                    'nk_list'    => [],
                    'np'         => null,
                    'nk'         => null,
                    'desk_np'    => '',
                    'desk_nk'    => '',
                    'rincian_np' => [],
                    'rincian_nk' => [],
                ];
            }

            if ($npAdm !== null && is_numeric($npAdm) && (float) $npAdm > 0) {
                $byMapel[$keyMpl]['np'] = round((float) $npAdm, 2);
            }
            if ($nkAdm !== null && is_numeric($nkAdm) && (float) $nkAdm > 0) {
                $byMapel[$keyMpl]['nk'] = round((float) $nkAdm, 2);
            }
            if (!empty($ra->deskripsi_np)) $byMapel[$keyMpl]['desk_np'] = trim((string) $ra->deskripsi_np);
            if (!empty($ra->deskripsi_nk)) $byMapel[$keyMpl]['desk_nk'] = trim((string) $ra->deskripsi_nk);
            if ($byMapel[$keyMpl]['desk_np'] === '' && !empty($ra->deskripsi)) {
                $byMapel[$keyMpl]['desk_np'] = trim((string) $ra->deskripsi);
            }
        }

        $detailList = [];
        $listNp = [];
        $listNk = [];
        $listNa = [];

        foreach ($byMapel as $item) {
            $np = $item['np'];
            $nk = $item['nk'];
            if ($np === null && $nk === null) continue;

            $na = ($np !== null && $nk !== null)
                ? round(($np + $nk) / 2, 1)
                : ($np ?? $nk);

            if ($np !== null) $listNp[] = $np;
            if ($nk !== null) $listNk[] = $nk;
            if ($na !== null) $listNa[] = $na;

            $detailList[] = [
                'nama_mapel' => $item['nama_mapel'],
                'nama_guru'  => $item['nama_guru'],
                'kkm'        => $item['kkm'],
                'np'         => $np,
                'pred_np'    => $hitungPredikatAdmin($np),
                'nk'         => $nk,
                'pred_nk'    => $hitungPredikatAdmin($nk),
                'na'         => $na,
                'pred_na'    => $hitungPredikatAdmin($na),
                'tuntas'     => $na !== null ? ($na >= (float) $item['kkm']) : null,
                'desk_np'    => $item['desk_np'],
                'desk_nk'    => $item['desk_nk'],
                'rincian_np' => $item['rincian_np'],
                'rincian_nk' => $item['rincian_nk'],
            ];
        }

        $avgNaSiswa = count($listNa) > 0 ? round(array_sum($listNa) / count($listNa), 1) : null;
        if ($avgNaSiswa !== null) {
            $allClassNa[] = $avgNaSiswa;
        }

        $rekapPerSiswa[$s->id] = [
            'avg_np'       => count($listNp) > 0 ? round(array_sum($listNp) / count($listNp), 1) : null,
            'avg_nk'       => count($listNk) > 0 ? round(array_sum($listNk) / count($listNk), 1) : null,
            'avg_na'       => $avgNaSiswa,
            'jumlah_mapel' => count($detailList),
            'detail_mapel' => $detailList,
        ];
    }

    $totalSiswaCount    = $siswas->count();
    $totalTerkunciCount = $siswas->where('is_locked', true)->count();
    $totalTerbukaCount  = $siswas->where('is_locked', false)->count();
    $rataRataKelasNa    = count($allClassNa) > 0 ? round(array_sum($allClassNa) / count($allClassNa), 1) : '-';
@endphp

<div class="max-w-7xl mx-auto pt-3 sm:pt-5 pb-10 space-y-6"
     x-data="{
        searchSiswa: '',
        filterStatus: 'semua',
        modalSiswa: null
     }"
     @keydown.escape.window="modalSiswa = null">

    <!-- HEADER HALAMAN (DALAM KARTU BERSIH AGAR TIDAK TERTIMPA NAVBAR) -->
    <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-2xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1.5">
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-xl sm:text-2xl font-black text-slate-800 tracking-tight">Data Nilai &amp; e-Rapor</h1>
                @if($taTerpilihObj)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-black border {{ $isPeriodeAktif ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-amber-50 text-amber-700 border-amber-200' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $isPeriodeAktif ? 'bg-blue-600' : 'bg-amber-500' }}"></span>
                        {{ $isPeriodeAktif ? 'PERIODE AKTIF' : 'ARSIP PERIODE' }}: TA {{ $taTerpilihObj->nama_tahun }} • Smt {{ $taTerpilihObj->semester }}
                    </span>
                @endif
            </div>
            <p class="text-slate-500 text-xs sm:text-sm">Rekapitulasi terintegrasi nilai <strong>NP</strong>, <strong>NK</strong>, dan <strong>NA</strong> dari inputan guru, penguncian nilai, serta cetak Rapor Resmi.</p>
        </div>

        <div class="shrink-0">
            @if($isPeriodeAktif)
                <form action="{{ route('admin.rapor.kunci-semua') }}" method="POST"
                      onsubmit="return confirm('Yakin ingin mengunci seluruh nilai siswa pada semester aktif ini? Setelah dikunci, data nilai tidak bisa diubah lagi!');">
                    @csrf
                    <button type="submit"
                            class="bg-rose-600 hover:bg-rose-700 text-white font-extrabold text-xs py-3 px-5 rounded-2xl shadow-md shadow-rose-600/20 transition-all inline-flex items-center gap-2 whitespace-nowrap cursor-pointer">
                        <i class="fas fa-lock"></i>
                        <span>Kunci Semua Nilai</span>
                    </button>
                </form>
            @else
                <a href="{{ route('admin.rapor.index') }}"
                   class="bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-xs py-3 px-5 rounded-2xl shadow-md shadow-blue-600/20 transition-all inline-flex items-center gap-2 whitespace-nowrap">
                    <i class="fas fa-calendar-check"></i>
                    <span>Kembali ke Semester Aktif</span>
                </a>
            @endif
        </div>
    </div>

    <!-- ALERT NOTIFIKASI -->
    @if(session('success'))
        <div class="bg-emerald-50 text-emerald-700 px-5 py-4 rounded-2xl font-bold text-xs sm:text-sm border border-emerald-200 flex items-center justify-between gap-3 shadow-2xs">
            <div class="flex items-center gap-3">
                <i class="fas fa-check-circle text-lg text-emerald-600 shrink-0"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 cursor-pointer"><i class="fas fa-times"></i></button>
        </div>
    @endif
    @if(session('error'))
        <div class="bg-rose-50 text-rose-700 px-5 py-4 rounded-2xl font-bold text-xs sm:text-sm border border-rose-200 flex items-center justify-between gap-3 shadow-2xs">
            <div class="flex items-center gap-3">
                <i class="fas fa-exclamation-triangle text-lg text-rose-600 shrink-0"></i>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-400 hover:text-rose-700 cursor-pointer"><i class="fas fa-times"></i></button>
        </div>
    @endif
    @if($errors->any())
        <div class="bg-rose-50 text-rose-700 px-5 py-4 rounded-2xl font-bold border border-rose-200 shadow-2xs">
            <ul class="list-disc pl-5 text-xs sm:text-sm space-y-1">
                @foreach($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </div>
    @endif

    <!-- 4 KARTU RINGKASAN STATISTIK -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-2xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-black uppercase tracking-wider text-slate-400">Total Siswa</p>
                <p class="text-2xl font-black text-slate-800 mt-1">{{ $totalSiswaCount }}</p>
                <p class="text-[11px] font-semibold text-slate-500 mt-0.5">{{ $kelasAktif === 'Semua Kelas' ? 'Semua Kelas' : 'Kelas ' . $kelasAktif }}</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-lg shrink-0">
                <i class="fas fa-users"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-2xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-black uppercase tracking-wider text-amber-600">Nilai Terbuka</p>
                <p class="text-2xl font-black text-slate-800 mt-1">{{ $totalTerbukaCount }}</p>
                <p class="text-[11px] font-semibold text-slate-500 mt-0.5">Dapat diinput/edit</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg shrink-0">
                <i class="fas fa-lock-open"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-2xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-black uppercase tracking-wider text-rose-600">Nilai Terkunci</p>
                <p class="text-2xl font-black text-slate-800 mt-1">{{ $totalTerkunciCount }}</p>
                <p class="text-[11px] font-semibold text-slate-500 mt-0.5">Siap cetak rapor</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-lg shrink-0">
                <i class="fas fa-shield-alt"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-2xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-black uppercase tracking-wider text-emerald-600">Rata-Rata NA</p>
                <p class="text-2xl font-black text-slate-800 mt-1">{{ $rataRataKelasNa }}</p>
                <p class="text-[11px] font-semibold text-slate-500 mt-0.5">Capaian akhir siswa</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg shrink-0">
                <i class="fas fa-chart-line"></i>
            </div>
        </div>
    </div>

    <!-- PANEL FILTER PERIODE, KELAS, STATUS & PENCARIAN (RAPI & TIDAK TERPOTONG) -->
    <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-2xs space-y-4">
        <!-- Baris 1: Tab Status & Indikator Sinkronisasi -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-extrabold text-slate-500 mr-1"><i class="fas fa-filter text-blue-500 mr-1"></i> Status:</span>
                <button type="button" @click="filterStatus = 'semua'"
                        :class="filterStatus === 'semua' ? 'bg-slate-800 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                        class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition-colors whitespace-nowrap cursor-pointer">
                    Semua ({{ $totalSiswaCount }})
                </button>
                <button type="button" @click="filterStatus = 'terbuka'"
                        :class="filterStatus === 'terbuka' ? 'bg-amber-500 text-white shadow-2xs' : 'bg-amber-50 text-amber-700 hover:bg-amber-100'"
                        class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition-colors whitespace-nowrap cursor-pointer">
                    Terbuka ({{ $totalTerbukaCount }})
                </button>
                <button type="button" @click="filterStatus = 'terkunci'"
                        :class="filterStatus === 'terkunci' ? 'bg-rose-600 text-white shadow-2xs' : 'bg-rose-50 text-rose-700 hover:bg-rose-100'"
                        class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition-colors whitespace-nowrap cursor-pointer">
                    Terkunci ({{ $totalTerkunciCount }})
                </button>
            </div>

            <span class="inline-flex items-center gap-1.5 text-emerald-700 font-extrabold text-xs">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> Terhubung Otomatis ke Nilai Guru
            </span>
        </div>

        <!-- Baris 2: Input Pencarian + Dropdown Tahun Ajaran + Dropdown Kelas -->
        <form action="{{ route('admin.rapor.index') }}" method="GET" id="formFilterRapor"
              class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <div class="relative md:col-span-5">
                <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                <input type="text" x-model="searchSiswa" placeholder="Cari nama siswa atau NISN..."
                       class="w-full h-10 pl-9 pr-4 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 placeholder:font-medium focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
            </div>

            <div class="md:col-span-4">
                <select name="tahun_ajaran_id" onchange="document.getElementById('formFilterRapor').submit()"
                        class="w-full h-10 bg-blue-50/70 border border-blue-200 rounded-xl px-3.5 text-xs font-extrabold text-blue-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 cursor-pointer">
                    @foreach($daftarTaList as $taItem)
                        <option value="{{ $taItem->id }}" {{ (int) $taItem->id === $taTerpilihId ? 'selected' : '' }}>
                            TA {{ $taItem->nama_tahun }} • Smt {{ $taItem->semester }}{{ $taItem->is_active ? ' (Aktif)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-3">
                <select name="kelas" onchange="document.getElementById('formFilterRapor').submit()"
                        class="w-full h-10 bg-slate-50 border border-slate-200 rounded-xl px-3.5 text-xs font-extrabold text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 cursor-pointer">
                    <option value="Semua Kelas" {{ trim((string) $kelasAktif) === 'Semua Kelas' ? 'selected' : '' }}>Semua Ruang Kelas</option>
                    @foreach($daftar_kelas as $k)
                        <option value="{{ $k->nama_kelas }}" {{ trim((string) $kelasAktif) === trim((string) $k->nama_kelas) ? 'selected' : '' }}>Kelas {{ $k->nama_kelas }}</option>
                    @endforeach
                </select>
            </div>
        </form>

        <!-- Baris 3: Keterangan Singkatan Nilai -->
        <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2 text-[11px] font-bold text-slate-600">
            <span class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-100"><strong>NP</strong>: Nilai Pengetahuan</span>
            <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-100"><strong>NK</strong>: Nilai Keterampilan</span>
            <span class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 border border-amber-200"><strong>NA</strong>: Nilai Akhir</span>
            <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600"><strong>KD</strong>: Kompetensi Dasar • <strong>NPH</strong> • <strong>NPTS</strong> • <strong>NPAS</strong></span>
        </div>
    </div>

    <!-- TABEL DATA SISWA & REKAP NILAI -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/90 text-slate-500 text-[11px] uppercase tracking-wider border-b border-slate-200/80">
                        <th class="px-4 py-4 font-black text-center w-12 whitespace-nowrap">No</th>
                        <th class="px-5 py-4 font-black min-w-[260px] whitespace-nowrap">Peserta Didik</th>
                        <th class="px-4 py-4 font-black text-center whitespace-nowrap">Kelas</th>
                        <th class="px-4 py-4 font-black text-center text-indigo-700 whitespace-nowrap">Rata-Rata NP</th>
                        <th class="px-4 py-4 font-black text-center text-emerald-700 whitespace-nowrap">Rata-Rata NK</th>
                        <th class="px-4 py-4 font-black text-center text-amber-700 whitespace-nowrap">Rata-Rata NA</th>
                        <th class="px-4 py-4 font-black text-center whitespace-nowrap">Status</th>
                        <th class="px-5 py-4 font-black text-right whitespace-nowrap">Aksi &amp; Rekap</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($siswas as $siswa)
                        @php
                            $rekap = $rekapPerSiswa[$siswa->id] ?? ['avg_np' => null, 'avg_nk' => null, 'avg_na' => null, 'jumlah_mapel' => 0, 'detail_mapel' => []];
                            $searchKey = mb_strtolower(($siswa->name ?? '') . ' ' . ($siswa->username ?? '') . ' ' . ($siswa->kelas ?? ''));
                            $statusStr = $siswa->is_locked ? 'terkunci' : 'terbuka';

                            $inisial = collect(explode(' ', trim((string) $siswa->name)))
                                ->filter()
                                ->take(2)
                                ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
                                ->implode('') ?: 'S';

                            $modalPayload = [
                                'nama'         => $siswa->name,
                                'nisn'         => $siswa->username,
                                'kelas'        => $siswa->kelas ?? '-',
                                'avg_np'       => $rekap['avg_np'],
                                'avg_nk'       => $rekap['avg_nk'],
                                'avg_na'       => $rekap['avg_na'],
                                'detail_mapel' => $rekap['detail_mapel'],
                            ];

                            $inputUrl = route('admin.rapor.input', $siswa->id) . ($taTerpilihId > 0 ? '?tahun_ajaran_id=' . $taTerpilihId : '');
                            $cetakParams = array_filter([
                                'siswa_id'        => $siswa->id,
                                'tahun_ajaran_id' => $taTerpilihId > 0 ? $taTerpilihId : null,
                            ], fn ($v) => $v !== null);
                        @endphp
                        <tr data-search="{{ $searchKey }}"
                            x-show="(filterStatus === 'semua' || filterStatus === '{{ $statusStr }}') && (searchSiswa.trim() === '' || ($el.dataset.search || '').includes(searchSiswa.trim().toLowerCase()))"
                            class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-4 py-4 text-center text-slate-400 font-bold text-xs whitespace-nowrap">{{ $loop->iteration }}</td>

                            <!-- Identitas Siswa -->
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3.5">
                                    <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-700 font-black text-xs flex items-center justify-center shrink-0 border border-blue-100">
                                        {{ $inisial }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-extrabold text-slate-800 text-sm leading-snug capitalize">{{ $siswa->name }}</p>
                                        <div class="flex items-center gap-2 mt-0.5 text-[11px] whitespace-nowrap">
                                            <span class="text-slate-500 font-mono">NISN: {{ $siswa->username }}</span>
                                            <span class="text-slate-300">•</span>
                                            <span class="{{ $rekap['jumlah_mapel'] > 0 ? 'text-emerald-600 font-extrabold' : 'text-slate-400 font-bold' }}">
                                                {{ $rekap['jumlah_mapel'] }} Mapel Dinilai
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- Kelas -->
                            <td class="px-4 py-4 text-center whitespace-nowrap">
                                <span class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-slate-100 text-slate-700 font-black text-xs">
                                    {{ $siswa->kelas ?? '-' }}
                                </span>
                            </td>

                            <!-- Rata-Rata NP -->
                            <td class="px-4 py-4 text-center whitespace-nowrap">
                                @if($rekap['avg_np'] !== null)
                                    <span class="inline-flex items-center justify-center min-w-[48px] px-2.5 py-1 rounded-xl bg-indigo-50 text-indigo-700 border border-indigo-200/80 font-black text-xs">
                                        {{ $rekap['avg_np'] }}
                                    </span>
                                @else
                                    <span class="text-slate-300 font-bold text-xs">—</span>
                                @endif
                            </td>

                            <!-- Rata-Rata NK -->
                            <td class="px-4 py-4 text-center whitespace-nowrap">
                                @if($rekap['avg_nk'] !== null)
                                    <span class="inline-flex items-center justify-center min-w-[48px] px-2.5 py-1 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200/80 font-black text-xs">
                                        {{ $rekap['avg_nk'] }}
                                    </span>
                                @else
                                    <span class="text-slate-300 font-bold text-xs">—</span>
                                @endif
                            </td>

                            <!-- Rata-Rata NA -->
                            <td class="px-4 py-4 text-center whitespace-nowrap">
                                @if($rekap['avg_na'] !== null)
                                    <span class="inline-flex items-center justify-center min-w-[48px] px-2.5 py-1 rounded-xl bg-amber-50 text-amber-800 border border-amber-200 font-black text-xs">
                                        {{ $rekap['avg_na'] }}
                                    </span>
                                @else
                                    <span class="text-slate-300 font-bold text-xs">—</span>
                                @endif
                            </td>

                            <!-- Status -->
                            <td class="px-4 py-4 text-center whitespace-nowrap">
                                @if($siswa->is_locked)
                                    <span class="inline-flex items-center gap-1.5 bg-rose-50 text-rose-600 text-[10px] font-black px-3 py-1.5 rounded-full border border-rose-200 whitespace-nowrap">
                                        <i class="fas fa-lock text-[9px]"></i> TERKUNCI
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 bg-amber-50 text-amber-700 text-[10px] font-black px-3 py-1.5 rounded-full border border-amber-200 whitespace-nowrap">
                                        <i class="fas fa-unlock text-[9px]"></i> TERBUKA
                                    </span>
                                @endif
                            </td>

                            <!-- Aksi -->
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-2">
                                    <button type="button"
                                            @click="modalSiswa = {{ \Illuminate\Support\Js::from($modalPayload) }}"
                                            class="px-3.5 py-2 rounded-xl bg-indigo-50 text-indigo-700 hover:bg-indigo-600 hover:text-white inline-flex items-center gap-1.5 transition-all text-[11px] font-extrabold border border-indigo-200/70 whitespace-nowrap cursor-pointer"
                                            title="Lihat Rekap NP, NK, NA & Rincian KD">
                                        <i class="fas fa-eye"></i>
                                        <span>Rekap KD</span>
                                    </button>

                                    @if($isPeriodeAktif && !$siswa->is_locked)
                                        <a href="{{ $inputUrl }}"
                                           class="px-3.5 py-2 rounded-xl bg-blue-600 text-white hover:bg-blue-700 inline-flex items-center gap-1.5 transition-all shadow-2xs text-[11px] font-extrabold whitespace-nowrap">
                                            <i class="fas fa-edit"></i>
                                            <span>Input Nilai</span>
                                        </a>
                                    @endif

                                    <a href="{{ route('admin.rapor.cetak', $cetakParams) }}" target="_blank"
                                       class="px-3.5 py-2 rounded-xl bg-slate-800 text-white hover:bg-slate-900 inline-flex items-center gap-1.5 transition-all shadow-2xs text-[11px] font-extrabold whitespace-nowrap">
                                        <i class="fas fa-print text-amber-400"></i>
                                        <span>Cetak</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-14 text-center text-slate-400">
                                <i class="fas fa-file-signature text-5xl mb-3 opacity-20 block"></i>
                                <p class="font-black text-base text-slate-600">Data Siswa Tidak Ditemukan</p>
                                <p class="text-xs text-slate-400 mt-1">Coba pilih filter ruang kelas yang lain.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL REKAP NP, NK, NA & RINCIAN KD PER SISWA -->
    <template x-teleport="body">
        <div x-show="modalSiswa !== null" style="display: none;"
             class="fixed inset-0 z-[130] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-xs" @click="modalSiswa = null"></div>

            <template x-if="modalSiswa">
                <div class="bg-white rounded-3xl shadow-2xl w-full max-w-4xl relative z-10 overflow-hidden flex flex-col max-h-[90vh]">
                    <div class="px-6 py-4 bg-slate-800 text-white flex items-center justify-between gap-4 shrink-0">
                        <div>
                            <span class="px-2.5 py-0.5 rounded bg-amber-400 text-slate-950 text-[10px] font-black uppercase">
                                REKAP CAPAIAN SISWA (TA {{ $taTerpilihObj->nama_tahun ?? '-' }} • {{ $taTerpilihObj->semester ?? '-' }})
                            </span>
                            <h3 class="text-sm sm:text-base font-black mt-1"
                                x-text="modalSiswa.nama + ' — Kelas ' + modalSiswa.kelas + ' (NISN: ' + modalSiswa.nisn + ')'"></h3>
                        </div>
                        <button type="button" @click="modalSiswa = null"
                                class="w-9 h-9 rounded-xl bg-white/10 hover:bg-rose-500 text-white flex items-center justify-center cursor-pointer transition-colors">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>

                    <div class="p-6 overflow-y-auto space-y-5 bg-slate-50/70">
                        <div class="grid grid-cols-3 gap-3 text-center">
                            <div class="p-4 rounded-2xl bg-indigo-50 border border-indigo-200/80">
                                <p class="text-[10px] font-black uppercase text-indigo-600">Rata-Rata NP</p>
                                <p class="text-2xl font-black text-indigo-900 mt-1" x-text="modalSiswa.avg_np !== null ? modalSiswa.avg_np : '-'"></p>
                            </div>
                            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200/80">
                                <p class="text-[10px] font-black uppercase text-emerald-600">Rata-Rata NK</p>
                                <p class="text-2xl font-black text-emerald-900 mt-1" x-text="modalSiswa.avg_nk !== null ? modalSiswa.avg_nk : '-'"></p>
                            </div>
                            <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200">
                                <p class="text-[10px] font-black uppercase text-amber-700">Rata-Rata NA</p>
                                <p class="text-2xl font-black text-slate-900 mt-1" x-text="modalSiswa.avg_na !== null ? modalSiswa.avg_na : '-'"></p>
                            </div>
                        </div>

                        <template x-if="modalSiswa.detail_mapel.length > 0">
                            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs">
                                <table class="w-full text-left border-collapse text-xs">
                                    <thead>
                                        <tr class="bg-slate-100 text-slate-600 uppercase text-[10px] font-black border-b border-slate-200">
                                            <th class="py-3 px-4">Mata Pelajaran &amp; Guru</th>
                                            <th class="py-3 px-3 text-center">KKM</th>
                                            <th class="py-3 px-3 text-center text-indigo-700">NP</th>
                                            <th class="py-3 px-3 text-center text-emerald-700">NK</th>
                                            <th class="py-3 px-3 text-center text-amber-700">NA</th>
                                            <th class="py-3 px-4">Deskripsi &amp; Rincian KD</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <template x-for="(mpl, i) in modalSiswa.detail_mapel" :key="i">
                                            <tr class="hover:bg-slate-50/70 align-top">
                                                <td class="py-3 px-4">
                                                    <p class="font-black text-slate-800" x-text="mpl.nama_mapel"></p>
                                                    <p x-show="mpl.nama_guru" class="text-[10px] text-slate-500 font-semibold mt-0.5" x-text="'Guru: ' + mpl.nama_guru"></p>
                                                </td>
                                                <td class="py-3 px-3 text-center font-bold text-slate-500" x-text="mpl.kkm"></td>
                                                <td class="py-3 px-3 text-center font-black text-indigo-700"
                                                    x-text="mpl.np !== null ? mpl.np + ' (' + mpl.pred_np + ')' : '-'"></td>
                                                <td class="py-3 px-3 text-center font-black text-emerald-700"
                                                    x-text="mpl.nk !== null ? mpl.nk + ' (' + mpl.pred_nk + ')' : '-'"></td>
                                                <td class="py-3 px-3 text-center font-black text-amber-800"
                                                    x-text="mpl.na !== null ? mpl.na + ' (' + mpl.pred_na + ')' : '-'"></td>
                                                <td class="py-3 px-4 text-[11px] text-slate-600 leading-relaxed space-y-1">
                                                    <div x-show="mpl.desk_np"><strong class="text-indigo-600">NP:</strong> <span x-text="mpl.desk_np"></span></div>
                                                    <div x-show="mpl.desk_nk"><strong class="text-emerald-600">NK:</strong> <span x-text="mpl.desk_nk"></span></div>
                                                    <div x-show="mpl.rincian_np && mpl.rincian_np.length > 0" class="flex flex-wrap gap-1 pt-1">
                                                        <template x-for="(kdItem, kIdx) in mpl.rincian_np" :key="kIdx">
                                                            <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-100 text-[10px] font-bold"
                                                                  x-text="'KD ' + (kdItem.kd || (kIdx+1)) + ': ' + (kdItem.na ?? kdItem.nilai ?? '-')"></span>
                                                        </template>
                                                    </div>
                                                    <div x-show="mpl.rincian_nk && mpl.rincian_nk.length > 0" class="flex flex-wrap gap-1 pt-0.5">
                                                        <template x-for="(kdItem, kIdx) in mpl.rincian_nk" :key="kIdx">
                                                            <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-100 text-[10px] font-bold"
                                                                  x-text="'KD ' + (kdItem.kd || (kIdx+1)) + ': ' + (kdItem.na ?? kdItem.nilai ?? '-')"></span>
                                                        </template>
                                                    </div>
                                                    <span x-show="!mpl.desk_np && !mpl.desk_nk && (!mpl.rincian_np || mpl.rincian_np.length === 0) && (!mpl.rincian_nk || mpl.rincian_nk.length === 0)" class="italic text-slate-400">-</span>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </template>

                        <template x-if="modalSiswa.detail_mapel.length === 0">
                            <div class="p-8 text-center bg-white rounded-2xl border border-slate-200 text-xs text-slate-400 font-bold">
                                Belum ada nilai NP atau NK pada periode ini untuk siswa tersebut.
                            </div>
                        </template>
                    </div>

                    <div class="px-6 py-4 bg-white border-t border-slate-100 flex justify-end shrink-0">
                        <button type="button" @click="modalSiswa = null"
                                class="px-6 py-2.5 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-black cursor-pointer transition-colors">
                            Tutup
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </template>
</div>
@endsection
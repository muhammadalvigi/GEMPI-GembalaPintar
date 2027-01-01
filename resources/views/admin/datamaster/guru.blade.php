@php
    $normalizeKelas = function ($val) {
        return trim(preg_replace('/^kelas\s*/i', '', trim((string) $val)));
    };

    $parseMapelList = function ($val) {
        if (is_array($val)) {
            return array_values(array_filter(array_map('trim', $val)));
        }
        if (empty($val)) {
            return [];
        }
        return array_values(array_filter(array_map('trim', explode(',', (string) $val))));
    };

    $opsiKelasStandar = ['1', '2', '3', '4', '5', '6'];

    $tahunAjaranAktifObj = \Illuminate\Support\Facades\Schema::hasTable('tahun_ajaran')
        ? (\Illuminate\Support\Facades\DB::table('tahun_ajaran')->where('is_active', true)->orderByDesc('id')->first()
            ?? \Illuminate\Support\Facades\DB::table('tahun_ajaran')->orderByDesc('id')->first())
        : null;
    $tahunAjaranAktifId = $tahunAjaranAktifObj ? (int) $tahunAjaranAktifObj->id : null;

    $kelasDbRecords = isset($daftar_kelas)
        ? $daftar_kelas
        : (\Illuminate\Support\Facades\Schema::hasTable('kelas')
            ? \Illuminate\Support\Facades\DB::table('kelas')->get()
            : collect());

    $kelasIdToNama = $kelasDbRecords->pluck('nama_kelas', 'id')->toArray();

    if (\Illuminate\Support\Facades\Schema::hasTable('jadwal')) {
        $qJadwalGuru = \Illuminate\Support\Facades\DB::table('jadwal');
        if ($tahunAjaranAktifId !== null && \Illuminate\Support\Facades\Schema::hasColumn('jadwal', 'tahun_ajaran_id')) {
            $qJadwalGuru->where('tahun_ajaran_id', $tahunAjaranAktifId);
        }
        $jadwalDbRecords = $qJadwalGuru->get();
    } else {
        $jadwalDbRecords = collect();
    }

    $mapelRecords = isset($mapels)
        ? $mapels
        : (\Illuminate\Support\Facades\Schema::hasTable('mata_pelajaran')
            ? \Illuminate\Support\Facades\DB::table('mata_pelajaran')->orderBy('nama_mapel', 'asc')->get()
            : collect());

    // Urutkan daftar guru berdasarkan nomor kelas (Kelas 1, 2, ..., 6) lalu nama
    $getGuruSortRank = function ($g) use ($normalizeKelas, $jadwalDbRecords, $kelasIdToNama) {
        $wk = $normalizeKelas($g->wali_kelas ?? '');
        if ($wk !== '' && preg_match('/\d+/', $wk, $m)) {
            return (int) $m[0];
        }
        if ($wk !== '') {
            return 500;
        }
        $taught = $jadwalDbRecords->where('guru_id', $g->id)
            ->map(function ($j) use ($kelasIdToNama, $normalizeKelas) {
                $k = $normalizeKelas($kelasIdToNama[$j->kelas_id] ?? '');
                return preg_match('/\d+/', $k, $m) ? (int) $m[0] : null;
            })
            ->filter(fn ($v) => $v !== null);

        return $taught->isNotEmpty() ? (int) $taught->min() : 9999;
    };

    $gurus = collect($gurus)->sort(function ($a, $b) use ($getGuruSortRank) {
        $rankA = $getGuruSortRank($a);
        $rankB = $getGuruSortRank($b);
        if ($rankA !== $rankB) {
            return $rankA <=> $rankB;
        }
        return strcasecmp((string) $a->name, (string) $b->name);
    })->values();

    $assignedWaliKelas = [];
    foreach ($kelasDbRecords as $kRec) {
        $kClean = $normalizeKelas($kRec->nama_kelas);
        if (in_array($kClean, $opsiKelasStandar, true) && !empty($kRec->wali_kelas)) {
            $assignedWaliKelas[$kClean] = $kRec->wali_kelas;
        }
    }
    foreach ($gurus as $gItem) {
        $wkClean = $normalizeKelas($gItem->wali_kelas);
        if (in_array($wkClean, $opsiKelasStandar, true)) {
            $assignedWaliKelas[$wkClean] = $gItem->name;
        }
    }
@endphp
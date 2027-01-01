@extends('layouts.admin')

@section('title', 'Jadwal Pelajaran')

@section('content')
<style>
    @media print {
        body { background-color: white !important; }
        .print\:hidden { display: none !important; }
        .print\:shadow-none { box-shadow: none !important; border: 1px solid #e2e8f0 !important; }
        .print\:text-black { color: black !important; }
        .print\:bg-transparent { background: transparent !important; }
        .print\:border-b { border-bottom: 1px solid #cbd5e1 !important; }
    }

    .hide-scrollbar::-webkit-scrollbar { display: none; }
    .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

    @keyframes fadeInUp {
        0% { opacity: 0; transform: translateY(14px); }
        100% { opacity: 1; transform: translateY(0); }
    }
    .animate-fade-in-up {
        opacity: 0;
        animation: fadeInUp 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
</style>

@php
    $userTableJadwal = \Illuminate\Support\Facades\Schema::hasTable('user') ? 'user' : 'users';

    // Helper normalisasi nama kelas ('Kelas 1' -> '1')
    $normalizeKelasJadwal = function ($val) {
        return trim((string) preg_replace('/^kelas\s*/i', '', trim((string) $val)));
    };

    // Helper warna teks mata pelajaran agar rapi & mudah dibedakan
    $getMapelTextColor = function ($namaMapel, $mapelId = null) {
        $key = mb_strtolower(trim((string) $namaMapel));

        if (str_contains($key, 'indonesia') || str_contains($key, 'bind')) {
            return 'text-emerald-600';
        }
        if (str_contains($key, 'inggris') || str_contains($key, 'bing')) {
            return 'text-blue-600';
        }
        if (str_contains($key, 'matematika') || str_contains($key, 'mtk')) {
            return 'text-amber-600';
        }
        if (str_contains($key, 'ipa') || str_contains($key, 'alam') || str_contains($key, 'ipas')) {
            return 'text-teal-600';
        }
        if (str_contains($key, 'ips') || str_contains($key, 'sosial')) {
            return 'text-cyan-600';
        }
        if (str_contains($key, 'ppkn') || str_contains($key, 'pancasila') || str_contains($key, 'pkn')) {
            return 'text-rose-600';
        }
        if (str_contains($key, 'agama') || str_contains($key, 'pai') || str_contains($key, 'pak')) {
            return 'text-purple-600';
        }

        $palette = [
            'text-blue-600',
            'text-emerald-600',
            'text-indigo-600',
            'text-teal-600',
            'text-purple-600',
            'text-amber-600',
        ];
        $seed = $mapelId ? (int) $mapelId : abs(crc32($key));
        return $palette[$seed % count($palette)];
    };

    // Helper otomatis menyesuaikan nama parameter rute ({jadwal_id} atau {id})
    $resolveJadwalActionUrl = function (array $routeCandidates, string $fallbackUri, array $queryParams = []) {
        foreach ($routeCandidates as $rName => $idValue) {
            $routeObj = \Illuminate\Support\Facades\Route::getRoutes()->getByName($rName);
            if ($routeObj) {
                $paramNames = $routeObj->parameterNames();
                $params = [];
                if (!empty($paramNames)) {
                    $params[$paramNames[0]] = $idValue;
                }
                foreach ($queryParams as $qKey => $qVal) {
                    $params[$qKey] = $qVal;
                }
                return route($rName, $params);
            }
        }
        $baseUrl = url($fallbackUri);
        return !empty($queryParams) ? $baseUrl . '?' . http_build_query($queryParams) : $baseUrl;
    };

    $jadwalIndexBaseUrl = \Illuminate\Support\Facades\Route::has('admin.jadwal')
        ? route('admin.jadwal')
        : url('/admin/jadwal');

    // Deteksi Hari Ini (WIB)
    $mappingHari = [
        'Monday'    => 'Senin',
        'Tuesday'   => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday'  => 'Kamis',
        'Friday'    => 'Jumat',
        'Saturday'  => 'Sabtu',
        'Sunday'    => 'Minggu',
    ];
    $hariIni = $mappingHari[now('Asia/Jakarta')->format('l')] ?? 'Senin';

    // Data Tahun Ajaran Aktif & Terpilih (untuk Arsip)
    $taAktifObj = $ta_aktif ?? (\Illuminate\Support\Facades\Schema::hasTable('tahun_ajaran')
        ? (\Illuminate\Support\Facades\DB::table('tahun_ajaran')->where('is_active', true)->orderByDesc('id')->first()
            ?? \Illuminate\Support\Facades\DB::table('tahun_ajaran')->orderByDesc('id')->first())
        : null);
    $taAktifId = $taAktifObj ? (int) $taAktifObj->id : null;

    $daftarTaList = isset($daftar_ta) && $daftar_ta->count() > 0
        ? $daftar_ta
        : (\Illuminate\Support\Facades\Schema::hasTable('tahun_ajaran')
            ? \Illuminate\Support\Facades\DB::table('tahun_ajaran')
                ->orderByDesc('is_active')
                ->orderByDesc('nama_tahun')
                ->orderByRaw("CASE WHEN LOWER(TRIM(semester)) = 'ganjil' THEN 1 ELSE 2 END ASC")
                ->get()
            : collect());

    $taTerpilihObj = $ta_terpilih ?? $taAktifObj;
    $taTerpilihId = $taTerpilihObj ? (int) $taTerpilihObj->id : $taAktifId;
    $isPeriodeAktif = isset($is_periode_aktif)
        ? (bool) $is_periode_aktif
        : ($taTerpilihId === $taAktifId);

    // Cek apakah periode aktif masih kosong jadwalnya dan ada periode sumber yang bisa disalin
    $canCopyFromPreviousJadwal = false;
    $jumlahJadwalSumberTersedia = 0;
    $labelSumberSalin = '';
    if ($isPeriodeAktif && $taAktifObj && \Illuminate\Support\Facades\Schema::hasTable('tahun_ajaran') && \Illuminate\Support\Facades\Schema::hasTable('jadwal') && \Illuminate\Support\Facades\Schema::hasColumn('jadwal', 'tahun_ajaran_id')) {
        $jumlahJadwalAktifSaatIni = \Illuminate\Support\Facades\DB::table('jadwal')
            ->where('tahun_ajaran_id', $taAktifObj->id)
            ->count();

        if ($jumlahJadwalAktifSaatIni === 0) {
            $taSumber = null;
            if (mb_strtolower(trim((string) ($taAktifObj->semester ?? ''))) === 'genap') {
                $taSumber = \Illuminate\Support\Facades\DB::table('tahun_ajaran')
                    ->whereRaw('LOWER(TRIM(nama_tahun)) = ?', [mb_strtolower(trim((string) $taAktifObj->nama_tahun))])
                    ->whereRaw('LOWER(TRIM(semester)) = ?', ['ganjil'])
                    ->first();
            }
            if (!$taSumber || !\Illuminate\Support\Facades\DB::table('jadwal')->where('tahun_ajaran_id', $taSumber->id)->exists()) {
                $taSumber = \Illuminate\Support\Facades\DB::table('tahun_ajaran')
                    ->where('id', '!=', $taAktifObj->id)
                    ->orderByDesc('nama_tahun')
                    ->orderByRaw("CASE WHEN LOWER(TRIM(semester)) = 'genap' THEN 1 ELSE 2 END ASC")
                    ->get()
                    ->first(fn ($row) => \Illuminate\Support\Facades\DB::table('jadwal')->where('tahun_ajaran_id', $row->id)->exists());
            }

            if ($taSumber) {
                $jumlahJadwalSumberTersedia = \Illuminate\Support\Facades\DB::table('jadwal')
                    ->where('tahun_ajaran_id', $taSumber->id)
                    ->count();
                if ($jumlahJadwalSumberTersedia > 0) {
                    $canCopyFromPreviousJadwal = true;
                    $labelSumberSalin = $taSumber->nama_tahun . ' (' . $taSumber->semester . ')';
                }
            }
        }
    }

    // Data Kelas, Guru, Mapel, Siswa & Jadwal (Sesuai Tahun Ajaran Terpilih)
    $rawKelasCollection = isset($daftar_kelas) && $daftar_kelas->count() > 0
        ? $daftar_kelas
        : (\Illuminate\Support\Facades\Schema::hasTable('kelas')
            ? \Illuminate\Support\Facades\DB::table('kelas')->get()
            : collect());

    $kelasCollection = collect($rawKelasCollection)->sortBy(function ($k) use ($normalizeKelasJadwal) {
        $clean = $normalizeKelasJadwal($k->nama_kelas ?? '');
        $num = preg_match('/\d+/', $clean, $m) ? (int) $m[0] : 9999;
        return sprintf('%05d-%s', $num, mb_strtolower($clean));
    })->values();

    $kelasIdToNamaJadwal = $kelasCollection->pluck('nama_kelas', 'id')->toArray();

    if (\Illuminate\Support\Facades\Schema::hasTable('jadwal')) {
        $qAllJadwal = \Illuminate\Support\Facades\DB::table('jadwal');
        if ($taTerpilihId !== null && \Illuminate\Support\Facades\Schema::hasColumn('jadwal', 'tahun_ajaran_id')) {
            $qAllJadwal->where('tahun_ajaran_id', $taTerpilihId);
        }
        $allJadwalRecords = $qAllJadwal->get();
    } else {
        $allJadwalRecords = collect();
    }

    // Helper urutan nomor kelas guru
    $getGuruKelasRankJadwal = function ($g) use ($normalizeKelasJadwal, $allJadwalRecords, $kelasIdToNamaJadwal) {
        $wk = $normalizeKelasJadwal($g->wali_kelas ?? '');
        if ($wk !== '' && preg_match('/\d+/', $wk, $m)) {
            return (int) $m[0];
        }
        if ($wk !== '') {
            return 500;
        }
        $taught = $allJadwalRecords->where('guru_id', $g->id)
            ->map(function ($j) use ($kelasIdToNamaJadwal, $normalizeKelasJadwal) {
                $k = $normalizeKelasJadwal($kelasIdToNamaJadwal[$j->kelas_id] ?? '');
                return preg_match('/\d+/', $k, $m) ? (int) $m[0] : null;
            })
            ->filter(fn ($v) => $v !== null);

        return $taught->isNotEmpty() ? (int) $taught->min() : 9999;
    };

    $rawGuruCollection = isset($gurus) && $gurus->count() > 0
        ? $gurus
        : \Illuminate\Support\Facades\DB::table($userTableJadwal)->where('role', 'guru')->get();

    $guruCollection = collect($rawGuruCollection)->sort(function ($a, $b) use ($getGuruKelasRankJadwal) {
        $rA = $getGuruKelasRankJadwal($a);
        $rB = $getGuruKelasRankJadwal($b);
        return $rA !== $rB ? ($rA <=> $rB) : strcasecmp((string) $a->name, (string) $b->name);
    })->values();

    $mapelCollection = isset($mapels) && $mapels->count() > 0
        ? $mapels
        : (\Illuminate\Support\Facades\Schema::hasTable('mata_pelajaran')
            ? \Illuminate\Support\Facades\DB::table('mata_pelajaran')->orderBy('nama_mapel', 'asc')->get()
            : collect());

    // Ambil daftar siswa berdasarkan riwayat_kelas pada tahun ajaran terpilih (mendukung arsip tahun lalu)
    $riwayatTaMap = ($taTerpilihId !== null && \Illuminate\Support\Facades\Schema::hasTable('riwayat_kelas'))
        ? \Illuminate\Support\Facades\DB::table('riwayat_kelas')
            ->where('tahun_ajaran_id', $taTerpilihId)
            ->get()
            ->keyBy('user_id')
        : collect();

    if ($riwayatTaMap->isNotEmpty()) {
        $siswaCollection = \Illuminate\Support\Facades\DB::table($userTableJadwal)
            ->where('role', 'ortu')
            ->whereIn('id', $riwayatTaMap->keys()->all())
            ->orderBy('name', 'asc')
            ->get()
            ->map(function ($s) use ($riwayatTaMap) {
                $rk = $riwayatTaMap->get($s->id);
                if ($rk && !empty($rk->nama_kelas)) {
                    $s->kelas = $rk->nama_kelas;
                }
                return $s;
            });
    } else {
        $qSiswaJadwal = \Illuminate\Support\Facades\DB::table($userTableJadwal)
            ->where('role', 'ortu');
        if (\Illuminate\Support\Facades\Schema::hasColumn($userTableJadwal, 'status_siswa')) {
            $qSiswaJadwal->where(function ($q) {
                $q->whereNull('status_siswa')
                  ->orWhere('status_siswa', '!=', 'alumni');
            });
        }
        $siswaCollection = $qSiswaJadwal->orderBy('name', 'asc')->get();
    }

    // Peta relasi Mapel -> Guru Pengampu
    $mapelGuruMap = [];
    foreach ($mapelCollection as $mItem) {
        $targetLower = mb_strtolower(trim((string) $mItem->nama_mapel));
        $matchedGurus = $guruCollection->filter(function ($g) use ($targetLower) {
            if ($targetLower === '' || empty($g->mata_pelajaran)) {
                return false;
            }
            $list = array_filter(array_map(
                fn ($x) => mb_strtolower(trim($x)),
                explode(',', (string) $g->mata_pelajaran)
            ));
            return in_array($targetLower, $list, true);
        })->values()->map(function ($g) use ($normalizeKelasJadwal) {
            return [
                'id'         => (int) $g->id,
                'name'       => $g->name,
                'username'   => $g->username ?? '',
                'wali_kelas' => $normalizeKelasJadwal($g->wali_kelas ?? ''),
            ];
        })->toArray();

        $mapelGuruMap[(int) $mItem->id] = [
            'id'    => (int) $mItem->id,
            'kode'  => $mItem->kode_mapel ?? '',
            'nama'  => $mItem->nama_mapel,
            'kkm'   => $mItem->kkm ?? 75,
            'gurus' => $matchedGurus,
        ];
    }

    // Data seluruh jadwal periode terpilih untuk deteksi bentrok di dalam modal
    $existingJadwalJson = $allJadwalRecords->map(function ($item) use ($kelasIdToNamaJadwal, $normalizeKelasJadwal, $guruCollection, $mapelCollection) {
        $kNama = $normalizeKelasJadwal($kelasIdToNamaJadwal[$item->kelas_id] ?? '-');
        $gObj = $guruCollection->firstWhere('id', (int) $item->guru_id);
        $mObj = !empty($item->mapel_id) ? $mapelCollection->firstWhere('id', (int) $item->mapel_id) : null;
        return [
            'id'          => (int) $item->id,
            'hari'        => trim((string) $item->hari),
            'kelas_id'    => (int) $item->kelas_id,
            'kelas_nama'  => $kNama,
            'guru_id'     => (int) $item->guru_id,
            'guru_nama'   => $gObj->name ?? 'Guru',
            'mapel_nama'  => $mObj->nama_mapel ?? ($item->mata_pelajaran ?? 'Mapel'),
            'jam_mulai'   => substr((string) $item->jam_mulai, 0, 5),
            'jam_selesai' => substr((string) $item->jam_selesai, 0, 5),
        ];
    })->values()->toArray();

    $kelasAktifClean = ($kelasAktif ?? 'Semua Kelas') === 'Semua Kelas'
        ? 'Semua Kelas'
        : $normalizeKelasJadwal($kelasAktif);

    $hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $urutanHari = ['Senin' => 1, 'Selasa' => 2, 'Rabu' => 3, 'Kamis' => 4, 'Jumat' => 5, 'Sabtu' => 6, 'Minggu' => 7];

    // Urutkan jadwal berdasarkan Hari (Senin..Sabtu), Jam Mulai, lalu Nomor Kelas
    $sortedJadwals = collect($jadwals)->sort(function ($a, $b) use ($urutanHari, $kelasCollection, $normalizeKelasJadwal) {
        $h1 = $urutanHari[ucfirst(mb_strtolower(trim((string) $a->hari)))] ?? 99;
        $h2 = $urutanHari[ucfirst(mb_strtolower(trim((string) $b->hari)))] ?? 99;
        if ($h1 !== $h2) {
            return $h1 <=> $h2;
        }
        $t1 = strtotime((string) $a->jam_mulai);
        $t2 = strtotime((string) $b->jam_mulai);
        if ($t1 !== $t2) {
            return $t1 <=> $t2;
        }
        $kA = $kelasCollection->firstWhere('id', (int) $a->kelas_id);
        $kB = $kelasCollection->firstWhere('id', (int) $b->kelas_id);
        $nA = (int) preg_replace('/\D+/', '', $normalizeKelasJadwal($kA->nama_kelas ?? '999'));
        $nB = (int) preg_replace('/\D+/', '', $normalizeKelasJadwal($kB->nama_kelas ?? '999'));
        return $nA <=> $nB;
    })->values();

    $storeAction = \Illuminate\Support\Facades\Route::has('admin.jadwal.store')
        ? route('admin.jadwal.store')
        : url('/admin/jadwal');

    $hasValidationErrors = $errors->any() || session()->has('error');
    $errorJadwalId       = old('editing_jadwal_id');
    $formSource          = old('form_source');
    $isEditModalError    = $isPeriodeAktif && $hasValidationErrors && !empty($errorJadwalId);
    $isTambahModalError  = $isPeriodeAktif && $hasValidationErrors && !$isEditModalError && $formSource === 'tambah_jadwal';
    $showPageErrorAlert  = $hasValidationErrors && !$isEditModalError && !$isTambahModalError;
    $confirmSalinText    = 'Salin ' . $jumlahJadwalSumberTersedia . ' jadwal dari ' . $labelSumberSalin . ' ke ' . ($taAktifObj->nama_tahun ?? '') . ' (' . ($taAktifObj->semester ?? '') . ')?';
@endphp

<!-- =========================================================================
     HEADER HALAMAN
========================================================================== -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 print:hidden animate-fade-in-up">
    <div>
        <h1 class="text-2xl sm:text-[28px] font-black text-slate-800 tracking-tight leading-tight">Jadwal Pelajaran</h1>
        <p class="text-sm text-slate-500 font-medium mt-1">
            Atur jadwal tatap muka, guru pengampu, dan alokasi waktu per kelas
            <span class="inline-flex items-center gap-1.5 ml-1 px-2.5 py-0.5 rounded-full {{ $isPeriodeAktif ? 'bg-blue-50 text-blue-600 border-blue-100' : 'bg-amber-50 text-amber-700 border-amber-200' }} text-[11px] font-extrabold border">
                <i class="far fa-calendar-alt"></i> TA. {{ $taTerpilihObj->nama_tahun ?? '-' }} - Smt {{ $taTerpilihObj->semester ?? '-' }}
                @if(!$isPeriodeAktif) (ARSIP) @endif
            </span>
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
        @if($isPeriodeAktif && $canCopyFromPreviousJadwal && \Illuminate\Support\Facades\Route::has('admin.tahun-akademik.copy-ganjil'))
            <form action="{{ route('admin.tahun-akademik.copy-ganjil') }}" method="POST" class="inline"
                  data-confirm="{{ $confirmSalinText }}"
                  onsubmit="return confirm(this.dataset.confirm);">
                @csrf
                <button type="submit"
                        class="bg-blue-600 hover:bg-blue-700 text-white font-extrabold py-2.5 px-4 rounded-2xl shadow-md shadow-blue-600/20 transition-all flex items-center gap-2 text-xs cursor-pointer">
                    <i class="fas fa-copy"></i> Salin dari {{ $labelSumberSalin }} ({{ $jumlahJadwalSumberTersedia }})
                </button>
            </form>
        @endif

        <button type="button" onclick="window.print()"
                class="bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/90 font-bold py-2.5 px-4 rounded-2xl shadow-2xs transition-all flex items-center gap-2 text-xs cursor-pointer">
            <i class="fas fa-print text-slate-400"></i> Cetak Jadwal
        </button>

        @if($isPeriodeAktif)
            <button type="button" onclick="toggleModal('modalTambahJadwal')"
                    class="bg-amber-500 hover:bg-amber-600 text-white font-extrabold py-3 px-5 rounded-2xl shadow-lg shadow-amber-500/25 transition-all flex items-center gap-2 text-xs cursor-pointer">
                <i class="fas fa-plus"></i> Tambah Jadwal
            </button>
        @endif
    </div>
</div>

<!-- Banner Mode Arsip Jika Membuka Tahun Ajaran Terdahulu -->
@if(!$isPeriodeAktif)
    <div class="mb-6 bg-amber-50 text-amber-800 p-4 rounded-2xl font-bold border border-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs print:hidden animate-fade-in-up">
        <div class="flex items-center gap-3">
            <i class="fas fa-lock text-lg text-amber-600 shrink-0"></i>
            <span class="text-xs sm:text-sm">
                Mode Arsip: Anda sedang melihat jadwal <strong>TA. {{ $taTerpilihObj->nama_tahun ?? '-' }} Semester {{ $taTerpilihObj->semester ?? '-' }}</strong>. Jadwal arsip dikunci otomatis dan tidak dapat diubah atau dihapus.
            </span>
        </div>
        @if($taAktifId)
            <a href="{{ $jadwalIndexBaseUrl . '?tahun_ajaran_id=' . $taAktifId }}"
               class="px-3.5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-extrabold whitespace-nowrap text-center transition">
                Kembali ke Periode Aktif
            </a>
        @endif
    </div>
@endif

<!-- Notifikasi Sukses & Error -->
@if(session('success'))
    <div class="mb-6 bg-emerald-50 text-emerald-700 p-4 rounded-2xl font-bold border border-emerald-200 flex items-center justify-between gap-3 shadow-sm print:hidden animate-fade-in-up">
        <div class="flex items-center gap-3">
            <i class="fas fa-check-circle text-xl text-emerald-500 shrink-0"></i>
            <span class="text-sm">{{ session('success') }}</span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 cursor-pointer"><i class="fas fa-times"></i></button>
    </div>
@endif

@if($showPageErrorAlert)
    <div class="mb-6 bg-rose-50 text-rose-700 p-4 rounded-2xl font-bold border border-rose-200 flex items-start justify-between gap-3 shadow-sm print:hidden animate-fade-in-up">
        <div class="flex items-start gap-3">
            <i class="fas fa-exclamation-triangle text-xl text-rose-500 shrink-0 mt-0.5"></i>
            <div class="text-sm space-y-1">
                @if(session('error'))
                    <p>{{ session('error') }}</p>
                @endif
                @foreach($errors->all() as $err)
                    <p>{{ $err }}</p>
                @endforeach
            </div>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-rose-400 hover:text-rose-700 cursor-pointer"><i class="fas fa-times"></i></button>
    </div>
@endif

<!-- =========================================================================
     KARTU FILTER TAHUN AJARAN, RUANG KELAS & PENCARIAN
========================================================================== -->
<div class="mb-6 bg-white p-5 rounded-3xl border border-slate-200/80 shadow-sm print:hidden animate-fade-in-up" style="animation-delay: 60ms;">
    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">
        <div class="flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-base shrink-0 border border-blue-100">
                <i class="fas fa-filter"></i>
            </div>
            <div>
                <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider">FILTER JADWAL BERDASARKAN</p>
                <p class="text-sm font-black text-slate-800">Periode Akademik &amp; Ruang Kelas</p>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 w-full xl:w-auto">
            <!-- Pencarian Cepat -->
            <div class="relative w-full sm:w-60">
                <input type="text" id="searchInputJadwal" onkeyup="filterBarisJadwal()" placeholder="Cari mapel, guru, atau hari..."
                       class="w-full bg-slate-50 border border-slate-200 rounded-2xl pl-9 pr-4 py-2.5 text-xs font-bold text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all">
                <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
            </div>

            <!-- Dropdown Pilih Tahun Ajaran / Arsip -->
            @if($daftarTaList->count() > 0)
                <select onchange="window.location.href = this.value"
                        class="w-full sm:w-60 bg-white border border-slate-200 rounded-2xl px-4 py-2.5 text-xs font-extrabold text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 cursor-pointer shadow-2xs">
                    @foreach($daftarTaList as $taOpt)
                        @php
                            $taUrl = $jadwalIndexBaseUrl . '?' . http_build_query(array_filter([
                                'tahun_ajaran_id' => $taOpt->id,
                                'kelas'           => $kelasAktifClean !== 'Semua Kelas' ? $kelasAktifClean : null,
                            ]));
                        @endphp
                        <option value="{{ $taUrl }}" {{ (int) $taTerpilihId === (int) $taOpt->id ? 'selected' : '' }}>
                            TA. {{ $taOpt->nama_tahun }} - {{ $taOpt->semester }} {{ $taOpt->is_active ? '(Aktif)' : '(Arsip)' }}
                        </option>
                    @endforeach
                </select>
            @endif

            <!-- Dropdown Pilih Ruang Kelas -->
            <select onchange="window.location.href = this.value"
                    class="w-full sm:w-56 bg-white border border-slate-200 rounded-2xl px-4 py-2.5 text-xs font-extrabold text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 cursor-pointer shadow-2xs">
                @php
                    $allKelasUrl = $jadwalIndexBaseUrl . ($taTerpilihId ? '?tahun_ajaran_id=' . $taTerpilihId : '');
                @endphp
                <option value="{{ $allKelasUrl }}" {{ $kelasAktifClean === 'Semua Kelas' ? 'selected' : '' }}>
                    -- Tampilkan Semua Kelas --
                </option>
                @foreach($kelasCollection as $klsOpt)
                    @php
                        $kOptClean = $normalizeKelasJadwal($klsOpt->nama_kelas);
                        $kelasFilterUrl = $jadwalIndexBaseUrl . '?' . http_build_query(array_filter([
                            'tahun_ajaran_id' => $taTerpilihId,
                            'kelas'           => $kOptClean,
                        ]));
                    @endphp
                    <option value="{{ $kelasFilterUrl }}" {{ $kelasAktifClean === $kOptClean ? 'selected' : '' }}>
                        Kelas {{ $kOptClean }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>
</div>

<!-- Header Khusus Mode Cetak -->
<div class="hidden print:block mb-6">
    <h2 class="text-xl font-bold text-center text-slate-800">Jadwal Pelajaran SD Gembala Baik 1</h2>
    <p class="text-center text-sm text-slate-500">Tahun Ajaran: {{ $taTerpilihObj->nama_tahun ?? '-' }} / Semester {{ $taTerpilihObj->semester ?? '-' }}</p>
    <hr class="mt-4 border-slate-300">
</div>

<!-- =========================================================================
     TABEL UTAMA JADWAL PELAJARAN
========================================================================== -->
<div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden animate-fade-in-up print:shadow-none print:border-slate-300" style="animation-delay: 120ms;">
    @if($sortedJadwals->count() > 0)
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/70 text-[11px] font-extrabold text-slate-400 uppercase tracking-wider">
                        <th class="py-4 px-6 whitespace-nowrap">Hari &amp; Waktu</th>
                        <th class="py-4 px-5 whitespace-nowrap">Kelas</th>
                        <th class="py-4 px-5 whitespace-nowrap">Mata Pelajaran</th>
                        <th class="py-4 px-5 whitespace-nowrap">Guru Pengampu</th>
                        <th class="py-4 px-6 text-right whitespace-nowrap print:hidden">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @foreach($sortedJadwals as $jadwal)
                        @php
                            $mulai = date('H:i', strtotime((string) $jadwal->jam_mulai));
                            $selesai = date('H:i', strtotime((string) $jadwal->jam_selesai));
                            $isHariIni = $isPeriodeAktif && (mb_strtolower(trim((string) $jadwal->hari)) === mb_strtolower($hariIni));

                            $mapelObj = !empty($jadwal->mapel_id) ? $mapelCollection->firstWhere('id', (int) $jadwal->mapel_id) : null;
                            if (!$mapelObj && !empty($jadwal->mata_pelajaran)) {
                                $mLower = mb_strtolower(trim((string) $jadwal->mata_pelajaran));
                                $mapelObj = $mapelCollection->first(fn ($m) => mb_strtolower(trim((string) $m->nama_mapel)) === $mLower);
                            }
                            $namaMapel = $mapelObj->nama_mapel ?? ($jadwal->rel_nama_mapel ?? ($jadwal->mata_pelajaran ?? 'Belum Diatur'));
                            $mapelTextColor = $getMapelTextColor($namaMapel, $mapelObj->id ?? $jadwal->mapel_id);

                            $kelasObj = $kelasCollection->firstWhere('id', (int) $jadwal->kelas_id);
                            $namaKelasClean = $normalizeKelasJadwal($kelasObj->nama_kelas ?? ($jadwal->kelas->nama_kelas ?? '-'));

                            $guruObj = !empty($jadwal->guru_id) ? $guruCollection->firstWhere('id', (int) $jadwal->guru_id) : null;
                            $namaGuru = $guruObj->name ?? ($jadwal->rel_nama_guru ?? 'Guru Belum Diatur');
                            $inisialGuru = mb_strtoupper(mb_substr(trim((string) $namaGuru), 0, 1)) ?: 'G';

                            $jumlahSiswa = isset($jadwal->jumlah_siswa)
                                ? (int) $jadwal->jumlah_siswa
                                : $siswaCollection->filter(fn ($s) => $normalizeKelasJadwal($s->kelas ?? '') === $namaKelasClean)->count();

                            $urlAbsen = $resolveJadwalActionUrl(
                                [
                                    'admin.jadwal.absensi' => $jadwal->id,
                                    'admin.jadwal.absen'   => $jadwal->id,
                                    'admin.absensi'        => $jadwal->id,
                                ],
                                'admin/jadwal/' . $jadwal->id . '/absensi',
                                ['mode' => 'harian', 'tanggal' => date('Y-m-d')]
                            );

                            $urlMateri = $resolveJadwalActionUrl(
                                [
                                    'admin.jadwal.materi-tugas' => $jadwal->id,
                                    'admin.jadwal.materi'       => $jadwal->id,
                                    'admin.materi'              => $jadwal->id,
                                ],
                                'admin/jadwal/' . $jadwal->id . '/materi-tugas'
                            );
                        @endphp

                        <tr class="jadwal-row-item transition-colors {{ $isHariIni ? 'bg-amber-50/45 hover:bg-amber-50/75' : 'hover:bg-slate-50/80' }}">
                            <!-- Kolom 1: Hari & Waktu -->
                            <td class="py-4 px-6 align-middle whitespace-nowrap">
                                <div class="flex items-center gap-2 mb-1.5">
                                    @if($isHariIni)
                                        <span class="px-3 py-1 rounded-lg bg-amber-500 text-white text-[11px] font-black uppercase tracking-wider shadow-2xs">
                                            {{ $jadwal->hari }}
                                        </span>
                                        <span class="px-2.5 py-0.5 rounded-full bg-amber-100/90 text-amber-800 border border-amber-200 text-[10px] font-black uppercase tracking-wide">
                                            HARI INI
                                        </span>
                                    @else
                                        <span class="px-3 py-1 rounded-lg bg-blue-50 text-blue-600 border border-blue-100 text-[11px] font-black uppercase tracking-wider">
                                            {{ $jadwal->hari }}
                                        </span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-1.5 text-xs font-mono font-bold text-slate-600">
                                    <i class="far fa-clock {{ $isHariIni ? 'text-amber-500' : 'text-slate-400' }}"></i>
                                    <span>{{ $mulai }} - {{ $selesai }} WIB</span>
                                </div>
                            </td>

                            <!-- Kolom 2: Kelas & Jumlah Siswa -->
                            <td class="py-4 px-5 align-middle whitespace-nowrap">
                                <div class="flex items-center gap-2.5">
                                    <span class="font-black text-slate-800 text-sm">Kelas {{ $namaKelasClean }}</span>
                                    <button type="button" onclick="toggleModal('modalDetailSiswa{{ $jadwal->id }}')"
                                            class="px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-600 border border-blue-100 text-[11px] font-extrabold transition-colors inline-flex items-center gap-1.5 cursor-pointer"
                                            title="Klik untuk melihat daftar siswa">
                                        <i class="fas fa-users text-[10px]"></i>
                                        <span>{{ $jumlahSiswa }} Siswa</span>
                                    </button>
                                </div>
                            </td>

                            <!-- Kolom 3: Mata Pelajaran -->
                            <td class="py-4 px-5 align-middle">
                                <span class="font-extrabold text-sm {{ $mapelTextColor }} print:text-black leading-snug block max-w-[190px]">
                                    {{ $namaMapel }}
                                </span>
                            </td>

                            <!-- Kolom 4: Guru Pengampu -->
                            <td class="py-4 px-5 align-middle">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-slate-100 text-slate-600 font-black text-xs flex items-center justify-center shrink-0 border border-slate-200/80">
                                        {{ $inisialGuru }}
                                    </div>
                                    <span class="font-bold text-slate-800 text-sm leading-snug max-w-[200px]">
                                        {{ $namaGuru }}
                                    </span>
                                </div>
                            </td>

                            <!-- Kolom 5: Aksi -->
                            <td class="py-4 px-6 align-middle text-right whitespace-nowrap print:hidden">
                                <div class="inline-flex items-center justify-end gap-2">
                                    <a href="{{ $urlAbsen }}"
                                       class="px-3.5 py-2 rounded-xl border border-emerald-200 bg-emerald-50/50 hover:bg-emerald-600 text-emerald-700 hover:text-white font-extrabold text-xs transition-all inline-flex items-center gap-1.5">
                                        <i class="fas fa-door-open text-[11px]"></i>
                                        <span>Absen</span>
                                    </a>

                                    <a href="{{ $urlMateri }}"
                                       class="px-3.5 py-2 rounded-xl border border-blue-200 bg-blue-50/60 hover:bg-blue-600 text-blue-700 hover:text-white font-extrabold text-xs transition-all inline-flex items-center gap-1.5">
                                        <i class="fas fa-book-open text-[11px]"></i>
                                        <span>Materi &amp; Tugas</span>
                                    </a>

                                    @if($isPeriodeAktif)
                                        <button type="button" onclick="openEditJadwalModal({{ $jadwal->id }})"
                                                class="w-9 h-9 rounded-xl bg-amber-50 hover:bg-amber-500 text-amber-600 hover:text-white border border-amber-200/80 transition-all inline-flex items-center justify-center cursor-pointer"
                                                title="Edit Jadwal">
                                            <i class="fas fa-pen text-xs"></i>
                                        </button>

                                        <button type="button" onclick="toggleModal('modalHapusJadwal{{ $jadwal->id }}')"
                                                class="w-9 h-9 rounded-xl bg-rose-50 hover:bg-rose-500 text-rose-500 hover:text-white border border-rose-200/80 transition-all inline-flex items-center justify-center cursor-pointer"
                                                title="Hapus Jadwal">
                                            <i class="fas fa-trash text-xs"></i>
                                        </button>
                                    @else
                                        <span class="px-2.5 py-1.5 rounded-xl bg-slate-100 text-slate-400 text-[11px] font-bold inline-flex items-center gap-1" title="Arsip Terkunci">
                                            <i class="fas fa-lock text-[10px]"></i> Arsip
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="text-center py-16 px-6">
            <div class="w-16 h-16 bg-slate-50 rounded-2xl flex items-center justify-center mx-auto mb-4 text-slate-400 border border-slate-100">
                <i class="far fa-calendar-times text-2xl"></i>
            </div>
            <h4 class="font-black text-lg text-slate-800 mb-1.5 tracking-tight">Belum Ada Jadwal Pelajaran</h4>
            <p class="text-sm font-medium text-slate-500 max-w-md mx-auto mb-5">
                Belum ada jadwal pelajaran yang tercatat untuk <strong>TA. {{ $taTerpilihObj->nama_tahun ?? '-' }} - Semester {{ $taTerpilihObj->semester ?? '-' }}</strong>.
            </p>
            @if($isPeriodeAktif)
                <div class="flex flex-wrap items-center justify-center gap-3 print:hidden">
                    @if($canCopyFromPreviousJadwal && \Illuminate\Support\Facades\Route::has('admin.tahun-akademik.copy-ganjil'))
                        <form action="{{ route('admin.tahun-akademik.copy-ganjil') }}" method="POST" class="inline"
                              data-confirm="{{ $confirmSalinText }}"
                              onsubmit="return confirm(this.dataset.confirm);">
                            @csrf
                            <button type="submit"
                                    class="bg-blue-600 hover:bg-blue-700 text-white font-extrabold py-2.5 px-5 rounded-2xl shadow-md shadow-blue-600/20 transition-all inline-flex items-center gap-2 text-xs cursor-pointer">
                                <i class="fas fa-copy"></i> Salin {{ $jumlahJadwalSumberTersedia }} Jadwal dari {{ $labelSumberSalin }}
                            </button>
                        </form>
                    @endif

                    <button type="button" onclick="toggleModal('modalTambahJadwal')"
                            class="bg-amber-500 hover:bg-amber-600 text-white font-extrabold py-2.5 px-5 rounded-2xl shadow-md shadow-amber-500/20 transition-all inline-flex items-center gap-2 text-xs cursor-pointer">
                        <i class="fas fa-plus"></i> Tambah Jadwal Sekarang
                    </button>
                </div>
            @endif
        </div>
    @endif
</div>

<!-- =========================================================================
     MODAL TAMBAH JADWAL BARU (KHUSUS PERIODE AKTIF)
========================================================================== -->
@if($isPeriodeAktif)
<div id="modalTambahJadwal" class="jadwal-modal fixed inset-0 z-[999] flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
    <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" onclick="toggleModal('modalTambahJadwal')"></div>
    <div class="bg-white rounded-[2rem] shadow-2xl w-full max-w-xl mx-4 relative z-10 p-6 sm:p-7 border border-slate-100 max-h-[92vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-5 pb-4 border-b border-slate-100">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-amber-500 text-white flex items-center justify-center text-lg shadow-sm">
                    <i class="fas fa-plus"></i>
                </div>
                <div>
                    <h3 class="text-lg font-black text-slate-800">Tambah Jadwal Baru</h3>
                    <p class="text-xs text-slate-400 font-medium">
                        Periode: TA. {{ $taAktifObj->nama_tahun ?? '-' }} ({{ $taAktifObj->semester ?? '-' }})
                    </p>
                </div>
            </div>
            <button type="button" onclick="toggleModal('modalTambahJadwal')" class="text-slate-400 hover:text-rose-500 transition-colors bg-slate-100 hover:bg-rose-50 rounded-full w-8 h-8 flex items-center justify-center cursor-pointer">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>

        @if($isTambahModalError)
            <div class="mb-5 bg-rose-50 text-rose-700 p-4 rounded-2xl font-bold border border-rose-200 shadow-xs flex items-start gap-3">
                <i class="fas fa-exclamation-triangle text-lg text-rose-500 mt-0.5 shrink-0"></i>
                <div class="text-xs space-y-1">
                    @if(session('error'))
                        <p>{{ session('error') }}</p>
                    @endif
                    @if($errors->any())
                        <ul class="list-disc pl-4 space-y-1">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        @endif

        <div id="tambah_conflict_box" class="hidden mb-5 bg-rose-50 text-rose-700 p-3.5 rounded-2xl font-bold border border-rose-200 flex items-start gap-2.5 text-xs">
            <i class="fas fa-exclamation-circle text-base text-rose-500 mt-0.5 shrink-0"></i>
            <span id="tambah_conflict_text"></span>
        </div>

        <form action="{{ $storeAction }}" method="POST" class="space-y-5">
            @csrf
            <input type="hidden" name="form_source" value="tambah_jadwal">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-extrabold text-slate-600 uppercase tracking-wider mb-1.5">Hari</label>
                    <select name="hari" id="tambah_hari" onchange="checkScheduleConflict('tambah')" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500 transition-all" required>
                        @foreach($hariList as $h)
                            <option value="{{ $h }}" {{ $isTambahModalError && old('hari') === $h ? 'selected' : '' }}>{{ $h }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-extrabold text-slate-600 uppercase tracking-wider mb-1.5">Kelas</label>
                    <select name="kelas_id" id="tambah_kelas_id" onchange="checkScheduleConflict('tambah')" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500 transition-all" required>
                        @foreach($kelasCollection as $kls)
                            @php
                                $kClean = $normalizeKelasJadwal($kls->nama_kelas);
                                $isKelasSelected = $isTambahModalError
                                    ? (string) old('kelas_id') === (string) $kls->id
                                    : $kelasAktifClean === $kClean;
                            @endphp
                            <option value="{{ $kls->id }}" {{ $isKelasSelected ? 'selected' : '' }}>
                                Kelas {{ $kClean }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                <div>
                    <label class="block text-xs font-extrabold text-slate-600 uppercase tracking-wider mb-1.5">Mata Pelajaran</label>
                    <select name="mapel_id" id="tambah_mapel_id" onchange="syncGuruByMapel('tambah')" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500 transition-all" required>
                        <option value="">-- Pilih Mata Pelajaran --</option>
                        @foreach($mapelCollection as $mOpt)
                            <option value="{{ $mOpt->id }}" {{ $isTambahModalError && (string) old('mapel_id') === (string) $mOpt->id ? 'selected' : '' }}>
                                {{ $mOpt->nama_mapel }} {{ !empty($mOpt->kode_mapel) ? '(' . $mOpt->kode_mapel . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-extrabold text-slate-600 uppercase tracking-wider mb-1.5">
                        Guru Pengampu <span class="text-emerald-600 normal-case font-bold">(Otomatis)</span>
                    </label>
                    <div id="tambah_guru_container">
                        <div class="px-4 py-3 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-400">
                            Pilih mata pelajaran terlebih dahulu...
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-extrabold text-slate-600 uppercase tracking-wider mb-1.5">Jam Mulai (WIB)</label>
                    <input type="time" name="jam_mulai" id="tambah_jam_mulai" onchange="checkScheduleConflict('tambah')" value="{{ $isTambahModalError ? old('jam_mulai', '07:30') : '07:30' }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500 transition-all" required>
                </div>
                <div>
                    <label class="block text-xs font-extrabold text-slate-600 uppercase tracking-wider mb-1.5">Jam Selesai (WIB)</label>
                    <input type="time" name="jam_selesai" id="tambah_jam_selesai" onchange="checkScheduleConflict('tambah')" value="{{ $isTambahModalError ? old('jam_selesai', '09:00') : '09:00' }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500 transition-all" required>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end gap-3">
                <button type="button" onclick="toggleModal('modalTambahJadwal')" class="px-5 py-2.5 rounded-xl font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 transition-colors cursor-pointer text-xs">
                    Batal
                </button>
                <button type="submit" id="tambah_submit_btn" class="px-6 py-2.5 rounded-xl font-bold bg-amber-500 hover:bg-amber-600 text-white shadow-lg shadow-amber-500/25 transition-all cursor-pointer text-xs">
                    Simpan Jadwal
                </button>
            </div>
        </form>
    </div>
</div>
@endif

<!-- =========================================================================
     MODAL DETAIL SISWA, EDIT & HAPUS
========================================================================== -->
@foreach($sortedJadwals as $jadwal)
    @php
        $kelasObjModal = $kelasCollection->firstWhere('id', (int) $jadwal->kelas_id);
        $namaKelasModal = $normalizeKelasJadwal($kelasObjModal->nama_kelas ?? ($jadwal->kelas->nama_kelas ?? '-'));

        $siswaKelas = $siswaCollection->filter(function ($s) use ($normalizeKelasJadwal, $namaKelasModal) {
            return $normalizeKelasJadwal($s->kelas ?? '') === $namaKelasModal;
        })->values();
        $jumlahSiswaModal = $siswaKelas->count();

        $updateAction = $resolveJadwalActionUrl(
            ['admin.jadwal.update' => $jadwal->id],
            'admin/jadwal/' . $jadwal->id
        );
        $destroyAction = $resolveJadwalActionUrl(
            ['admin.jadwal.destroy' => $jadwal->id],
            'admin/jadwal/' . $jadwal->id
        );

        $isThisEditError = $isEditModalError && (string) $errorJadwalId === (string) $jadwal->id;

        $selectedMapelIdEdit = $isThisEditError ? old('mapel_id') : $jadwal->mapel_id;
        if (empty($selectedMapelIdEdit) && !empty($jadwal->mata_pelajaran)) {
            $mFound = $mapelCollection->first(
                fn ($m) => mb_strtolower(trim((string) $m->nama_mapel)) === mb_strtolower(trim((string) $jadwal->mata_pelajaran))
            );
            $selectedMapelIdEdit = $mFound->id ?? '';
        }
    @endphp

    <!-- Modal Detail Daftar Siswa -->
    <div id="modalDetailSiswa{{ $jadwal->id }}" class="jadwal-modal fixed inset-0 z-[999] flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" onclick="toggleModal('modalDetailSiswa{{ $jadwal->id }}')"></div>

        <div class="bg-white rounded-[2rem] shadow-2xl w-full max-w-md mx-4 relative z-10 p-7 overflow-hidden flex flex-col max-h-[85vh]">
            <div class="flex justify-between items-start mb-6">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 border border-blue-100">
                        <i class="fas fa-user-friends text-lg"></i>
                    </div>
                    <div>
                        <h3 class="font-extrabold text-slate-800 text-lg leading-tight">Daftar Siswa</h3>
                        <p class="text-xs text-slate-400 font-medium mt-0.5">Kelas {{ $namaKelasModal }} &bull; {{ $jumlahSiswaModal }} Siswa ({{ $taTerpilihObj->nama_tahun ?? '-' }})</p>
                    </div>
                </div>

                <button type="button" onclick="toggleModal('modalDetailSiswa{{ $jadwal->id }}')" class="text-slate-300 hover:text-slate-500 bg-slate-100 hover:bg-slate-200 w-8 h-8 rounded-full flex items-center justify-center transition-colors cursor-pointer">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <div class="overflow-y-auto hide-scrollbar flex-1 space-y-3 pr-1">
                @forelse($siswaKelas as $s)
                    @php
                        $namaSiswaTampil = !empty($s->anak_name) ? $s->anak_name : $s->name;
                        $statusSiswaBadge = ($s->status_siswa ?? 'aktif') === 'alumni' ? 'ALUMNI' : 'AKTIF';
                    @endphp
                    <div class="flex items-center justify-between p-3.5 bg-slate-50/70 hover:bg-blue-50/50 rounded-2xl border border-slate-100/80 transition-colors">
                        <div class="flex items-center gap-3.5">
                            <div class="w-8 h-8 rounded-full bg-blue-100/80 text-blue-700 font-black text-xs flex items-center justify-center shrink-0">
                                {{ $loop->iteration }}
                            </div>
                            <div>
                                <p class="font-bold text-slate-800 text-sm leading-tight">{{ $namaSiswaTampil }}</p>
                                <p class="text-[11px] text-slate-400 font-mono mt-0.5">
                                    {{ $s->username }}
                                    @if(!empty($s->nama_ortu))
                                        <span class="font-sans text-slate-400"> &bull; Ortu: {{ $s->nama_ortu }}</span>
                                    @endif
                                </p>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-md {{ $statusSiswaBadge === 'ALUMNI' ? 'bg-slate-200 text-slate-600 border-slate-300' : 'bg-emerald-50 text-emerald-600 border-emerald-100/80' }} text-[10px] font-extrabold tracking-wider border uppercase">{{ $statusSiswaBadge }}</span>
                    </div>
                @empty
                    <div class="text-center py-10 text-slate-400">
                        <i class="fas fa-users-slash text-4xl mb-3 opacity-30"></i>
                        <p class="text-sm font-bold text-slate-600">Belum Ada Siswa</p>
                        <p class="text-xs text-slate-400">Tidak ada siswa terdaftar pada kelas ini.</p>
                    </div>
                @endforelse
            </div>

            <div class="mt-6 pt-4 border-t border-slate-100 flex justify-end">
                <button type="button" onclick="toggleModal('modalDetailSiswa{{ $jadwal->id }}')" class="px-6 py-2.5 rounded-xl font-bold bg-slate-800 text-white hover:bg-slate-900 transition-colors shadow-sm text-xs cursor-pointer">
                    Tutup Daftar
                </button>
            </div>
        </div>
    </div>

    @if($isPeriodeAktif)
        <!-- Modal Edit Jadwal -->
        <div id="modalEditJadwal{{ $jadwal->id }}" class="jadwal-modal fixed inset-0 z-[999] flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
            <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" onclick="toggleModal('modalEditJadwal{{ $jadwal->id }}')"></div>
            <div class="bg-white rounded-[2rem] shadow-2xl w-full max-w-xl mx-4 relative z-10 p-6 sm:p-7 border border-slate-100 max-h-[92vh] overflow-y-auto">
                <div class="flex justify-between items-center mb-5 pb-4 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-amber-500 text-white flex items-center justify-center text-base shadow-sm">
                            <i class="fas fa-pen"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-black text-slate-800">Edit Jadwal Pelajaran</h3>
                            <p class="text-xs text-slate-400 font-medium">Perubahan langsung tersinkron ke portal guru &amp; siswa</p>
                        </div>
                    </div>
                    <button type="button" onclick="toggleModal('modalEditJadwal{{ $jadwal->id }}')" class="text-slate-400 hover:text-rose-500 transition-colors bg-slate-100 hover:bg-rose-50 rounded-full w-8 h-8 flex items-center justify-center cursor-pointer">
                        <i class="fas fa-times text-xs"></i>
                    </button>
                </div>

                @if($isThisEditError)
                    <div class="mb-5 bg-rose-50 text-rose-700 p-4 rounded-2xl font-bold border border-rose-200 shadow-xs flex items-start gap-3">
                        <i class="fas fa-exclamation-triangle text-lg text-rose-500 mt-0.5 shrink-0"></i>
                        <div class="text-xs space-y-1">
                            @if(session('error'))
                                <p>{{ session('error') }}</p>
                            @endif
                            @if($errors->any())
                                <ul class="list-disc pl-4 space-y-1">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>
                @endif

                <div id="edit_{{ $jadwal->id }}_conflict_box" class="hidden mb-5 bg-rose-50 text-rose-700 p-3.5 rounded-2xl font-bold border border-rose-200 flex items-start gap-2.5 text-xs">
                    <i class="fas fa-exclamation-circle text-base text-rose-500 mt-0.5 shrink-0"></i>
                    <span id="edit_{{ $jadwal->id }}_conflict_text"></span>
                </div>

                <form action="{{ $updateAction }}" method="POST" class="space-y-5">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="form_source" value="edit_jadwal">
                    <input type="hidden" name="editing_jadwal_id" value="{{ $jadwal->id }}">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-extrabold text-slate-600 uppercase tracking-wider mb-1.5">Hari</label>
                            @php $hariValEdit = $isThisEditError ? old('hari', $jadwal->hari) : $jadwal->hari; @endphp
                            <select name="hari" id="edit_{{ $jadwal->id }}_hari" onchange="checkScheduleConflict('edit_{{ $jadwal->id }}', {{ $jadwal->id }})" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500 transition-all" required>
                                @foreach($hariList as $h)
                                    <option value="{{ $h }}" {{ $hariValEdit === $h ? 'selected' : '' }}>{{ $h }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold text-slate-600 uppercase tracking-wider mb-1.5">Kelas</label>
                            @php $kelasValEdit = $isThisEditError ? old('kelas_id', $jadwal->kelas_id) : $jadwal->kelas_id; @endphp
                            <select name="kelas_id" id="edit_{{ $jadwal->id }}_kelas_id" onchange="checkScheduleConflict('edit_{{ $jadwal->id }}', {{ $jadwal->id }})" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500 transition-all" required>
                                @foreach($kelasCollection as $kls)
                                    @php $kClean = $normalizeKelasJadwal($kls->nama_kelas); @endphp
                                    <option value="{{ $kls->id }}" {{ (int) $kelasValEdit === (int) $kls->id ? 'selected' : '' }}>
                                        Kelas {{ $kClean }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                        <div>
                            <label class="block text-xs font-extrabold text-slate-600 uppercase tracking-wider mb-1.5">Mata Pelajaran</label>
                            <select name="mapel_id" id="edit_{{ $jadwal->id }}_mapel_id" onchange="syncGuruByMapel('edit_{{ $jadwal->id }}', null, {{ $jadwal->id }})" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500 transition-all" required>
                                <option value="">-- Pilih Mata Pelajaran --</option>
                                @foreach($mapelCollection as $mOpt)
                                    <option value="{{ $mOpt->id }}" {{ (string) $selectedMapelIdEdit === (string) $mOpt->id ? 'selected' : '' }}>
                                        {{ $mOpt->nama_mapel }} {{ !empty($mOpt->kode_mapel) ? '(' . $mOpt->kode_mapel . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-extrabold text-slate-600 uppercase tracking-wider mb-1.5">
                                Guru Pengampu <span class="text-emerald-600 normal-case font-bold">(Otomatis)</span>
                            </label>
                            <div id="edit_{{ $jadwal->id }}_guru_container" data-initial-guru="{{ $isThisEditError ? old('guru_id', $jadwal->guru_id) : $jadwal->guru_id }}"></div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-extrabold text-slate-600 uppercase tracking-wider mb-1.5">Jam Mulai (WIB)</label>
                            <input type="time" name="jam_mulai" id="edit_{{ $jadwal->id }}_jam_mulai" onchange="checkScheduleConflict('edit_{{ $jadwal->id }}', {{ $jadwal->id }})" value="{{ $isThisEditError ? old('jam_mulai', substr((string) $jadwal->jam_mulai, 0, 5)) : substr((string) $jadwal->jam_mulai, 0, 5) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500 transition-all" required>
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold text-slate-600 uppercase tracking-wider mb-1.5">Jam Selesai (WIB)</label>
                            <input type="time" name="jam_selesai" id="edit_{{ $jadwal->id }}_jam_selesai" onchange="checkScheduleConflict('edit_{{ $jadwal->id }}', {{ $jadwal->id }})" value="{{ $isThisEditError ? old('jam_selesai', substr((string) $jadwal->jam_selesai, 0, 5)) : substr((string) $jadwal->jam_selesai, 0, 5) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500 transition-all" required>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex justify-end gap-3">
                        <button type="button" onclick="toggleModal('modalEditJadwal{{ $jadwal->id }}')" class="px-5 py-2.5 rounded-xl font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 transition-colors cursor-pointer text-xs">
                            Batal
                        </button>
                        <button type="submit" id="edit_{{ $jadwal->id }}_submit_btn" class="px-6 py-2.5 rounded-xl font-bold bg-amber-500 hover:bg-amber-600 text-white shadow-lg shadow-amber-500/20 transition-all cursor-pointer text-xs">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Hapus Jadwal -->
        <div id="modalHapusJadwal{{ $jadwal->id }}" class="jadwal-modal fixed inset-0 z-[999] flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
            <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" onclick="toggleModal('modalHapusJadwal{{ $jadwal->id }}')"></div>
            <div class="bg-white rounded-[2rem] shadow-2xl w-full max-w-sm mx-4 relative z-10 p-6 text-center border border-slate-100">
                <div class="w-16 h-16 rounded-full bg-rose-50 text-rose-500 flex items-center justify-center text-3xl mx-auto mb-4 border border-rose-100">
                    <i class="fas fa-trash-alt"></i>
                </div>
                <h3 class="text-xl font-black text-slate-800 mb-2">Hapus Jadwal Ini?</h3>
                <p class="text-sm text-slate-500 mb-6 font-medium">Jadwal pada hari <strong class="text-slate-800">{{ $jadwal->hari }}</strong> ({{ substr((string) $jadwal->jam_mulai, 0, 5) }} - {{ substr((string) $jadwal->jam_selesai, 0, 5) }}) akan dihapus permanen.</p>
                <div class="flex gap-3 justify-center">
                    <button type="button" onclick="toggleModal('modalHapusJadwal{{ $jadwal->id }}')" class="px-5 py-2.5 w-full rounded-xl font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 transition-colors cursor-pointer text-xs">Batal</button>
                    <form action="{{ $destroyAction }}" method="POST" class="w-full">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-5 py-2.5 w-full rounded-xl font-bold bg-rose-500 hover:bg-rose-600 text-white shadow-lg shadow-rose-500/20 transition-all cursor-pointer text-xs">Ya, Hapus!</button>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endforeach

<script>
    const MAPEL_GURU_DATA = @json($mapelGuruMap);
    const EXISTING_JADWALS = @json($existingJadwalJson);
    const URL_DATA_GURU = "{{ \Illuminate\Support\Facades\Route::has('admin.guru') ? route('admin.guru') : url('/admin/data-guru') }}";

    window.onbeforeprint = function () { document.body.classList.add('printing'); };
    window.onafterprint = function () { document.body.classList.remove('printing'); };

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function timeToMinutes(t) {
        if (!t || !t.includes(':')) return null;
        const parts = t.split(':');
        return parseInt(parts[0], 10) * 60 + parseInt(parts[1], 10);
    }

    function hideConflictBox(prefix) {
        const conflictBox = document.getElementById(prefix + '_conflict_box');
        const conflictText = document.getElementById(prefix + '_conflict_text');
        if (conflictText) conflictText.textContent = '';
        if (conflictBox) conflictBox.classList.add('hidden');
    }

    function setSubmitButtonDisabled(prefix, shouldDisable) {
        const submitBtn = document.getElementById(prefix + '_submit_btn');
        if (!submitBtn) return;
        submitBtn.disabled = Boolean(shouldDisable);
        submitBtn.classList.toggle('opacity-50', Boolean(shouldDisable));
        submitBtn.classList.toggle('cursor-not-allowed', Boolean(shouldDisable));
    }

    function checkScheduleConflict(prefix, excludeJadwalId = null) {
        const hariEl = document.getElementById(prefix + '_hari');
        const kelasEl = document.getElementById(prefix + '_kelas_id');
        const mapelEl = document.getElementById(prefix + '_mapel_id');
        const jamMulaiEl = document.getElementById(prefix + '_jam_mulai');
        const jamSelesaiEl = document.getElementById(prefix + '_jam_selesai');
        const container = document.getElementById(prefix + '_guru_container');
        const conflictBox = document.getElementById(prefix + '_conflict_box');
        const conflictText = document.getElementById(prefix + '_conflict_text');

        if (!hariEl || !kelasEl || !jamMulaiEl || !jamSelesaiEl || !conflictBox) return;

        const hari = hariEl.value;
        const kelasId = parseInt(kelasEl.value, 10);
        const startMin = timeToMinutes(jamMulaiEl.value);
        const endMin = timeToMinutes(jamSelesaiEl.value);
        const guruInput = container ? container.querySelector('[name="guru_id"]') : null;
        const guruId = guruInput ? parseInt(guruInput.value, 10) : null;
        const selectedMapelId = mapelEl ? parseInt(mapelEl.value, 10) : null;
        const hasNoGuruForSelectedMapel = Boolean(
            selectedMapelId &&
            MAPEL_GURU_DATA[selectedMapelId] &&
            (MAPEL_GURU_DATA[selectedMapelId].gurus || []).length === 0
        );

        let warningMsg = '';

        if (startMin !== null && endMin !== null && endMin <= startMin) {
            warningMsg = 'Jam selesai harus lebih besar dari jam mulai.';
        } else if (hari && startMin !== null && endMin !== null) {
            for (const j of EXISTING_JADWALS) {
                if (excludeJadwalId && j.id === excludeJadwalId) continue;
                if (String(j.hari || '').toLowerCase() !== hari.toLowerCase()) continue;

                const jStart = timeToMinutes(j.jam_mulai);
                const jEnd = timeToMinutes(j.jam_selesai);
                if (jStart === null || jEnd === null) continue;

                const isOverlap = startMin < jEnd && endMin > jStart;
                if (!isOverlap) continue;

                if (guruId && j.guru_id === guruId) {
                    warningMsg = `Sistem Menolak: Guru pengampu (${j.guru_nama}) sudah memiliki jadwal mengajar pada hari ${j.hari} pukul ${j.jam_mulai} - ${j.jam_selesai} WIB (di Kelas ${j.kelas_nama}).`;
                    break;
                }
                if (kelasId && j.kelas_id === kelasId) {
                    warningMsg = `Sistem Menolak: Kelas ${j.kelas_nama} sudah memiliki jadwal ${j.mapel_nama} pada hari ${j.hari} pukul ${j.jam_mulai} - ${j.jam_selesai} WIB.`;
                    break;
                }
            }
        }

        if (warningMsg) {
            if (conflictText) conflictText.textContent = warningMsg;
            conflictBox.classList.remove('hidden');
            setSubmitButtonDisabled(prefix, true);
        } else {
            hideConflictBox(prefix);
            setSubmitButtonDisabled(prefix, hasNoGuruForSelectedMapel);
        }
    }

    function syncGuruByMapel(prefix, preferredGuruId = null, excludeJadwalId = null) {
        const selectEl = document.getElementById(prefix + '_mapel_id');
        const container = document.getElementById(prefix + '_guru_container');
        if (!selectEl || !container) return;

        const mapelId = parseInt(selectEl.value, 10);
        if (!mapelId || !MAPEL_GURU_DATA[mapelId]) {
            container.innerHTML = `
                <div class="px-4 py-3 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-400">
                    Pilih mata pelajaran terlebih dahulu...
                </div>`;
            hideConflictBox(prefix);
            setSubmitButtonDisabled(prefix, false);
            checkScheduleConflict(prefix, excludeJadwalId);
            return;
        }

        const info = MAPEL_GURU_DATA[mapelId];
        const gurus = info.gurus || [];

        if (gurus.length === 0) {
            container.innerHTML = `
                <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 space-y-1.5">
                    <div class="flex items-center gap-2 text-xs font-extrabold">
                        <i class="fas fa-exclamation-circle text-rose-500"></i>
                        <span>Belum ada guru pengampu</span>
                    </div>
                    <p class="text-[11px] text-rose-600 leading-snug">
                        Hubungkan mapel ini ke guru di menu Data Guru terlebih dahulu.
                    </p>
                    <a href="${URL_DATA_GURU}" class="inline-flex items-center gap-1 text-[11px] font-black text-emerald-700 hover:text-emerald-900 underline">
                        Atur di Data Guru <i class="fas fa-arrow-right text-[9px]"></i>
                    </a>
                </div>`;
            hideConflictBox(prefix);
            setSubmitButtonDisabled(prefix, true);
            return;
        }

        setSubmitButtonDisabled(prefix, false);

        if (gurus.length === 1) {
            const g = gurus[0];
            const initial = escapeHtml((Array.from(String(g.name || '').trim())[0] || 'G').toUpperCase());
            const waliBadge = g.wali_kelas
                ? `<span class="inline-block px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-extrabold">Wali Kelas ${escapeHtml(g.wali_kelas)}</span>`
                : `<span class="text-[10px] text-emerald-700 font-bold">Terhubung Otomatis</span>`;

            container.innerHTML = `
                <input type="hidden" name="guru_id" value="${g.id}">
                <div class="px-3.5 py-2.5 rounded-xl bg-emerald-50/80 border border-emerald-200 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-full bg-emerald-600 text-white font-black text-xs flex items-center justify-center shrink-0">
                        ${initial}
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-black text-slate-800 truncate">${escapeHtml(g.name)}</p>
                        <div class="mt-0.5">${waliBadge}</div>
                    </div>
                </div>`;
            checkScheduleConflict(prefix, excludeJadwalId);
            return;
        }

        const optionsHtml = gurus.map(g => {
            const selectedAttr = String(preferredGuruId) === String(g.id) ? 'selected' : '';
            const waliSuffix = g.wali_kelas ? ` (Wali Kelas ${g.wali_kelas})` : '';
            return `<option value="${g.id}" ${selectedAttr}>${escapeHtml(g.name + waliSuffix)}</option>`;
        }).join('');

        container.innerHTML = `
            <select name="guru_id" onchange="checkScheduleConflict('${prefix}', ${excludeJadwalId ?? 'null'})" class="w-full bg-emerald-50/70 border border-emerald-300 rounded-xl px-3.5 py-3 text-xs font-extrabold text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500 transition-all" required>
                ${optionsHtml}
            </select>
            <p class="text-[10px] text-emerald-700 font-bold mt-1">
                <i class="fas fa-check-circle mr-0.5"></i> ${gurus.length} guru tersedia untuk mapel ini
            </p>`;
        checkScheduleConflict(prefix, excludeJadwalId);
    }

    function openEditJadwalModal(id) {
        const container = document.getElementById('edit_' + id + '_guru_container');
        const initialGuru = container ? container.getAttribute('data-initial-guru') : null;
        syncGuruByMapel('edit_' + id, initialGuru, id);
        toggleModal('modalEditJadwal' + id);
    }

    function filterBarisJadwal() {
        const input = (document.getElementById('searchInputJadwal')?.value || '').toLowerCase().trim();
        const rows = document.querySelectorAll('.jadwal-row-item');
        rows.forEach(row => {
            const match = row.textContent.toLowerCase().includes(input);
            row.style.display = match ? '' : 'none';
        });
    }

    function toggleModal(modalID) {
        const modal = document.getElementById(modalID);
        if (!modal) return;
        if (modal.classList.contains('hidden')) {
            modal.classList.remove('hidden');
            setTimeout(() => modal.classList.remove('opacity-0'), 10);
        } else {
            modal.classList.add('opacity-0');
            setTimeout(() => modal.classList.add('hidden'), 200);
        }
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.jadwal-modal:not(.hidden)').forEach((el) => {
                toggleModal(el.id);
            });
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        @if($isPeriodeAktif)
            syncGuruByMapel('tambah', @json($isTambahModalError ? (string) old('guru_id', '') : ''));

            @if($isEditModalError)
                openEditJadwalModal({{ (int) $errorJadwalId }});
            @elseif($isTambahModalError)
                toggleModal('modalTambahJadwal');
            @endif
        @endif
    });
</script>
@endsection
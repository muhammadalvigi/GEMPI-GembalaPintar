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
        body * { visibility: hidden; }
        #areaCetakRapor, #areaCetakRapor * { visibility: visible; }
        #areaCetakRapor {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            box-shadow: none !important;
            border: none !important;
        }
        .no-print { display: none !important; }
        .print-only { display: block !important; }
    }
</style>

@php
    $user = auth()->user();
    $namaSiswa = $user->name ?? 'Siswa';
    $nisSiswa = $user->nis ?? $user->nisn ?? $user->nomor_induk ?? '-';
    $kelasSiswa = $user->kelas ?? '6A';

    \Carbon\Carbon::setLocale('id');

    // 1. Kumpulkan semua kemungkinan ID siswa
    $possibleSiswaIds = collect([$user->id, $user->siswa_id ?? null])
        ->filter()
        ->map(fn($id) => (int) $id)
        ->unique()
        ->values()
        ->all();

    if (class_exists(\App\Models\Siswa::class) && \Illuminate\Support\Facades\Schema::hasTable('siswas')) {
        $siswaModel = \App\Models\Siswa::where(function ($q) use ($user, $nisSiswa) {
            if (\Illuminate\Support\Facades\Schema::hasColumn('siswas', 'user_id')) {
                $q->orWhere('user_id', $user->id);
            }
            if ($nisSiswa !== '-' && \Illuminate\Support\Facades\Schema::hasColumn('siswas', 'nis')) {
                $q->orWhere('nis', $nisSiswa);
            }
            if (\Illuminate\Support\Facades\Schema::hasColumn('siswas', 'nama')) {
                $q->orWhere('nama', $user->name);
            } elseif (\Illuminate\Support\Facades\Schema::hasColumn('siswas', 'name')) {
                $q->orWhere('name', $user->name);
            }
        })->first();

        if ($siswaModel) {
            $possibleSiswaIds[] = (int) $siswaModel->id;
            $possibleSiswaIds = array_values(array_unique($possibleSiswaIds));
            if ($nisSiswa === '-') {
                $nisSiswa = $siswaModel->nis ?? $siswaModel->nisn ?? '-';
            }
        }
    }

    // 2. Ambil Tahun Akademik Aktif
    $tahunAkademikAktif = null;
    if (class_exists(\App\Models\TahunAkademik::class) && \Illuminate\Support\Facades\Schema::hasTable('tahun_akademiks')) {
        $tahunAkademikAktif = \App\Models\TahunAkademik::where(function ($q) {
                if (\Illuminate\Support\Facades\Schema::hasColumn('tahun_akademiks', 'is_active')) {
                    $q->orWhere('is_active', 1);
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('tahun_akademiks', 'status')) {
                    $q->orWhereIn('status', ['aktif', 'Aktif', 'AKTIF']);
                }
            })
            ->orderByDesc('id')
            ->first() ?? \App\Models\TahunAkademik::orderByDesc('id')->first();
    }
    $labelTahunAjaran = $tahunAkademikAktif->tahun_akademik
        ?? $tahunAkademikAktif->tahun
        ?? $tahunAkademikAktif->nama
        ?? date('Y') . '/' . (date('Y') + 1);

    // 3. Cari Wali Kelas Siswa
    $waliKelasUser = \App\Models\User::where('role', 'guru')
        ->where('wali_kelas', 'like', '%' . trim($kelasSiswa) . '%')
        ->first();

    // 4. Ambil Semua Jadwal & Mata Pelajaran di Kelas Siswa
    $jadwalsKelas = \App\Models\Jadwal::with(['kelas', 'guru'])
        ->whereHas('kelas', function ($q) use ($kelasSiswa) {
            $q->where('nama_kelas', 'like', '%' . trim($kelasSiswa) . '%');
        })
        ->get();

    $namaWaliKelas = $waliKelasUser->name
        ?? ($jadwalsKelas->first()->guru->name ?? 'Wali Kelas ' . $kelasSiswa);

    // 5. Ambil Data Nilai dari tabel penilaian_k13 (Inputan Guru)
    $penilaianK13List = collect();
    if (\Illuminate\Support\Facades\Schema::hasTable('penilaian_k13')) {
        $penilaianK13List = \Illuminate\Support\Facades\DB::table('penilaian_k13')
            ->where(function($q) use ($possibleSiswaIds) {
                $q->whereIn('user_id', $possibleSiswaIds);
                if (\Illuminate\Support\Facades\Schema::hasColumn('penilaian_k13', 'siswa_id')) {
                    $q->orWhereIn('siswa_id', $possibleSiswaIds);
                }
            })
            ->get();
    }

    // 6. Gabungkan Daftar Mata Pelajaran Kelas dengan Data Nilai Pengetahuan & Keterampilan
    $mapelList = collect();

    foreach ($jadwalsKelas as $j) {
        $mapelObj = (!empty($j->mapel_id) && class_exists(\App\Models\MataPelajaran::class))
            ? \App\Models\MataPelajaran::find($j->mapel_id)
            : null;

        $namaMapel = !empty($j->mata_pelajaran)
            ? $j->mata_pelajaran
            : ($mapelObj->nama_mapel ?? 'Mata Pelajaran');

        $key = strtolower(trim($namaMapel));
        if (!$mapelList->has($key)) {
            $mapelList->put($key, [
                'mapel_id'   => $j->mapel_id ?? ($mapelObj->id ?? null),
                'jadwal_id'  => $j->id,
                'nama_mapel' => $namaMapel,
                'kode_mapel' => $mapelObj->kode_mapel ?? '-',
                'kkm'        => $mapelObj->kkm ?? 75,
                'nama_guru'  => $j->guru->name ?? '-',
            ]);
        }
    }

    // 7. Susun Baris Data Nilai Rapor Siswa
    $daftarNilai = $mapelList->values()->map(function ($m) use ($penilaianK13List) {
        $recordP = $penilaianK13List->first(function ($n) use ($m) {
            return ((int)($n->jadwal_id ?? 0) === (int)($m['jadwal_id'] ?? 0)) && ($n->jenis === 'pengetahuan');
        });

        $recordK = $penilaianK13List->first(function ($n) use ($m) {
            return ((int)($n->jadwal_id ?? 0) === (int)($m['jadwal_id'] ?? 0)) && ($n->jenis === 'keterampilan');
        });

        // Ambil nilai akhir pengetahuan atau keterampilan
        $nilaiAkhir = $recordP ? ($recordP->nilai_akhir ?? null) : null;
        if ($nilaiAkhir === null && $recordK) {
            $nilaiAkhir = $recordK->nilai_akhir ?? null;
        }

        $sudahDinilai = $nilaiAkhir !== null && $nilaiAkhir !== '' && is_numeric($nilaiAkhir);
        $nilaiNum = $sudahDinilai ? (float) $nilaiAkhir : null;

        $kkm = $m['kkm'] ?? 75;
        $tuntas = $sudahDinilai ? ($nilaiNum >= (float) $kkm) : null;

        $predikat = '-';
        if ($sudahDinilai) {
            if ($nilaiNum >= 90) $predikat = 'A';
            elseif ($nilaiNum >= 80) $predikat = 'B';
            elseif ($nilaiNum >= 70) $predikat = 'C';
            else $predikat = 'D';
        }

        $keteranganPredikat = match (strtoupper((string) $predikat)) {
            'A' => 'Sangat Baik',
            'B' => 'Baik',
            'C' => 'Cukup',
            'D' => 'Perlu Bimbingan',
            default => '-',
        };

        $catatan = $recordP->deskripsi ?? ($recordK->deskripsi ?? '');
        $statusFilter = !$sudahDinilai ? 'menunggu' : ($tuntas ? 'tuntas' : 'remedial');

        return (object) [
            'nama_mapel'          => $m['nama_mapel'],
            'kode_mapel'          => $m['kode_mapel'],
            'nama_guru'           => $m['nama_guru'],
            'kkm'                 => $kkm,
            'nilai_akhir'         => $nilaiNum,
            'sudah_dinilai'       => $sudahDinilai,
            'predikat'            => $predikat,
            'keterangan_predikat' => $keteranganPredikat,
            'tuntas'              => $tuntas,
            'status_filter'       => $statusFilter,
            'semester'            => 'Ganjil',
            'catatan'             => $catatan,
            'is_locked'           => true,
        ];
    });

    // 8. Hitung Statistik Ringkasan Nilai
    $nilaiTersedia = $daftarNilai->where('sudah_dinilai', true);
    $rataRataKeseluruhan = $nilaiTersedia->count() > 0 ? round($nilaiTersedia->avg('nilai_akhir'), 1) : 0;
    $nilaiTertinggiObj = $nilaiTersedia->sortByDesc('nilai_akhir')->first();
    $jumlahTuntas = $nilaiTersedia->where('tuntas', true)->count();
    $totalMapel = $daftarNilai->count();
@endphp

<div class="max-w-7xl mx-auto space-y-6" x-data="{ filterSemester: 'Semua', filterStatus: 'semua' }">

    <!-- ========================================================= -->
    <!-- HEADER HALAMAN BUKU NILAI & E-RAPOR                       -->
    <!-- ========================================================= -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 animate-fade-in-up no-print" style="animation-delay: 50ms;">
        <div>
            <h1 class="text-2xl lg:text-3xl font-black text-slate-800 tracking-tight">Buku Nilai & E-Rapor</h1>
            <p class="text-sm text-slate-500 font-medium mt-1">
                Rekapitulasi capaian hasil belajar <strong class="text-slate-700">{{ $namaSiswa }}</strong> • Kelas <strong class="text-amber-600">{{ $kelasSiswa }}</strong>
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

            <button type="button" onclick="window.print()"
                class="px-4 py-2.5 rounded-2xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-extrabold shadow-sm transition-colors flex items-center gap-2 cursor-pointer">
                <i class="fas fa-print text-amber-400"></i>
                <span>Cetak E-Rapor</span>
            </button>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- KARTU STATISTIK CAPAIAN NILAI                             -->
    <!-- ========================================================= -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 animate-fade-in-up no-print" style="animation-delay: 110ms;">
        <div class="bg-white rounded-3xl p-5 border border-slate-100 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl shrink-0">
                <i class="fas fa-chart-line"></i>
            </div>
            <div>
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Rata-Rata Nilai</p>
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
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Nilai Tertinggi</p>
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
    <!-- LEMBAR BUKU NILAI & E-RAPOR SISWA (SIAP CETAK)            -->
    <!-- ========================================================= -->
    <div id="areaCetakRapor" class="bg-white rounded-3xl border border-slate-100 shadow-md overflow-hidden animate-fade-in-up" style="animation-delay: 170ms;">

        <div class="bg-gradient-to-r from-amber-500 to-orange-600 p-6 text-white relative overflow-hidden">
            <i class="fas fa-graduation-cap absolute -right-4 -bottom-6 text-8xl text-white/10 pointer-events-none"></i>
            <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-3 py-1 rounded-lg bg-white/20 text-[10px] font-black uppercase tracking-wider border border-white/20">
                            SD GEMBALA BAIK 1 • TAHUN AJARAN {{ $labelTahunAjaran }}
                        </span>
                        <span class="px-2.5 py-1 rounded-lg bg-emerald-500/30 text-[10px] font-black uppercase tracking-wider border border-white/25">
                            <i class="fas fa-lock mr-1"></i> Nilai Resmi Tervalidasi
                        </span>
                    </div>
                    <h2 class="text-xl sm:text-2xl font-black mt-2 tracking-tight">Laporan Hasil Belajar (Buku Nilai)</h2>
                    <div class="flex flex-wrap items-center gap-x-6 gap-y-1 mt-2 text-xs text-white/90 font-semibold">
                        <span><i class="fas fa-user-graduate mr-1.5"></i> Nama: <strong>{{ $namaSiswa }}</strong></span>
                        <span><i class="fas fa-id-card mr-1.5"></i> NIS/NISN: <strong>{{ $nisSiswa }}</strong></span>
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
            <div class="px-6 py-3 bg-slate-50/80 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3 no-print">
                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach([
                        'semua'    => 'Semua (' . $daftarNilai->count() . ')',
                        'tuntas'   => 'Tuntas (' . $daftarNilai->where('status_filter', 'tuntas')->count() . ')',
                        'remedial' => 'Perlu Remedial (' . $daftarNilai->where('status_filter', 'remedial')->count() . ')',
                        'menunggu' => 'Menunggu Nilai (' . $daftarNilai->where('status_filter', 'menunggu')->count() . ')'
                    ] as $keyStatus => $labelStatus)
                        <button type="button"
                            @click="filterStatus = '{{ $keyStatus }}'"
                            :class="filterStatus === '{{ $keyStatus }}'
                                ? 'bg-slate-800 text-white shadow-sm'
                                : 'bg-white text-slate-600 hover:bg-amber-50 hover:text-amber-700 border border-slate-200/80'"
                            class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold transition-all cursor-pointer">
                            {{ $labelStatus }}
                        </button>
                    @endforeach
                </div>

                <span class="text-[11px] font-bold text-slate-400">
                    KKM Standar: <strong class="text-slate-600">75</strong>
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200/80 text-[11px] font-black text-slate-500 uppercase tracking-wider">
                            <th class="py-3.5 px-4 text-center w-12">No</th>
                            <th class="py-3.5 px-4">Mata Pelajaran & Pengajar</th>
                            <th class="py-3.5 px-3 text-center">KKM</th>
                            <th class="py-3.5 px-4 text-center">Nilai Rapor (NAS)</th>
                            <th class="py-3.5 px-3 text-center">Predikat</th>
                            <th class="py-3.5 px-4 text-center">Status</th>
                            <th class="py-3.5 px-4">Catatan Guru</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @foreach($daftarNilai as $idx => $row)
                            <tr x-show="(filterSemester === 'Semua' || '{{ strtolower($row->semester) }}'.includes(filterSemester.toLowerCase()) || !{{ $row->sudah_dinilai ? 'true' : 'false' }})
                                        && (filterStatus === 'semua' || filterStatus === '{{ $row->status_filter }}')"
                                class="hover:bg-amber-50/30 transition-colors">
                                <td class="py-4 px-4 text-center font-extrabold text-slate-400">{{ $idx + 1 }}</td>

                                <td class="py-4 px-4">
                                    <div class="flex items-center gap-2">
                                        <p class="font-extrabold text-slate-800 text-sm">{{ $row->nama_mapel }}</p>
                                        <span title="Tervalidasi" class="text-emerald-600 text-[11px]">
                                            <i class="fas fa-lock"></i>
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-slate-400 font-semibold mt-0.5">
                                        <i class="far fa-user text-amber-500 mr-1"></i> {{ $row->nama_guru }}
                                    </p>
                                </td>

                                <td class="py-4 px-3 text-center font-mono font-bold text-slate-500">{{ $row->kkm }}</td>

                                <td class="py-4 px-4 text-center">
                                    @if($row->sudah_dinilai)
                                        <span class="inline-block px-3 py-1 rounded-xl font-mono font-black text-sm {{ $row->tuntas ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                                            {{ $row->nilai_akhir }}
                                        </span>
                                    @else
                                        <span class="text-slate-400 font-bold">-</span>
                                    @endif
                                </td>

                                <td class="py-4 px-3 text-center">
                                    @if($row->sudah_dinilai)
                                        <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-800 font-black text-xs">
                                            {{ $row->predikat }}
                                        </span>
                                        <p class="text-[10px] text-slate-400 font-bold mt-0.5">{{ $row->keterangan_predikat }}</p>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>

                                <td class="py-4 px-4 text-center">
                                    @if(!$row->sudah_dinilai)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-slate-100 text-slate-500 text-[10px] font-black uppercase">
                                            Menunggu Nilai
                                        </span>
                                    @elseif($row->tuntas)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-black uppercase">
                                            <i class="fas fa-check-circle"></i> Tuntas
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 text-[10px] font-black uppercase">
                                            <i class="fas fa-exclamation-circle"></i> Perlu Remedial
                                        </span>
                                    @endif
                                </td>

                                <td class="py-4 px-4 max-w-xs">
                                    <p class="text-xs text-slate-600 leading-relaxed">
                                        {{ $row->catatan ?: ($row->sudah_dinilai ? 'Capaian kompetensi ' . strtolower($row->keterangan_predikat) . '.' : 'Nilai belum diinput oleh guru pengajar.') }}
                                    </p>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="p-5 bg-slate-50/70 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4 text-[11px] text-slate-500">
                <div class="flex flex-wrap items-center gap-3 font-bold">
                    <span class="text-slate-700">Keterangan Predikat:</span>
                    <span class="px-2 py-0.5 rounded bg-white border border-slate-200"><strong>A</strong> (90–100): Sangat Baik</span>
                    <span class="px-2 py-0.5 rounded bg-white border border-slate-200"><strong>B</strong> (80–89): Baik</span>
                    <span class="px-2 py-0.5 rounded bg-white border border-slate-200"><strong>C</strong> (70–79): Cukup</span>
                    <span class="px-2 py-0.5 rounded bg-white border border-slate-200"><strong>D</strong> (&lt;70): Perlu Bimbingan</span>
                </div>

                <div class="font-extrabold text-slate-700">
                    Rata-Rata Keseluruhan: <span class="text-amber-600 text-sm">{{ $nilaiTersedia->count() > 0 ? number_format($rataRataKeseluruhan, 1) : '-' }}</span>
                </div>
            </div>

            <div class="hidden print-only p-8 border-t border-slate-200 text-xs text-slate-700">
                <div class="grid grid-cols-2 gap-8 text-center mt-4">
                    <div>
                        <p>Mengetahui,</p>
                        <p class="font-bold">Orang Tua / Wali Siswa</p>
                        <div class="h-16"></div>
                        <p class="font-bold underline">( ........................................ )</p>
                    </div>
                    <div>
                        <p>Pontianak, {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}</p>
                        <p class="font-bold">Wali Kelas {{ $kelasSiswa }}</p>
                        <div class="h-16"></div>
                        <p class="font-bold underline">{{ $namaWaliKelas }}</p>
                    </div>
                </div>
            </div>
        @else
            <div class="p-14 text-center text-slate-400">
                <div class="w-16 h-16 rounded-2xl bg-amber-50 text-amber-500 flex items-center justify-center text-2xl mx-auto mb-4">
                    <i class="fas fa-book-open"></i>
                </div>
                <h3 class="text-base font-black text-slate-700">Belum Ada Data Mata Pelajaran & Nilai</h3>
                <p class="text-xs text-slate-500 max-w-md mx-auto mt-1">
                    Data nilai untuk Kelas <strong>{{ $kelasSiswa }}</strong> belum tersedia saat ini. Nilai akan otomatis tampil setelah guru menginputnya di Buku Nilai.
                </p>
            </div>
        @endif

    </div>

</div>
@endsection
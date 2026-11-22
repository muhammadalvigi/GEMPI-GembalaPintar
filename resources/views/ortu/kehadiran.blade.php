@extends('layouts.ortu')

@section('title', 'Kehadiran Siswa')

@push('styles')
<style>
    @keyframes fadeInUp {
        0% { opacity: 0; transform: translateY(18px); }
        100% { opacity: 1; transform: translateY(0); }
    }
    .animate-fade-in-up {
        opacity: 0;
        animation: fadeInUp 0.55s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    @keyframes popIn {
        0% { opacity: 0; transform: scale(0.94) translateY(12px); }
        100% { opacity: 1; transform: scale(1) translateY(0); }
    }
    .animate-pop-in {
        opacity: 0;
        animation: popIn 0.5s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    .card-hover-timbul {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    .card-hover-timbul:hover {
        transform: translateY(-4px);
        box-shadow: 0 14px 28px -8px rgba(15, 23, 42, 0.12);
    }
</style>
@endpush

@section('content')
    @php
        \Carbon\Carbon::setLocale('id');

        // 1. Data Siswa & Kelas yang Sedang Login
        $user = auth()->user();
        $userId = $user->id ?? 0;
        $namaSiswa = $user->name ?? 'Siswa';
        $kelasSiswa = $user->kelas ?? '6A';

        // 2. Filter Bulan & Tahun (Default Bulan & Tahun Saat Ini)
        $bulanDipilih = request('bulan', date('m'));
        $tahunDipilih = request('tahun', date('Y'));
        $tanggalFilterObj = \Carbon\Carbon::createFromDate((int) $tahunDipilih, (int) $bulanDipilih, 1);
        $labelBulanTahun = $tanggalFilterObj->translatedFormat('F Y');

        // 3. Cari Wali Kelas yang Mengajar di Kelas Tersebut
        $waliKelasUser = \App\Models\User::where('role', 'guru')
            ->where('wali_kelas', 'like', '%' . trim($kelasSiswa) . '%')
            ->first();

        if (!$waliKelasUser) {
            $jadwalWali = \App\Models\Jadwal::with('guru')
                ->whereHas('kelas', fn($q) => $q->where('nama_kelas', 'like', '%' . trim($kelasSiswa) . '%'))
                ->first();
            $namaWaliKelas = $jadwalWali && $jadwalWali->guru ? $jadwalWali->guru->name : 'Tim Pengajar SD Gembala Baik 1';
        } else {
            $namaWaliKelas = $waliKelasUser->name;
        }

        // 4. Ambil Data Absensi dari Database (Sinkron Data Guru & Admin)
        $riwayatAbsensi = collect();
        if (class_exists(\App\Models\Absensi::class)) {
            $absensiModel = new \App\Models\Absensi;
            $tableAbsensi = $absensiModel->getTable();

            if (\Illuminate\Support\Facades\Schema::hasTable($tableAbsensi)) {
                $query = \App\Models\Absensi::query();

                if (\Illuminate\Support\Facades\Schema::hasColumn($tableAbsensi, 'user_id')) {
                    $query->where('user_id', $userId);
                } elseif (\Illuminate\Support\Facades\Schema::hasColumn($tableAbsensi, 'siswa_id')) {
                    $query->where('siswa_id', $userId);
                }

                if (\Illuminate\Support\Facades\Schema::hasColumn($tableAbsensi, 'tanggal')) {
                    $query->whereMonth('tanggal', $bulanDipilih)
                          ->whereYear('tanggal', $tahunDipilih)
                          ->orderBy('tanggal', 'desc');
                } else {
                    $query->whereMonth('created_at', $bulanDipilih)
                          ->whereYear('created_at', $tahunDipilih)
                          ->orderBy('created_at', 'desc');
                }

                if (method_exists($absensiModel, 'jadwal')) {
                    $query->with(['jadwal.guru', 'jadwal.kelas']);
                }

                $riwayatAbsensi = $query->get();
            }
        }

        // 5. Hitung Rekapitulasi Status Kehadiran (Mulai dari 0 jika kosong)
        $totalHadir = $riwayatAbsensi->filter(fn($a) => in_array(strtolower(trim($a->status ?? '')), ['hadir', 'h']))->count();
        $totalSakit = $riwayatAbsensi->filter(fn($a) => in_array(strtolower(trim($a->status ?? '')), ['sakit', 's']))->count();
        $totalIzin  = $riwayatAbsensi->filter(fn($a) => in_array(strtolower(trim($a->status ?? '')), ['izin', 'i']))->count();
        $totalAlfa  = $riwayatAbsensi->filter(fn($a) => in_array(strtolower(trim($a->status ?? '')), ['alfa', 'alpha', 'alpa', 'a', 'tanpa keterangan']))->count();

        $totalPertemuan = $totalHadir + $totalSakit + $totalIzin + $totalAlfa;
        $persentaseHadir = $totalPertemuan > 0 ? round(($totalHadir / $totalPertemuan) * 100) : 0;

        // 6. Pisahkan Riwayat Ketidakhadiran (Sakit, Izin, Alfa)
        $riwayatTidakHadir = $riwayatAbsensi->filter(function ($a) {
            $st = strtolower(trim($a->status ?? ''));
            return !in_array($st, ['hadir', 'h', '']);
        })->values();

        // Daftar Bulan Bahasa Indonesia untuk Dropdown Filter
        $daftarBulan = [
            '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
            '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
            '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
        ];
    @endphp

<div class="max-w-7xl mx-auto space-y-6" x-data="{ tabRiwayat: 'semua' }">

    <!-- ========================================================= -->
    <!-- HEADER HALAMAN & FILTER BULAN                             -->
    <!-- ========================================================= -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 animate-fade-in-up" style="animation-delay: 50ms;">
        <div>
            <h1 class="text-2xl lg:text-3xl font-black text-slate-800 tracking-tight">Rekap Kehadiran Anak</h1>
            <p class="text-sm text-slate-500 font-medium mt-1">
                Pantau absensi <strong class="text-slate-700">{{ $namaSiswa }}</strong> (Kelas <strong class="text-amber-600">{{ $kelasSiswa }}</strong>) bulan <strong class="text-slate-700">{{ $labelBulanTahun }}</strong>.
            </p>
        </div>

        <!-- Kanan: Info Wali Kelas & Form Filter Bulan/Tahun -->
        <div class="flex flex-wrap items-center gap-3">
            <div class="bg-white border border-slate-200/80 px-4 py-2 rounded-2xl shadow-sm flex items-center gap-2.5 text-xs">
                <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <i class="fas fa-chalkboard-teacher"></i>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Wali Kelas {{ $kelasSiswa }}</p>
                    <p class="font-extrabold text-slate-700">{{ $namaWaliKelas }}</p>
                </div>
            </div>

            <form method="GET" action="{{ url('/ortu/kehadiran') }}" class="flex items-center gap-2 bg-white p-1.5 rounded-2xl border border-slate-200/80 shadow-sm">
                <select name="bulan" onchange="this.form.submit()" class="text-xs font-extrabold text-slate-700 bg-slate-50 hover:bg-amber-50 border-0 rounded-xl px-3 py-2 focus:ring-2 focus:ring-amber-500 cursor-pointer">
                    @foreach($daftarBulan as $kodeBulan => $namaBulan)
                        <option value="{{ $kodeBulan }}" {{ $bulanDipilih == $kodeBulan ? 'selected' : '' }}>
                            {{ $namaBulan }}
                        </option>
                    @endforeach
                </select>

                <select name="tahun" onchange="this.form.submit()" class="text-xs font-extrabold text-slate-700 bg-slate-50 hover:bg-amber-50 border-0 rounded-xl px-3 py-2 focus:ring-2 focus:ring-amber-500 cursor-pointer">
                    @for($thn = date('Y') - 1; $thn <= date('Y') + 1; $thn++)
                        <option value="{{ $thn }}" {{ $tahunDipilih == $thn ? 'selected' : '' }}>
                            {{ $thn }}
                        </option>
                    @endfor
                </select>
            </form>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- 4 KARTU STATISTIK REKAP KEHADIRAN                         -->
    <!-- ========================================================= -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <!-- Kartu Hadir -->
        <div class="bg-gradient-to-br from-emerald-50 to-green-50/70 border border-emerald-200/80 rounded-3xl p-6 text-center shadow-sm card-hover-timbul animate-pop-in" style="animation-delay: 120ms;">
            <p class="text-xs font-black text-emerald-700 uppercase tracking-wider">Hadir</p>
            <div class="mt-2 flex items-baseline justify-center gap-1.5"
                 x-data="{ count: 0, target: {{ $totalHadir }}, init() { if(this.target === 0) return; let step = Math.max(1, Math.ceil(this.target / 20)); let t = setInterval(() => { this.count += step; if(this.count >= this.target) { this.count = this.target; clearInterval(t); } }, 30); } }">
                <span class="text-4xl font-black text-emerald-800" x-text="count">{{ $totalHadir }}</span>
                <span class="text-sm font-bold text-emerald-600">Hari</span>
            </div>
            <p class="text-[11px] font-bold text-emerald-600/80 mt-2">
                Tingkat Kehadiran: {{ $persentaseHadir }}%
            </p>
        </div>

        <!-- Kartu Sakit -->
        <div class="bg-gradient-to-br from-amber-50 to-yellow-50/70 border border-amber-200/80 rounded-3xl p-6 text-center shadow-sm card-hover-timbul animate-pop-in" style="animation-delay: 200ms;">
            <p class="text-xs font-black text-amber-700 uppercase tracking-wider">Sakit</p>
            <div class="mt-2 flex items-baseline justify-center gap-1.5"
                 x-data="{ count: 0, target: {{ $totalSakit }}, init() { if(this.target === 0) return; let step = Math.max(1, Math.ceil(this.target / 20)); let t = setInterval(() => { this.count += step; if(this.count >= this.target) { this.count = this.target; clearInterval(t); } }, 30); } }">
                <span class="text-4xl font-black text-amber-800" x-text="count">{{ $totalSakit }}</span>
                <span class="text-sm font-bold text-amber-600">Hari</span>
            </div>
            <p class="text-[11px] font-bold text-amber-600/80 mt-2">
                Dengan Keterangan Sakit
            </p>
        </div>

        <!-- Kartu Izin -->
        <div class="bg-gradient-to-br from-blue-50 to-indigo-50/70 border border-blue-200/80 rounded-3xl p-6 text-center shadow-sm card-hover-timbul animate-pop-in" style="animation-delay: 280ms;">
            <p class="text-xs font-black text-blue-700 uppercase tracking-wider">Izin</p>
            <div class="mt-2 flex items-baseline justify-center gap-1.5"
                 x-data="{ count: 0, target: {{ $totalIzin }}, init() { if(this.target === 0) return; let step = Math.max(1, Math.ceil(this.target / 20)); let t = setInterval(() => { this.count += step; if(this.count >= this.target) { this.count = this.target; clearInterval(t); } }, 30); } }">
                <span class="text-4xl font-black text-blue-800" x-text="count">{{ $totalIzin }}</span>
                <span class="text-sm font-bold text-blue-600">Hari</span>
            </div>
            <p class="text-[11px] font-bold text-blue-600/80 mt-2">
                Izin Resmi Wali Murid
            </p>
        </div>

        <!-- Kartu Alfa -->
        <div class="bg-gradient-to-br from-rose-50 to-red-50/70 border border-rose-200/80 rounded-3xl p-6 text-center shadow-sm card-hover-timbul animate-pop-in" style="animation-delay: 360ms;">
            <p class="text-xs font-black text-rose-700 uppercase tracking-wider">Alfa / Tanpa Ket.</p>
            <div class="mt-2 flex items-baseline justify-center gap-1.5"
                 x-data="{ count: 0, target: {{ $totalAlfa }}, init() { if(this.target === 0) return; let step = Math.max(1, Math.ceil(this.target / 20)); let t = setInterval(() => { this.count += step; if(this.count >= this.target) { this.count = this.target; clearInterval(t); } }, 30); } }">
                <span class="text-4xl font-black text-rose-800" x-text="count">{{ $totalAlfa }}</span>
                <span class="text-sm font-bold text-rose-600">Hari</span>
            </div>
            <p class="text-[11px] font-bold text-rose-600/80 mt-2">
                Tanpa Keterangan
            </p>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- TABEL RIWAYAT KEHADIRAN (POSISI TOMBOL SUDAH DITUKAR)     -->
    <!-- ========================================================= -->
    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm overflow-hidden animate-fade-in-up" style="animation-delay: 420ms;">
        
        <!-- Header Tabel & Tab Switcher -->
        <div class="p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <i class="fas fa-clipboard-list"></i>
                </div>
                <div>
                    <h2 class="text-base font-black text-slate-800">Log Kehadiran & Ketidakhadiran</h2>
                    <p class="text-xs text-slate-400 font-medium">Data terintegrasi dari absensi kelas oleh Guru Mapel & Admin Sekolah</p>
                </div>
            </div>

            <!-- Posisi Tombol Sudah Ditukar: Semua Absensi (Kiri) & Riwayat Ketidakhadiran (Kanan) -->
            <div class="inline-flex bg-slate-100 p-1 rounded-xl self-start sm:self-auto">
                <button type="button"
                    @click="tabRiwayat = 'semua'"
                    :class="tabRiwayat === 'semua' ? 'bg-white text-amber-600 shadow-sm' : 'text-slate-500 hover:text-slate-700'"
                    class="px-4 py-2 rounded-lg text-xs font-extrabold transition-all">
                    Semua Absensi ({{ $riwayatAbsensi->count() }})
                </button>
                <button type="button"
                    @click="tabRiwayat = 'tidak_hadir'"
                    :class="tabRiwayat === 'tidak_hadir' ? 'bg-white text-amber-600 shadow-sm' : 'text-slate-500 hover:text-slate-700'"
                    class="px-4 py-2 rounded-lg text-xs font-extrabold transition-all">
                    Riwayat Ketidakhadiran ({{ $riwayatTidakHadir->count() }})
                </button>
            </div>
        </div>

        <!-- TAB 1: SEMUA RIWAYAT ABSENSI (TERMASUK HADIR) -->
        <div x-show="tabRiwayat === 'semua'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
            @if($riwayatAbsensi->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-100 text-[11px] font-black text-slate-400 uppercase tracking-wider bg-slate-50/50">
                                <th class="py-4 px-6">Tanggal</th>
                                <th class="py-4 px-6">Mata Pelajaran / Sumber</th>
                                <th class="py-4 px-6">Status</th>
                                <th class="py-4 px-6">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @foreach($riwayatAbsensi as $absen)
                                @php
                                    $tglObj = \Carbon\Carbon::parse($absen->tanggal ?? $absen->created_at);
                                    $statusRaw = strtolower(trim($absen->status ?? ''));
                                    $badgeClass = 'bg-emerald-100 text-emerald-700 border border-emerald-200';
                                    $labelStatus = 'Hadir';

                                    if (in_array($statusRaw, ['sakit', 's'])) {
                                        $badgeClass = 'bg-amber-100 text-amber-700 border border-amber-200';
                                        $labelStatus = 'Sakit';
                                    } elseif (in_array($statusRaw, ['izin', 'i'])) {
                                        $badgeClass = 'bg-blue-100 text-blue-700 border border-blue-200';
                                        $labelStatus = 'Izin';
                                    } elseif (in_array($statusRaw, ['alfa', 'alpha', 'alpa', 'a', 'tanpa keterangan'])) {
                                        $badgeClass = 'bg-rose-100 text-rose-700 border border-rose-200';
                                        $labelStatus = 'Alfa';
                                    }

                                    $sumberLabel = 'Absensi Harian (Admin / Wali Kelas)';
                                    $penginputNama = $namaWaliKelas;
                                    if (isset($absen->jadwal) && $absen->jadwal) {
                                        $mapelObj = \App\Models\MataPelajaran::find($absen->jadwal->mapel_id);
                                        $sumberLabel = $mapelObj ? $mapelObj->nama_mapel : 'Mata Pelajaran';
                                        $penginputNama = $absen->jadwal->guru->name ?? 'Guru Pengampu';
                                    }
                                @endphp
                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    <td class="py-4 px-6 font-extrabold text-slate-700 whitespace-nowrap">
                                        {{ $tglObj->translatedFormat('l, d M Y') }}
                                    </td>
                                    <td class="py-4 px-6">
                                        <p class="font-extrabold text-slate-700">{{ $sumberLabel }}</p>
                                        <p class="text-[11px] text-slate-400 font-semibold">Oleh: {{ $penginputNama }}</p>
                                    </td>
                                    <td class="py-4 px-6 whitespace-nowrap">
                                        <span class="px-3 py-1 rounded-full text-[11px] font-black {{ $badgeClass }}">
                                            {{ $labelStatus }}
                                        </span>
                                    </td>
                                    <td class="py-4 px-6 text-slate-600 font-medium">
                                        {{ $absen->keterangan ?? $absen->catatan ?? ($labelStatus === 'Hadir' ? 'Hadir mengikuti pembelajaran' : '-') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-12 text-center text-slate-400">
                    <i class="fas fa-calendar-times text-3xl mb-2 text-slate-300 block"></i>
                    <p class="text-sm font-extrabold text-slate-600">Belum Ada Data Absensi</p>
                    <p class="text-xs text-slate-400 mt-1">
                        Data kehadiran bulan {{ $labelBulanTahun }} belum diinput oleh Guru maupun Admin.
                    </p>
                </div>
            @endif
        </div>

        <!-- TAB 2: RIWAYAT KETIDAKHADIRAN (SAKIT, IZIN, ALFA) -->
        <div x-show="tabRiwayat === 'tidak_hadir'" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
            @if($riwayatTidakHadir->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-100 text-[11px] font-black text-slate-400 uppercase tracking-wider bg-slate-50/50">
                                <th class="py-4 px-6">Tanggal</th>
                                <th class="py-4 px-6">Mata Pelajaran / Sumber</th>
                                <th class="py-4 px-6">Status</th>
                                <th class="py-4 px-6">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @foreach($riwayatTidakHadir as $absen)
                                @php
                                    $tglObj = \Carbon\Carbon::parse($absen->tanggal ?? $absen->created_at);
                                    $statusRaw = strtolower(trim($absen->status ?? ''));
                                    $badgeClass = 'bg-slate-100 text-slate-600';
                                    $labelStatus = ucfirst($absen->status ?? '-');

                                    if (in_array($statusRaw, ['sakit', 's'])) {
                                        $badgeClass = 'bg-amber-100 text-amber-700 border border-amber-200';
                                        $labelStatus = 'Sakit';
                                    } elseif (in_array($statusRaw, ['izin', 'i'])) {
                                        $badgeClass = 'bg-blue-100 text-blue-700 border border-blue-200';
                                        $labelStatus = 'Izin';
                                    } elseif (in_array($statusRaw, ['alfa', 'alpha', 'alpa', 'a', 'tanpa keterangan'])) {
                                        $badgeClass = 'bg-rose-100 text-rose-700 border border-rose-200';
                                        $labelStatus = 'Alfa';
                                    }

                                    $sumberLabel = 'Absensi Harian (Admin / Wali Kelas)';
                                    $penginputNama = $namaWaliKelas;
                                    if (isset($absen->jadwal) && $absen->jadwal) {
                                        $mapelObj = \App\Models\MataPelajaran::find($absen->jadwal->mapel_id);
                                        $sumberLabel = $mapelObj ? $mapelObj->nama_mapel : 'Mata Pelajaran';
                                        $penginputNama = $absen->jadwal->guru->name ?? 'Guru Pengampu';
                                    }
                                @endphp
                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    <td class="py-4 px-6 font-extrabold text-slate-700 whitespace-nowrap">
                                        {{ $tglObj->translatedFormat('l, d M Y') }}
                                    </td>
                                    <td class="py-4 px-6">
                                        <p class="font-extrabold text-slate-700">{{ $sumberLabel }}</p>
                                        <p class="text-[11px] text-slate-400 font-semibold">Oleh: {{ $penginputNama }}</p>
                                    </td>
                                    <td class="py-4 px-6 whitespace-nowrap">
                                        <span class="px-3 py-1 rounded-full text-[11px] font-black {{ $badgeClass }}">
                                            {{ $labelStatus }}
                                        </span>
                                    </td>
                                    <td class="py-4 px-6 text-slate-600 font-medium">
                                        {{ $absen->keterangan ?? $absen->catatan ?? 'Tidak ada catatan tambahan.' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-12 text-center text-slate-400">
                    <div class="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-500 flex items-center justify-center text-2xl mx-auto mb-3">
                        <i class="fas fa-award"></i>
                    </div>
                    <p class="text-sm font-extrabold text-slate-700">Tidak Ada Catatan Ketidakhadiran</p>
                    <p class="text-xs text-slate-400 mt-1">
                        Ananda <strong>{{ $namaSiswa }}</strong> tidak memiliki catatan Sakit, Izin, maupun Alfa pada bulan {{ $labelBulanTahun }}.
                    </p>
                </div>
            @endif
        </div>
    </div>

</div>
@endsection
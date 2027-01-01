@extends('layouts.admin')

@section('content')
<!-- Header Dasbor -->
<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <div class="flex flex-wrap items-center gap-3 mb-1">
            <h1 class="text-3xl font-black text-slate-800 tracking-tight">Selamat Datang, Administrator 👋</h1>
            @if(isset($ta_aktif) && $ta_aktif)
                <a href="{{ route('admin.tahun-akademik') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-xs font-extrabold transition-colors"
                   title="Kelola Tahun Akademik & Semester">
                    <i class="fas fa-calendar-check text-[11px]"></i>
                    TA. {{ $ta_aktif->nama_tahun }} ({{ $ta_aktif->semester }})
                </a>
            @endif
        </div>
        <p class="text-slate-500 text-sm font-medium mt-1">Pantau dan kelola seluruh aktivitas E-Learning pada periode akademik aktif hari ini.</p>
    </div>

    <!-- Komponen Jam Digital WIB -->
    <div class="bg-white text-slate-800 px-5 py-3.5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center gap-4 shrink-0">
        <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center border border-blue-100">
            <i class="far fa-clock text-lg animate-pulse"></i>
        </div>
        <div>
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-0.5">Waktu Indonesia Barat</p>
            <div id="jam-wib" class="text-xl font-black text-blue-600 font-mono tracking-tight">00:00:00</div>
        </div>
    </div>
</div>

<!-- Grid Kartu Statistik (Dapat Diklik) -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <!-- Total Guru -->
    <a href="{{ route('admin.guru') }}" class="bg-white p-6 rounded-3xl border border-blue-100 shadow-sm hover:shadow-md hover:border-blue-300 transition-all group cursor-pointer block">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Guru</p>
                <h3 class="text-3xl font-black text-slate-800 mt-2">{{ $total_guru ?? 0 }}</h3>
                <p class="text-[11px] font-semibold text-blue-600 mt-1">{{ $total_mapel ?? 0 }} Mata Pelajaran</p>
            </div>
            <div class="w-14 h-14 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-2xl shadow-sm border border-blue-100 group-hover:scale-105 transition-transform">
                <i class="fas fa-chalkboard-teacher"></i>
            </div>
        </div>
    </a>

    <!-- Total Siswa Aktif -->
    <a href="{{ route('admin.siswa', ['status' => 'aktif']) }}" class="bg-white p-6 rounded-3xl border border-emerald-100 shadow-sm hover:shadow-md hover:border-emerald-300 transition-all group cursor-pointer block">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Siswa Aktif</p>
                <h3 class="text-3xl font-black text-slate-800 mt-2">{{ $total_siswa ?? 0 }}</h3>
                <p class="text-[11px] font-semibold text-emerald-600 mt-1">
                    {{ ($total_alumni ?? 0) > 0 ? $total_alumni . ' Alumni Terdata' : 'Seluruh Tingkat Aktif' }}
                </p>
            </div>
            <div class="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl shadow-sm border border-emerald-100 group-hover:scale-105 transition-transform">
                <i class="fas fa-user-graduate"></i>
            </div>
        </div>
    </a>

    <!-- Total Kelas & Jadwal Semester Aktif -->
    <a href="{{ route('admin.jadwal') }}" class="bg-white p-6 rounded-3xl border border-purple-100 shadow-sm hover:shadow-md hover:border-purple-300 transition-all group cursor-pointer block">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Kelas &amp; Jadwal Aktif</p>
                <h3 class="text-3xl font-black text-slate-800 mt-2">{{ $total_kelas ?? 0 }} <span class="text-sm font-bold text-slate-400">Kelas</span></h3>
                <p class="text-[11px] font-semibold text-purple-600 mt-1">{{ $total_jadwal_aktif ?? 0 }} Sesi Jadwal Semester Ini</p>
            </div>
            <div class="w-14 h-14 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center text-2xl shadow-sm border border-purple-100 group-hover:scale-105 transition-transform">
                <i class="fas fa-school"></i>
            </div>
        </div>
    </a>

    <!-- Kunjungan Hari Ini -->
    <div class="bg-white p-6 rounded-3xl border border-amber-100 shadow-sm hover:shadow-md transition-all group">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Kunjungan (Hari Ini)</p>
                <h3 class="text-3xl font-black text-slate-800 mt-2">{{ $kunjungan ?? 0 }}</h3>
                <p class="text-[11px] font-semibold text-amber-600 mt-1">{{ now('Asia/Jakarta')->translatedFormat('d M Y') }}</p>
            </div>
            <div class="w-14 h-14 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-2xl shadow-sm border border-amber-100 group-hover:scale-105 transition-transform">
                <i class="fas fa-chart-line"></i>
            </div>
        </div>
    </div>
</div>

<!-- Layout Utama Bagian Tengah -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <div class="lg:col-span-2 space-y-8">

        <!-- SECTION 1: DATA TENAGA PENDIDIK TERBARU -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 overflow-hidden">
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="text-lg font-black text-slate-800 flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-sm border border-blue-100"><i class="fas fa-chalkboard-teacher"></i></span>
                        Tenaga Pendidik Terbaru
                    </h3>
                    <p class="text-xs text-slate-400 mt-1">Daftar guru yang terdaftar dalam sistem.</p>
                </div>
                <a href="{{ route('admin.guru') }}" class="text-xs font-bold text-blue-600 hover:text-blue-700 bg-blue-50 px-4 py-2 rounded-xl transition-all flex items-center gap-1.5 border border-blue-100">
                    Lihat Semua &rarr;
                </a>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-slate-100">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-slate-600 text-[11px] uppercase tracking-wider border-b border-slate-100">
                            <th class="py-3.5 px-4 font-extrabold">Profil Guru</th>
                            <th class="py-3.5 px-4 font-extrabold">Mata Pelajaran</th>
                            <th class="py-3.5 px-4 font-extrabold text-center">Wali Kelas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse($guru_terbaru ?? [] as $guru)
                            @php
                                $inisialGuru = mb_strtoupper(mb_substr(trim((string) $guru->name), 0, 1)) ?: 'G';
                            @endphp
                            <tr class="hover:bg-blue-50/30 transition-colors">
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-3">
                                        @if(!empty($guru->foto))
                                            <div class="relative w-10 h-10 rounded-full overflow-hidden border border-slate-200 shadow-sm shrink-0">
                                                <img src="{{ asset('storage/' . ltrim((string) $guru->foto, '/')) }}" alt="{{ $guru->name }}" class="w-full h-full object-cover"
                                                     onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');">
                                                <span class="hidden w-full h-full bg-blue-100 text-blue-600 font-bold flex items-center justify-center text-xs">
                                                    {{ $inisialGuru }}
                                                </span>
                                            </div>
                                        @else
                                            <div class="w-10 h-10 rounded-full bg-blue-100 text-blue-600 font-bold flex items-center justify-center text-xs border border-blue-200 shrink-0">
                                                {{ $inisialGuru }}
                                            </div>
                                        @endif
                                        <div>
                                            <p class="font-bold text-slate-800 text-xs">{{ $guru->name }}</p>
                                            <p class="text-[10px] text-slate-400 font-mono">{{ $guru->username }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-xs font-bold text-slate-700">
                                    {{ $guru->mata_pelajaran ?? 'Belum Diatur' }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if(!empty($guru->wali_kelas))
                                        <span class="inline-block bg-purple-50 text-purple-600 text-[10px] font-black px-3 py-1 rounded-full border border-purple-100">
                                            Kelas {{ trim((string) preg_replace('/^kelas\s*/i', '', trim((string) $guru->wali_kelas))) }}
                                        </span>
                                    @else
                                        <span class="text-[11px] text-slate-400 italic">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-8 text-center text-slate-400 text-xs">
                                    <i class="fas fa-user-slash text-2xl mb-2 opacity-30 block"></i>
                                    Belum ada data guru yang terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- SECTION 2: DATA SISWA & WALI MURID TERBARU -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 overflow-hidden">
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="text-lg font-black text-slate-800 flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm border border-emerald-100"><i class="fas fa-user-graduate"></i></span>
                        Siswa &amp; Wali Murid Aktif Terbaru
                    </h3>
                    <p class="text-xs text-slate-400 mt-1">Daftar siswa aktif yang terdaftar di sistem.</p>
                </div>
                <a href="{{ route('admin.siswa', ['status' => 'aktif']) }}" class="text-xs font-bold text-emerald-600 hover:text-emerald-700 bg-emerald-50 px-4 py-2 rounded-xl transition-all flex items-center gap-1.5 border border-emerald-100">
                    Lihat Semua &rarr;
                </a>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-slate-100">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-slate-600 text-[11px] uppercase tracking-wider border-b border-slate-100">
                            <th class="py-3.5 px-4 font-extrabold">Nama Siswa &amp; Wali</th>
                            <th class="py-3.5 px-4 font-extrabold">NISN / Username</th>
                            <th class="py-3.5 px-4 font-extrabold text-center">Kelas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse($siswa_terbaru ?? [] as $siswa)
                            @php
                                $inisialSiswa = mb_strtoupper(mb_substr(trim((string) $siswa->name), 0, 1)) ?: 'S';
                                $kelasClean   = trim((string) preg_replace('/^kelas\s*/i', '', trim((string) ($siswa->kelas ?? '')))) ?: '-';
                                $subInfo = !empty($siswa->nama_ortu)
                                    ? 'Wali: ' . $siswa->nama_ortu
                                    : (!empty($siswa->no_hp)
                                        ? $siswa->no_hp
                                        : (!str_ends_with(strtolower((string) $siswa->email), '@siswa.gempi.local') ? $siswa->email : 'Akun Siswa Aktif'));
                            @endphp
                            <tr class="hover:bg-emerald-50/30 transition-colors">
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-600 font-bold flex items-center justify-center text-xs border border-emerald-200 shrink-0">
                                            {{ $inisialSiswa }}
                                        </div>
                                        <div>
                                            <p class="font-bold text-slate-800 text-xs">{{ $siswa->name }}</p>
                                            <p class="text-[10px] text-slate-400">{{ $subInfo }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-xs font-mono font-extrabold text-slate-700">
                                    {{ $siswa->username }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="inline-block bg-blue-50 text-blue-600 text-[10px] font-black px-3 py-1 rounded-full border border-blue-100">
                                        Kelas {{ $kelasClean }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-8 text-center text-slate-400 text-xs">
                                    <i class="fas fa-users-slash text-2xl mb-2 opacity-30 block"></i>
                                    Belum ada data siswa aktif yang terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- SECTION 3: PENGUMUMAN -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6">
            <div class="flex items-center justify-between mb-5">
                <h3 class="text-lg font-black text-slate-800 flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-sm border border-amber-100"><i class="fas fa-bullhorn"></i></span>
                    Pengumuman Sekolah
                </h3>
                <a href="{{ route('admin.pengumuman') }}" class="text-xs font-bold text-amber-600 hover:text-amber-700 bg-amber-50 px-4 py-2 rounded-xl transition-all border border-amber-100">
                    Lihat Semua &rarr;
                </a>
            </div>

            <div class="space-y-4">
                @forelse($pengumuman_terbaru ?? [] as $pengumuman)
                    <div class="p-4 rounded-2xl bg-amber-50/40 border border-amber-200/60 hover:border-amber-300 transition-all shadow-sm">
                        <div class="flex items-center justify-between mb-1.5">
                            <span class="bg-amber-500 text-white text-[10px] font-black px-2.5 py-0.5 rounded-full uppercase tracking-wider shadow-sm">
                                {{ $pengumuman->kategori }}
                            </span>
                            <span class="text-[10px] text-slate-400 font-bold">
                                {{ optional($pengumuman->created_at)->diffForHumans() ?? '-' }}
                            </span>
                        </div>
                        <h4 class="font-extrabold text-slate-800 text-sm mb-1">{{ $pengumuman->judul }}</h4>
                        <p class="text-xs text-slate-600 line-clamp-2 leading-relaxed">{{ $pengumuman->isi }}</p>
                    </div>
                @empty
                    <div class="py-8 text-center text-slate-400 text-xs">
                        <i class="fas fa-inbox text-3xl mb-2 opacity-30 block"></i>
                        Belum ada pengumuman yang diterbitkan.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Aksi Cepat -->
    <div class="space-y-6">
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6">
            <h3 class="text-lg font-black text-slate-800 mb-5 flex items-center gap-2">
                <i class="fas fa-bolt text-amber-500"></i> Aksi Cepat
            </h3>

            <div class="space-y-3">
                <!-- Pengaturan Tahun Akademik -->
                <a href="{{ route('admin.tahun-akademik') }}" class="w-full bg-blue-50 hover:bg-blue-600 hover:text-white text-blue-700 font-bold py-3.5 px-4 rounded-2xl text-xs transition-all border border-blue-100 flex items-center justify-between group shadow-sm">
                    <span class="flex items-center gap-2.5">
                        <i class="fas fa-calendar-check text-base group-hover:scale-110 transition-transform"></i> Pengaturan Tahun Akademik
                    </span>
                    <i class="fas fa-chevron-right text-[10px] opacity-60"></i>
                </a>

                <!-- Pengaturan Mata Pelajaran -->
                <a href="{{ route('admin.mapel') }}" class="w-full bg-indigo-50 hover:bg-indigo-600 hover:text-white text-indigo-700 font-bold py-3.5 px-4 rounded-2xl text-xs transition-all border border-indigo-100 flex items-center justify-between group shadow-sm">
                    <span class="flex items-center gap-2.5">
                        <i class="fas fa-book text-base group-hover:scale-110 transition-transform"></i> Pengaturan Mata Pelajaran
                    </span>
                    <i class="fas fa-chevron-right text-[10px] opacity-60"></i>
                </a>

                <div class="border-t border-slate-100 my-2"></div>

                <a href="{{ route('admin.guru') }}" class="w-full bg-blue-50 hover:bg-blue-600 hover:text-white text-blue-700 font-bold py-3.5 px-4 rounded-2xl text-xs transition-all border border-blue-100 flex items-center justify-between group">
                    <span class="flex items-center gap-2.5">
                        <i class="fas fa-user-plus text-base group-hover:scale-110 transition-transform"></i> Tambah / Kelola Guru
                    </span>
                    <i class="fas fa-chevron-right text-[10px] opacity-60"></i>
                </a>

                <a href="{{ route('admin.siswa') }}" class="w-full bg-emerald-50 hover:bg-emerald-600 hover:text-white text-emerald-700 font-bold py-3.5 px-4 rounded-2xl text-xs transition-all border border-emerald-100 flex items-center justify-between group">
                    <span class="flex items-center gap-2.5">
                        <i class="fas fa-user-graduate text-base group-hover:scale-110 transition-transform"></i> Kelola Siswa &amp; Kenaikan Kelas
                    </span>
                    <i class="fas fa-chevron-right text-[10px] opacity-60"></i>
                </a>

                <a href="{{ route('admin.kelas') }}" class="w-full bg-purple-50 hover:bg-purple-600 hover:text-white text-purple-700 font-bold py-3.5 px-4 rounded-2xl text-xs transition-all border border-purple-100 flex items-center justify-between group">
                    <span class="flex items-center gap-2.5">
                        <i class="fas fa-school text-base group-hover:scale-110 transition-transform"></i> Manajemen Kelas
                    </span>
                    <i class="fas fa-chevron-right text-[10px] opacity-60"></i>
                </a>

                <a href="{{ route('admin.jadwal') }}" class="w-full bg-amber-50 hover:bg-amber-500 hover:text-white text-amber-800 font-bold py-3.5 px-4 rounded-2xl text-xs transition-all border border-amber-100 flex items-center justify-between group">
                    <span class="flex items-center gap-2.5">
                        <i class="fas fa-calendar-alt text-base group-hover:scale-110 transition-transform"></i> Jadwal Pelajaran
                    </span>
                    <i class="fas fa-chevron-right text-[10px] opacity-60"></i>
                </a>

                <a href="{{ route('admin.pengumuman') }}" class="w-full bg-rose-50 hover:bg-rose-600 hover:text-white text-rose-700 font-bold py-3.5 px-4 rounded-2xl text-xs transition-all border border-rose-100 flex items-center justify-between group">
                    <span class="flex items-center gap-2.5">
                        <i class="fas fa-bullhorn text-base group-hover:scale-110 transition-transform"></i> Buat Pengumuman
                    </span>
                    <i class="fas fa-chevron-right text-[10px] opacity-60"></i>
                </a>

                <div class="pt-4 border-t border-slate-100 mt-4">
                    <a href="{{ route('admin.backup') }}" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold py-3.5 px-4 rounded-2xl text-xs transition-all flex items-center justify-center gap-2 shadow-md shadow-emerald-600/20 text-center">
                        <i class="fas fa-database"></i> Backup Database (.json)
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function updateWIBClock() {
        const now = new Date();
        const options = { timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false };
        const formatter = new Intl.DateTimeFormat('id-ID', options);
        const timeString = formatter.format(now).replace(/\./g, ':');
        const jamElement = document.getElementById('jam-wib');
        if (jamElement) {
            jamElement.innerText = timeString + ' WIB';
        }
    }
    setInterval(updateWIBClock, 1000);
    updateWIBClock();
</script>
@endpush
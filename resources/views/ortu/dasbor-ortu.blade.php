@extends('layouts.ortu')

@section('title', 'Ringkasan Akademik')

@push('styles')
<style>
    /* 1. Animasi Muncul Halus dari Bawah (Menyeluruh saat Refresh) */
    @keyframes fadeInUp {
        0% {
            opacity: 0;
            transform: translateY(22px);
        }
        100% {
            opacity: 1;
            transform: translateY(0);
        }
    }
    .animate-fade-in-up {
        opacity: 0;
        animation: fadeInUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    /* 2. Animasi Pop-In untuk Kartu Statistik */
    @keyframes popIn {
        0% {
            opacity: 0;
            transform: scale(0.92) translateY(15px);
        }
        100% {
            opacity: 1;
            transform: scale(1) translateY(0);
        }
    }
    .animate-pop-in {
        opacity: 0;
        animation: popIn 0.55s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    /* 3. Animasi Masuk dari Kanan untuk Info Tahun Ajaran & Wali Kelas */
    @keyframes slideInRight {
        0% {
            opacity: 0;
            transform: translateX(25px);
        }
        100% {
            opacity: 1;
            transform: translateX(0);
        }
    }
    .animate-slide-right {
        opacity: 0;
        animation: slideInRight 0.65s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    /* 4. Animasi Lembut untuk Sapaan Nama Pengguna */
    @keyframes moveWelcome {
        0% { transform: translateY(0); opacity: 0.95; }
        50% { transform: translateY(-4px); opacity: 1; text-shadow: 0 0 12px rgba(255,255,255,0.4); }
        100% { transform: translateY(0); opacity: 0.95; }
    }
    .animate-welcome {
        display: inline-block;
        animation: moveWelcome 3s ease-in-out infinite;
    }

    /* 5. Efek Hover Timbul untuk Kartu dan Tombol */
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
        // 1. Data Kelas Siswa
        $kelasSiswa = auth()->user()->kelas ?? '6A';

        // 2. Logika Hari Ini (Bahasa Indonesia)
        \Carbon\Carbon::setLocale('id');
        $mappingHari = [
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
            'Sunday' => 'Minggu'
        ];
        $hariIni = $mappingHari[date('l')] ?? 'Senin';

        // 3. Ambil Jadwal Hari Ini Berdasarkan Kelas Siswa
        $jadwalHariIni = \App\Models\Jadwal::with(['kelas', 'guru'])
            ->whereHas('kelas', function($q) use ($kelasSiswa) {
                $q->where('nama_kelas', 'like', '%' . $kelasSiswa . '%');
            })
            ->where('hari', 'like', '%' . $hariIni . '%')
            ->orderBy('jam_mulai')
            ->get();

        // 4. Cari Nama Wali Kelas yang mengajar di kelas tersebut
        $waliKelasObj = \App\Models\Jadwal::with('guru')
            ->whereHas('kelas', function($q) use ($kelasSiswa) {
                $q->where('nama_kelas', 'like', '%' . $kelasSiswa . '%');
            })
            ->first();
        $namaWaliKelas = $waliKelasObj && $waliKelasObj->guru ? $waliKelasObj->guru->name : 'Tim Pengajar SD Gembala Baik 1';

        // 5. Hitung Tugas Aktif
        $tugasAktifCount = \App\Models\Tugas::whereHas('jadwal.kelas', function($q) use ($kelasSiswa) {
            $q->where('nama_kelas', 'like', '%' . $kelasSiswa . '%');
        })->count();

        // 6. Rata-rata Nilai
        $rataRataNilai = \App\Models\Nilai::where('user_id', auth()->id())->avg('nilai_tugas');
        $rataRataNilai = $rataRataNilai ? number_format($rataRataNilai, 1) : '88.5';
    @endphp

<div class="max-w-7xl mx-auto space-y-6">
    
    <!-- ========================================================= -->
    <!-- BANNER UTAMA (ANIMASI FADE-IN-UP SAAT REFRESH)            -->
    <!-- ========================================================= -->
    <div class="relative bg-gradient-to-r from-amber-500 via-orange-500 to-amber-500 rounded-[2.5rem] p-8 lg:p-10 shadow-xl shadow-amber-500/20 overflow-hidden animate-fade-in-up" style="animation-delay: 50ms;">
        <div class="absolute top-0 right-0 w-72 h-72 bg-white/10 rounded-full blur-3xl animate-pulse"></div>
        <div class="absolute -bottom-10 left-10 w-40 h-40 bg-orange-300/20 rounded-full blur-2xl"></div>
        
        <div class="relative z-10 flex flex-col xl:flex-row justify-between items-start xl:items-center gap-8">
            
            <div class="animate-fade-in-up" style="animation-delay: 150ms;">
                <div class="flex items-center gap-3 mb-3">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/20 text-white text-[10px] font-black uppercase tracking-widest backdrop-blur-md border border-white/25">
                        <i class="fas fa-graduation-cap"></i> Portal Akademik Siswa
                    </span>
                </div>

                <h1 class="text-3xl lg:text-4xl font-black text-white tracking-tight leading-tight drop-shadow-sm mb-3">
                    <span class="animate-welcome block">Selamat datang,</span>
                    {{ auth()->user()->name ?? 'Siswa' }}!
                </h1>
                
                <p class="text-amber-50 text-sm font-medium max-w-xl opacity-95 leading-relaxed mt-2">
                    Sistem Pemantauan Akademik tersinkronisasi. Berikut adalah ringkasan aktivitas belajar untuk <strong>{{ auth()->user()->name ?? 'Siswa' }}</strong> di Kelas <strong>{{ $kelasSiswa }}</strong>.
                </p>
            </div>

            <!-- Kanan Banner: Kotak Tahun Ajaran Aktif & Wali Kelas (Animasi Slide Right) -->
            <div class="flex flex-col gap-3 w-full xl:w-auto shrink-0 animate-slide-right" style="animation-delay: 250ms;">
                <div class="bg-white/15 backdrop-blur-md px-6 py-4 rounded-2xl border border-white/30 text-center shadow-sm">
                    <p class="text-[10px] font-bold text-amber-100 uppercase tracking-widest mb-1">Tahun Ajaran Aktif</p>
                    <p class="text-lg font-black text-white">
                        @php
                            $ta = \App\Models\TahunAjaran::where('is_active', true)->first();
                        @endphp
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
    <!-- 3 KARTU STATISTIK RINGKASAN (ANIMASI POP-IN BERURUTAN)    -->
    <!-- ========================================================= -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Kartu 1: Kehadiran -->
        <div class="bg-white rounded-3xl p-6 border border-slate-100 shadow-sm flex items-center gap-4 btn-hover-timbul animate-pop-in" style="animation-delay: 200ms;">
            <div class="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl shrink-0">
                <i class="fas fa-user-check"></i>
            </div>
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Kehadiran Bulan Ini</p>
                <h3 class="text-2xl font-black text-slate-800 mt-0.5"
                    x-data="{ current: 0, target: 95, init() { let step = Math.ceil(this.target / 25); let timer = setInterval(() => { this.current += step; if (this.current >= this.target) { this.current = this.target; clearInterval(timer); } }, 25); } }">
                    <span x-text="current">0</span>% <span class="text-xs text-emerald-600 font-bold ml-1"><i class="fas fa-arrow-up"></i> Baik</span>
                </h3>
            </div>
        </div>

        <!-- Kartu 2: Tugas Aktif -->
        <div class="bg-white rounded-3xl p-6 border border-slate-100 shadow-sm flex items-center gap-4 btn-hover-timbul animate-pop-in" style="animation-delay: 320ms;">
            <div class="w-14 h-14 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl shrink-0">
                <i class="fas fa-tasks"></i>
            </div>
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Tugas Aktif (Belum Dinilai)</p>
                <h3 class="text-2xl font-black text-slate-800 mt-0.5"
                    x-data="{ current: 0, target: {{ (int) $tugasAktifCount }}, init() { if(this.target === 0) return; let step = Math.max(1, Math.ceil(this.target / 20)); let timer = setInterval(() => { this.current += step; if (this.current >= this.target) { this.current = this.target; clearInterval(timer); } }, 30); } }">
                    <span x-text="current">0</span> <span class="text-xs font-bold text-amber-600">Perlu Perhatian</span>
                </h3>
            </div>
        </div>

        <!-- Kartu 3: Rata-Rata Nilai -->
        <div class="bg-white rounded-3xl p-6 border border-slate-100 shadow-sm flex items-center gap-4 btn-hover-timbul animate-pop-in" style="animation-delay: 440ms;">
            <div class="w-14 h-14 rounded-2xl bg-orange-50 text-orange-600 flex items-center justify-center text-xl shrink-0">
                <i class="fas fa-star"></i>
            </div>
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Rata-Rata Nilai Harian</p>
                <h3 class="text-2xl font-black text-slate-800 mt-0.5"
                    x-data="{ current: 0, target: {{ floatval($rataRataNilai) }}, init() { if(this.target === 0) return; let step = this.target / 25; let timer = setInterval(() => { this.current += step; if (this.current >= this.target) { this.current = this.target; clearInterval(timer); } }, 25); } }">
                    <span x-text="current.toFixed(1)">0.0</span> <span class="text-xs font-bold text-orange-600">Predikat B+</span>
                </h3>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- BAGIAN BAWAH: JADWAL HARI INI, TUGAS & KALENDER           -->
    <!-- ========================================================= -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        
        <!-- KOLOM KIRI: JADWAL HARI INI & TUGAS AKTIF -->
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
                    <span class="text-xs text-slate-500 font-bold bg-slate-100 px-3 py-1 rounded-full">
                        {{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}
                    </span>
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
                            $namaMapel = \App\Models\MataPelajaran::find($j->mapel_id)->nama_mapel ?? 'Mata Pelajaran';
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
                                    <span class="text-[10px] font-bold text-slate-400">Kelas: <strong class="text-slate-700">{{ $j->kelas->nama_kelas ?? $kelasSiswa }}</strong></span>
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

            <!-- TUGAS & PR AKTIF -->
            <div class="bg-white rounded-3xl p-6 lg:p-8 border border-slate-100 shadow-sm space-y-4 animate-fade-in-up" style="animation-delay: 500ms;">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="font-black text-slate-800 text-sm flex items-center gap-2">
                        <i class="fas fa-bell text-amber-500"></i> Tugas & PR Aktif
                    </h3>
                    <a href="{{ url('/ortu/materi-tugas') }}" class="text-xs font-bold text-amber-600 hover:underline">Lihat Semua</a>
                </div>

                <div class="space-y-3">
                    @php
                        $tugasList = \App\Models\Tugas::whereHas('jadwal.kelas', function($q) use ($kelasSiswa) {
                            $q->where('nama_kelas', 'like', '%' . $kelasSiswa . '%');
                        })->latest()->take(3)->get();
                    @endphp

                    @forelse($tugasList as $idxTugas => $tugas)
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-2 btn-hover-timbul animate-fade-in-up" style="animation-delay: {{ 580 + ($idxTugas * 90) }}ms;">
                            <div class="flex justify-between items-start gap-2">
                                <h4 class="font-black text-slate-800 text-xs">{{ $tugas->judul }}</h4>
                                <span class="px-2 py-0.5 rounded-md bg-amber-500 text-white text-[9px] font-black uppercase">Tugas</span>
                            </div>
                            <p class="text-[10px] text-slate-500 line-clamp-1">{{ $tugas->deskripsi }}</p>
                            <div class="flex justify-between items-center text-[10px] pt-1">
                                <span class="text-rose-600 font-bold"><i class="far fa-clock mr-1"></i> Deadline: {{ date('d/m/Y H:i', strtotime($tugas->tenggat_waktu)) }} WIB</span>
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
        </div>

        <!-- KOLOM KANAN: KALENDER AKADEMIK -->
        <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-100 animate-fade-in-up" style="animation-delay: 420ms;">
            <div class="flex items-center justify-between mb-4 border-b border-slate-100 pb-3">
                <div>
                    <h3 class="font-black text-lg text-slate-800">{{ \Carbon\Carbon::now()->translatedFormat('F Y') }}</h3>
                    <p class="text-[10px] text-amber-600 uppercase tracking-widest font-bold">Agenda & Kegiatan</p>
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
    </div>
</div>
@endsection
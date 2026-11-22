@extends('layouts.guru')

@section('title', 'Dasbor Guru')

@push('styles')
<style>
    /* Animasi Bergerak Halus untuk Teks "Selamat datang" */
    @keyframes moveWelcome {
        0% { transform: translateX(0); opacity: 0.95; }
        50% { transform: translateX(12px); opacity: 1; text-shadow: 0 0 15px rgba(255,255,255,0.5); }
        100% { transform: translateX(0); opacity: 0.95; }
    }
    .animate-welcome {
        display: inline-block;
        animation: moveWelcome 3.5s ease-in-out infinite;
    }

    /* Animasi Melayang untuk Ikon Kosong */
    @keyframes float {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-10px); }
    }
    .animate-float {
        animation: float 3s ease-in-out infinite;
    }

    /* Animasi Muncul Halus */
    @keyframes fadeInUp {
        0% { opacity: 0; transform: translateY(15px); }
        100% { opacity: 1; transform: translateY(0); }
    }
    .animate-fade-in-up {
        opacity: 0;
        animation: fadeInUp 0.6s ease-out forwards;
    }

    .hide-scrollbar::-webkit-scrollbar { display: none; }
    .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

    /* Tombol Outline (Buka Kelas & Materi) */
    .btn-outline-green {
        background-color: transparent;
        border: 1px solid #059669;
        color: #059669;
    }
    .btn-outline-green:hover {
        background-color: #059669;
        color: white;
    }
    
    .btn-outline-blue {
        background-color: transparent;
        border: 1px solid #2563eb;
        color: #2563eb;
    }
    .btn-outline-blue:hover {
        background-color: #2563eb;
        color: white;
    }
</style>
@endpush

@section('content')
    @php
        // 1. MENGAMBIL DATA JADWAL OTOMATIS
        if (!isset($jadwals)) {
            $jadwals = \App\Models\Jadwal::with('kelas', 'guru')->where('guru_id', auth()->user()->id)->get();
        }

        // 2. LOGIKA HARI INI
        $mappingHari = ['Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'];
        $hariIni = $mappingHari[date('l')] ?? 'Senin';
        
        // 3. MENGHITUNG STATISTIK DASBOR
        $totalKelasDiajar = collect($jadwals)->pluck('kelas_id')->unique()->count();
        $jadwalHariIni = collect($jadwals)->where('hari', $hariIni)->sortBy('jam_mulai');
        $sesiHariIni = $jadwalHariIni->count();

        // 4. MENGHITUNG TOTAL SISWA DI KELAS YANG DIAJAR
        $kelasDiajar = collect($jadwals)->pluck('kelas.nama_kelas')->filter()->unique();
        if ($kelasDiajar->count() > 0) {
            $totalSiswa = \App\Models\User::where('role', 'ortu')->whereIn('kelas', $kelasDiajar)->count();
        } else {
            $totalSiswa = 0;
        }

        // 5. PENGUMUMAN
        if(!isset($pengumuman)) {
            $pengumuman = \Illuminate\Support\Facades\Schema::hasTable('pengumuman')  
                ? \App\Models\Pengumuman::latest()->take(3)->get() 
                : collect(); 
        }
    @endphp

    <div class="max-w-7xl mx-auto space-y-6">

        <!-- ========================================================= -->
        <!-- BANNER SELAMAT DATANG                                     -->
        <!-- ========================================================= -->
        <div class="relative bg-gradient-to-r from-blue-600 via-blue-500 to-indigo-600 rounded-[2.5rem] p-8 lg:p-10 shadow-xl shadow-blue-600/20 overflow-hidden group">
            <div class="absolute top-0 right-0 w-72 h-72 bg-white/10 rounded-full blur-3xl animate-pulse"></div>
            <div class="absolute -bottom-10 left-10 w-40 h-40 bg-indigo-300/20 rounded-full blur-2xl"></div>
            
            <div class="relative z-10 flex flex-col xl:flex-row justify-between items-start xl:items-center gap-8">
                
                <div class="animate-fade-in-up">
                    <div class="flex items-center gap-3 mb-3">
                        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/20 text-white text-[10px] font-black uppercase tracking-widest backdrop-blur-md border border-white/20">
                            <i class="fas fa-chalkboard-teacher"></i> Portal Pembelajaran
                        </span>
                    </div>

                    <h1 class="text-3xl lg:text-4xl font-black text-white tracking-tight leading-tight drop-shadow-sm mb-3">
                        <span class="animate-welcome block">Selamat datang,</span>
                        {{ auth()->user()->name ?? 'Guru' }}!
                    </h1>
                    
                    <p class="text-blue-50 text-sm font-medium max-w-xl opacity-90 leading-relaxed mt-2">
                        Sistem Manajemen Pembelajaran (LMS) tersinkronisasi. Berikut adalah ringkasan aktivitas akademik Anda pada semester ini.
                    </p>
                </div>

                <!-- Kartu Informasi Statistik -->
                <div class="flex flex-wrap sm:flex-nowrap gap-3 w-full xl:w-auto animate-fade-in-up" style="animation-delay: 150ms;">
                    <a href="{{ route('guru.jadwal') }}" class="flex-1 min-w-[120px] bg-white/10 backdrop-blur-md border border-white/20 rounded-2xl p-4 flex flex-col items-center justify-center text-center relative overflow-hidden transition-all hover:bg-white/20 hover:-translate-y-1 hover:shadow-lg cursor-pointer">
                        <h4 class="text-3xl font-black text-white mb-1 drop-shadow-md">{{ $sesiHariIni }}</h4>
                        <p class="text-[10px] font-bold text-blue-100 uppercase tracking-widest">Sesi Hari Ini</p>
                    </a>

                    <a href="{{ route('guru.jadwal') }}" class="flex-1 min-w-[120px] bg-white/10 backdrop-blur-md border border-white/20 rounded-2xl p-4 flex flex-col items-center justify-center text-center transition-all hover:bg-white/20 hover:-translate-y-1 hover:shadow-lg cursor-pointer">
                        <h4 class="text-3xl font-black text-white mb-1 drop-shadow-md">{{ $totalKelasDiajar }}</h4>
                        <p class="text-[10px] font-bold text-blue-100 uppercase tracking-widest">Total Kelas</p>
                    </a>

                    <a href="{{ route('guru.siswa') }}" class="flex-1 min-w-[120px] bg-white/10 backdrop-blur-md border border-white/20 rounded-2xl p-4 flex flex-col items-center justify-center text-center transition-all hover:bg-white/20 hover:-translate-y-1 hover:shadow-lg cursor-pointer">
                        <h4 class="text-3xl font-black text-white mb-1 drop-shadow-md">{{ $totalSiswa }}</h4>
                        <p class="text-[9px] font-bold text-blue-100 uppercase tracking-widest px-2 leading-tight">Total Siswa<br>Yang Diajar</p>
                    </a>
                </div>
            </div>
        </div>

        <!-- ========================================================= -->
        <!-- PINTASAN MENU CEPAT                                       -->
        <!-- ========================================================= -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 animate-fade-in-up" style="animation-delay: 200ms;">
            <a href="{{ route('guru.jadwal') }}" class="p-5 rounded-3xl bg-white hover:bg-blue-50/50 border border-slate-100 hover:border-blue-100 shadow-sm transition-all duration-300 flex items-center gap-5 group hover:-translate-y-1">
                <div class="w-14 h-14 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center shadow-inner group-hover:scale-110 transition-transform duration-300">
                    <i class="fas fa-book-open text-xl"></i>
                </div>
                <div>
                    <h4 class="font-black text-slate-800 text-base mb-0.5">Siapkan Materi Kelas</h4>
                    <p class="text-xs text-slate-500 font-medium">Unggah bahan ajar untuk pertemuan kelas</p>
                </div>
                <i class="fas fa-chevron-right ml-auto text-slate-300 group-hover:text-blue-500 transition-colors"></i>
            </a>
            
            <a href="{{ route('guru.siswa') }}" class="p-5 rounded-3xl bg-white hover:bg-emerald-50/50 border border-slate-100 hover:border-emerald-100 shadow-sm transition-all duration-300 flex items-center gap-5 group hover:-translate-y-1">
                <div class="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center shadow-inner group-hover:scale-110 transition-transform duration-300">
                    <i class="fas fa-clipboard-check text-xl"></i>
                </div>
                <div>
                    <h4 class="font-black text-slate-800 text-base mb-0.5">Siapkan / Periksa Tugas</h4>
                    <p class="text-xs text-slate-500 font-medium">Kelola penugasan dan evaluasi siswa</p>
                </div>
                <i class="fas fa-chevron-right ml-auto text-slate-300 group-hover:text-emerald-500 transition-colors"></i>
            </a>
        </div>

        <!-- ========================================================= -->
        <!-- BAGIAN BAWAH: JADWAL HARI INI & KALENDER                  -->
        <!-- ========================================================= -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            
            <!-- KOLOM KIRI (LEBAR): AGENDA & PENGUMUMAN -->
            <div class="lg:col-span-2 space-y-6">
                
                <!-- AGENDA KELAS HARI INI -->
                <div class="bg-white rounded-3xl p-6 lg:p-8 border border-slate-100 shadow-sm animate-fade-in-up" style="animation-delay: 250ms;">
                    <div class="flex items-center justify-between mb-6 border-b border-slate-100 pb-4">
                        <h2 class="text-lg font-black text-slate-800 flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shadow-inner">
                                <i class="fas fa-calendar-day"></i>
                            </div>
                            Agenda Kelas Anda ({{ $hariIni }})
                        </h2>
                        <a href="{{ route('guru.jadwal') }}" class="text-xs font-bold text-blue-600 hover:text-blue-800 flex items-center gap-1 transition-colors">
                            Kelola Jadwal <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>

                    @if($sesiHariIni > 0)
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            @foreach($jadwalHariIni as $jadwal)
                                @php
                                    $mulai = date('H:i', strtotime($jadwal->jam_mulai));
                                    $selesai = date('H:i', strtotime($jadwal->jam_selesai));
                                    $namaMapel = isset($jadwal->mata_pelajaran) ? $jadwal->mata_pelajaran : (\App\Models\MataPelajaran::find($jadwal->mapel_id)->nama_mapel ?? 'Belum Diatur');
                                    $namaKelas = $jadwal->kelas->nama_kelas ?? '-';
                                    
                                    // Ambil data siswa (bukan cuma angka)
                                    $siswaKelas = \App\Models\User::where('role', 'ortu')
                                                                   ->whereRaw('LOWER(kelas) = ?', [strtolower(trim($namaKelas))])
                                                                   ->orderBy('name', 'asc')
                                                                   ->get();
                                    $jumlahSiswa = $siswaKelas->count();
                                @endphp

                                <!-- KARTU JADWAL DENGAN X-DATA UNTUK MODAL -->
                                <div x-data="{ showModalSiswa: false }" class="bg-white rounded-[2rem] shadow-md border border-slate-100 flex flex-col h-full overflow-hidden group transform transition-transform duration-300 hover:-translate-y-2">
                                    
                                    <div class="bg-gradient-to-br from-blue-600 to-indigo-600 p-6 text-white relative overflow-hidden">
                                        <i class="fas fa-book-reader absolute -right-2 -bottom-4 text-7xl text-white opacity-10 pointer-events-none"></i>
                                        
                                        <div class="flex justify-between items-start mb-3 relative z-10">
                                            <h3 class="text-xl font-black uppercase tracking-tight drop-shadow-sm pr-4">{{ $namaMapel }}</h3>
                                            <span class="bg-white/20 text-white text-[10px] font-bold px-3 py-1 rounded-full shadow-sm flex items-center gap-1.5 border border-white/30 shrink-0 uppercase">
                                                <i class="fas fa-calendar-day"></i> {{ $hariIni }}
                                            </span>
                                        </div>
                                        
                                        <div class="flex items-center justify-between mt-2 relative z-10">
                                            <p class="text-xs font-medium flex items-center gap-2 opacity-90 text-blue-50">
                                                <i class="fas fa-layer-group"></i> Kelas: <span class="font-black text-white">{{ $namaKelas }}</span>
                                            </p>
                                            
                                            <!-- TOMBOL BADGE SISWA -->
                                            <button type="button" @click="showModalSiswa = true" class="cursor-pointer px-2.5 py-1 rounded-lg bg-white/20 hover:bg-white/30 text-white text-[10px] font-bold border border-white/10 flex items-center gap-1 transition-colors">
                                                <i class="fas fa-users"></i> {{ $jumlahSiswa }} Siswa
                                            </button>
                                        </div>
                                    </div>

                                    <div class="px-6 py-5 flex-1 space-y-4 text-xs bg-white text-slate-500 relative z-10">
                                        <div class="flex justify-between items-center border-b border-dashed border-slate-100 pb-3">
                                            <span class="flex items-center gap-2 font-bold"><i class="far fa-clock w-4 text-center text-slate-400"></i> Jam:</span>
                                            <span class="font-black text-blue-600 text-[13px]">{{ $mulai }} - {{ $selesai }} WIB</span>
                                        </div>
                                        <div class="flex justify-between items-start border-b border-dashed border-slate-100 pb-3">
                                            <span class="flex items-center gap-2 font-bold whitespace-nowrap mt-0.5"><i class="far fa-user w-4 text-center text-slate-400"></i> Guru:</span>
                                            <span class="font-extrabold text-slate-700 uppercase text-right leading-tight">{{ auth()->user()->name ?? '-' }}</span>
                                        </div>
                                        <div class="flex justify-between items-center">
                                            <span class="flex items-center gap-2 font-bold"><i class="far fa-building w-4 text-center text-slate-400"></i> Ruang:</span>
                                            <span class="font-extrabold text-slate-700 uppercase">Ruang Kelas {{ $namaKelas }}</span>
                                        </div>
                                    </div>

                                    <div class="px-6 pb-6 mt-auto bg-white relative z-10 space-y-2.5">
                                        <a href="{{ url('guru/jadwal/'.$jadwal->id.'/absensi?mode=harian&tanggal='.date('Y-m-d')) }}" 
                                           class="block w-full py-2.5 rounded-xl font-bold text-xs transition-colors duration-200 text-center btn-outline-green flex items-center justify-center gap-2">
                                            <i class="fas fa-sign-in-alt"></i> Buka Kelas / Absen
                                        </a>
                                        <a href="{{ url('guru/jadwal/'.$jadwal->id.'/materi-tugas') }}" 
                                           class="block w-full py-2.5 rounded-xl font-bold text-xs transition-colors duration-200 text-center btn-outline-blue flex items-center justify-center gap-2">
                                            <i class="fas fa-folder-open"></i> Kelola Materi & Tugas
                                        </a>
                                    </div>

                                    <!-- MODAL DAFTAR SISWA (MUNCUL SAAT TOMBOL DIKLIK) -->
                                    <template x-teleport="body">
                                        <div x-show="showModalSiswa" style="display: none;" class="fixed inset-0 z-[999] flex items-center justify-center text-left">
                                            <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" @click="showModalSiswa = false" x-transition.opacity></div>
                                            
                                            <div class="bg-white rounded-3xl shadow-xl w-full max-w-[500px] mx-4 relative z-10 overflow-hidden flex flex-col max-h-[90vh]" x-transition.scale.origin.center>
                                                <div class="p-8 pb-4 flex flex-col flex-1 overflow-hidden">
                                                    
                                                    <!-- Modal Header -->
                                                    <div class="flex justify-between items-center mb-6">
                                                        <div class="flex items-center gap-3">
                                                            <div class="w-10 h-10 rounded-full bg-blue-50 text-blue-500 flex items-center justify-center shrink-0">
                                                                <i class="fas fa-user-friends"></i>
                                                            </div>
                                                            <div>
                                                                <h3 class="font-black text-slate-800 text-lg">Daftar Siswa</h3>
                                                                <p class="text-xs text-slate-500 font-medium">Kelas {{ $namaKelas }} • {{ $jumlahSiswa }} Siswa</p>
                                                            </div>
                                                        </div>
                                                        <button type="button" @click="showModalSiswa = false" class="text-slate-400 bg-slate-100 hover:bg-slate-200 w-8 h-8 rounded-full flex items-center justify-center transition-colors">
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                    </div>
                                                    
                                                    <!-- Modal List Siswa -->
                                                    <div class="overflow-y-auto hide-scrollbar flex-1 space-y-3">
                                                        @if($jumlahSiswa > 0)
                                                            @foreach($siswaKelas as $index => $siswa)
                                                                <div class="flex items-center justify-between p-4 rounded-2xl border border-slate-100 shadow-sm">
                                                                    <div class="flex items-center gap-4">
                                                                        <div class="w-7 h-7 rounded-full bg-blue-50 text-blue-600 font-bold text-xs flex items-center justify-center shrink-0">
                                                                            {{ $index + 1 }}
                                                                        </div>
                                                                        <div>
                                                                            <p class="font-extrabold text-slate-800 text-[13px] leading-tight">{{ $siswa->name }}</p>
                                                                            <p class="text-[11px] text-slate-400 mt-0.5">{{ $siswa->username ?? 'Siswa' }}</p>
                                                                        </div>
                                                                    </div>
                                                                    <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-600 border border-emerald-100 text-[10px] font-bold tracking-wider">AKTIF</span>
                                                                </div>
                                                            @endforeach
                                                        @else
                                                            <div class="text-center py-8">
                                                                <i class="fas fa-users-slash text-3xl text-slate-200 mb-2 block"></i>
                                                                <p class="text-sm font-bold text-slate-500">Belum ada data siswa.</p>
                                                            </div>
                                                        @endif
                                                    </div>

                                                    <!-- Modal Footer -->
                                                    <div class="pt-6 flex justify-end">
                                                        <button type="button" @click="showModalSiswa = false" class="px-6 py-2.5 bg-slate-800 hover:bg-slate-900 text-white font-bold text-[13px] rounded-xl transition-colors shadow-sm">
                                                            Tutup Daftar
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                    <!-- End Modal -->

                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="flex flex-col items-center justify-center py-6 px-4">
                            <div class="w-24 h-24 mb-4 rounded-full bg-slate-50 border-2 border-slate-100 flex items-center justify-center animate-float shadow-inner">
                                <i class="fas fa-mug-hot text-4xl text-slate-300"></i>
                            </div>
                            <h3 class="text-xl font-black text-slate-800 tracking-tight mb-2">Hari Libur Mengajar</h3>
                            <p class="text-sm font-medium text-slate-500 text-center max-w-sm">Anda tidak memiliki alokasi waktu mengajar hari ini. Silakan gunakan menu pintasan di atas untuk mengelola materi atau tugas Anda.</p>
                        </div>
                    @endif
                </div>

                @if(isset($pengumuman) && count($pengumuman) > 0)
                <div class="bg-white rounded-3xl p-6 lg:p-8 border border-slate-100 shadow-sm animate-fade-in-up" style="animation-delay: 350ms;">
                    <div class="flex items-center justify-between mb-6 border-b border-slate-100 pb-4">
                        <h2 class="text-lg font-black text-slate-800 flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center shadow-inner">
                                <i class="fas fa-bullhorn"></i>
                            </div>
                            Pengumuman Terbaru
                        </h2>
                    </div>
                    
                    <div class="space-y-4">
                        @foreach($pengumuman as $p)
                            <div class="p-5 rounded-2xl bg-slate-50 border border-slate-100 hover:border-amber-200 transition-colors">
                                <div class="flex items-start gap-4">
                                    <div class="w-10 h-10 rounded-full bg-white flex-shrink-0 flex items-center justify-center shadow-sm text-amber-500 text-lg">
                                        <i class="fas fa-bell animate-pulse"></i>
                                    </div>
                                    <div>
                                        <h4 class="font-bold text-slate-800 text-sm mb-1">{{ $p->judul }}</h4>
                                        <p class="text-xs text-slate-500 leading-relaxed mb-2">{{ Str::limit($p->konten, 120) }}</p>
                                        <span class="text-[10px] font-bold text-slate-400 bg-white px-2 py-1 rounded-md border border-slate-100 shadow-sm">
                                            <i class="far fa-clock mr-1 text-amber-500"></i> {{ \Carbon\Carbon::parse($p->created_at)->translatedFormat('d M Y - H:i') }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>

            <!-- KOLOM KANAN: KALENDER AKADEMIK -->
            <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-100 animate-fade-in-up" style="animation-delay: 300ms;">
                <div class="flex items-center justify-between mb-4 border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="font-black text-lg text-slate-800">{{ \Carbon\Carbon::now()->translatedFormat('F Y') }}</h3>
                        <p class="text-[10px] text-blue-500 uppercase tracking-widest font-bold">Agenda & Kegiatan</p>
                    </div>
                    <a href="https://sdgembalabaik1ptk.sch.id/kalender-akademik" target="_blank" class="bg-blue-50 hover:bg-blue-100 text-blue-600 px-3 py-1.5 rounded-lg text-[10px] font-black uppercase tracking-wider transition-colors border border-blue-100">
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
                    $dayOfWeek = $dayOfWeek == 0 ? 7 : $dayOfWeek; // Convert Sunday(0) to 7
                    $currentDay = \Carbon\Carbon::now()->day;
                @endphp
                
                <div class="grid grid-cols-7 gap-1 text-center text-xs font-bold text-slate-600">
                    @for($i = 1; $i < $dayOfWeek; $i++)
                        <div class="py-2"></div>
                    @endfor
                    
                    @for($i = 1; $i <= $endOfMonth->day; $i++)
                        @if($i == $currentDay)
                            <div class="py-2 bg-blue-600 text-white rounded-full shadow-md">{{ $i }}</div>
                        @else
                            <div class="py-2 hover:bg-slate-100 rounded-full cursor-pointer transition-colors">{{ $i }}</div>
                        @endif
                    @endfor
                </div>
            </div>
        </div>
    </div>
@endsection
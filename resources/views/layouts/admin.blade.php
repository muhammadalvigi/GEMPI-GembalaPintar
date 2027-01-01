<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GEMPI Gembala Pintar | Sistem E-Learning SD Gembala Baik 1</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        [x-cloak] { display: none !important; }
        #sidebar a.w-12, #sidebar button.w-12 { padding-left: 0; padding-right: 0; }
        .hide-scrollbar::-webkit-scrollbar { display: none; }
        .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
    @stack('styles')
</head>

<body class="bg-slate-50 text-slate-800 antialiased flex h-screen overflow-hidden relative" x-data="{ sidebarOpen: true, sidebarHovered: false }">

    <!-- Animasi Toast Global -->
    <div id="toast-container" class="fixed top-6 left-1/2 -translate-x-1/2 z-[100] flex flex-col items-center gap-4 pointer-events-none w-full px-4">
        @if (session('success'))
            <div id="toast-success" class="transform -translate-y-10 scale-95 opacity-0 transition-all duration-500 ease-out bg-white border-b-4 border-emerald-500 shadow-2xl rounded-2xl p-4 md:p-5 flex items-start gap-4 w-full md:w-[400px] pointer-events-auto">
                <div class="bg-emerald-100 rounded-full p-2.5 text-emerald-500 flex-shrink-0 mt-0.5"><i class="fas fa-check-circle text-xl"></i></div>
                <div class="flex-1">
                    <h4 class="text-gray-800 font-extrabold text-sm mb-1">Berhasil!</h4>
                    <p class="text-gray-500 text-xs font-medium">{{ session('success') }}</p>
                </div>
                <button type="button" onclick="closeToast('toast-success')" class="text-gray-300 hover:text-gray-600 transition-colors"><i class="fas fa-times"></i></button>
            </div>
        @endif
    </div>

    <!-- SIDEBAR FIXED DI KIRI -->
    <aside id="sidebar" @mouseenter="sidebarHovered = true" @mouseleave="sidebarHovered = false" :style="(sidebarOpen || sidebarHovered) ? 'width:18rem' : 'width:85px'" style="width:18rem" class="bg-white border-r border-slate-200/80 h-screen flex flex-col justify-between shrink-0 shadow-sm z-30 transition-[width] duration-300 ease-in-out relative overflow-hidden">
        
        <div class="flex flex-col h-full overflow-hidden">
            <!-- Header Logo Sidebar -->
            <div class="p-5 border-b border-slate-100 flex items-center gap-3.5 bg-gradient-to-r from-blue-50/50 to-indigo-50/30 shrink-0 h-20 transition-all duration-300" :class="(sidebarOpen || sidebarHovered) ? 'justify-start px-5' : 'justify-center px-0'">
                <img src="{{ asset('logogb1.png') }}" alt="Logo SD Gembala Baik 1" class="w-11 h-11 object-contain drop-shadow-sm shrink-0">
                <div x-show="sidebarOpen || sidebarHovered" class="whitespace-nowrap transition-opacity duration-200">
                    <h2 class="font-black text-base text-slate-800 tracking-tight leading-snug">SD Gembala Baik 1</h2>
                    <p class="text-[11px] font-bold text-blue-600 tracking-wider uppercase">Portal Administrator</p>
                </div>
            </div>

            <!-- List Menu Navigasi -->
            <div class="py-4 space-y-4 mt-2 flex-1 overflow-y-auto hide-scrollbar">
                
                <!-- 1. DASBOR UTAMA -->
                <div>
                    <p x-show="sidebarOpen || sidebarHovered" class="px-6 text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Dasbor Utama</p>
                    <a href="{{ route('admin.dasbor') }}" class="group relative flex items-center font-bold text-sm transition-all duration-200 px-6 py-3 w-[92%] rounded-r-full gap-3.5 {{ request()->routeIs('admin.dasbor*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-600 hover:bg-slate-50 hover:text-blue-600' }}" :class="(sidebarOpen || sidebarHovered) ? 'px-6 py-3 w-[92%] rounded-r-full gap-3.5' : 'w-12 h-12 justify-center mx-auto rounded-2xl py-0'">
                        <i class="fas fa-home w-5 text-center {{ request()->routeIs('admin.dasbor*') ? 'text-white' : 'text-slate-400' }}"></i> 
                        <span x-show="sidebarOpen || sidebarHovered" class="whitespace-nowrap">Ringkasan Sistem</span>
                        <div x-show="!(sidebarOpen || sidebarHovered)" class="absolute left-full ml-4 px-3 py-2 bg-slate-800 text-white text-[11px] font-bold rounded-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all whitespace-nowrap z-50 shadow-xl">Ringkasan Sistem<div class="absolute right-full top-1/2 -translate-y-1/2 border-[5px] border-transparent border-r-slate-800"></div></div>
                    </a>
                </div>

                <!-- 2. MASTER DATA AKADEMIK -->
                <div>
                    <p x-show="sidebarOpen || sidebarHovered" class="px-6 text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Master Data Akademik</p>
                    <a href="{{ route('admin.tahun-akademik') }}" class="group relative flex items-center font-bold text-sm transition-all duration-200 px-6 py-3 w-[92%] rounded-r-full gap-3.5 mb-1 {{ request()->routeIs('admin.tahun-akademik*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-600 hover:bg-slate-50 hover:text-blue-600' }}" :class="(sidebarOpen || sidebarHovered) ? 'px-6 py-3 w-[92%] rounded-r-full gap-3.5' : 'w-12 h-12 justify-center mx-auto rounded-2xl py-0'">
                        <i class="fas fa-calendar-check w-5 text-center {{ request()->routeIs('admin.tahun-akademik*') ? 'text-white' : 'text-slate-400' }}"></i> 
                        <span x-show="sidebarOpen || sidebarHovered" class="whitespace-nowrap">Tahun Akademik</span>
                        <div x-show="!(sidebarOpen || sidebarHovered)" class="absolute left-full ml-4 px-3 py-2 bg-slate-800 text-white text-[11px] font-bold rounded-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all whitespace-nowrap z-50 shadow-xl">Tahun Akademik<div class="absolute right-full top-1/2 -translate-y-1/2 border-[5px] border-transparent border-r-slate-800"></div></div>
                    </a>
                    <a href="{{ route('admin.mapel') }}" class="group relative flex items-center font-bold text-sm transition-all duration-200 px-6 py-3 w-[92%] rounded-r-full gap-3.5 mb-1 {{ request()->routeIs('admin.mapel*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-600 hover:bg-slate-50 hover:text-blue-600' }}" :class="(sidebarOpen || sidebarHovered) ? 'px-6 py-3 w-[92%] rounded-r-full gap-3.5' : 'w-12 h-12 justify-center mx-auto rounded-2xl py-0'">
                        <i class="fas fa-book w-5 text-center {{ request()->routeIs('admin.mapel*') ? 'text-white' : 'text-slate-400' }}"></i> 
                        <span x-show="sidebarOpen || sidebarHovered" class="whitespace-nowrap">Mata Pelajaran</span>
                        <div x-show="!(sidebarOpen || sidebarHovered)" class="absolute left-full ml-4 px-3 py-2 bg-slate-800 text-white text-[11px] font-bold rounded-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all whitespace-nowrap z-50 shadow-xl">Mata Pelajaran<div class="absolute right-full top-1/2 -translate-y-1/2 border-[5px] border-transparent border-r-slate-800"></div></div>
                    </a>
                    <a href="{{ route('admin.kelas') }}" class="group relative flex items-center font-bold text-sm transition-all duration-200 px-6 py-3 w-[92%] rounded-r-full gap-3.5 {{ request()->routeIs('admin.kelas*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-600 hover:bg-slate-50 hover:text-blue-600' }}" :class="(sidebarOpen || sidebarHovered) ? 'px-6 py-3 w-[92%] rounded-r-full gap-3.5' : 'w-12 h-12 justify-center mx-auto rounded-2xl py-0'">
                        <i class="fas fa-school w-5 text-center {{ request()->routeIs('admin.kelas*') ? 'text-white' : 'text-slate-400' }}"></i> 
                        <span x-show="sidebarOpen || sidebarHovered" class="whitespace-nowrap">Manajemen Kelas</span>
                        <div x-show="!(sidebarOpen || sidebarHovered)" class="absolute left-full ml-4 px-3 py-2 bg-slate-800 text-white text-[11px] font-bold rounded-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all whitespace-nowrap z-50 shadow-xl">Manajemen Kelas<div class="absolute right-full top-1/2 -translate-y-1/2 border-[5px] border-transparent border-r-slate-800"></div></div>
                    </a>
                </div>

                <!-- 3. ENTITAS PENGGUNA -->
                <div>
                    <p x-show="sidebarOpen || sidebarHovered" class="px-6 text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Entitas Pengguna</p>
                    <a href="{{ route('admin.guru') }}" class="group relative flex items-center font-bold text-sm transition-all duration-200 px-6 py-3 w-[92%] rounded-r-full gap-3.5 mb-1 {{ request()->routeIs('admin.guru*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-600 hover:bg-slate-50 hover:text-blue-600' }}" :class="(sidebarOpen || sidebarHovered) ? 'px-6 py-3 w-[92%] rounded-r-full gap-3.5' : 'w-12 h-12 justify-center mx-auto rounded-2xl py-0'">
                        <i class="fas fa-chalkboard-teacher w-5 text-center {{ request()->routeIs('admin.guru*') ? 'text-white' : 'text-slate-400' }}"></i> 
                        <span x-show="sidebarOpen || sidebarHovered" class="whitespace-nowrap">Data Guru</span>
                        <div x-show="!(sidebarOpen || sidebarHovered)" class="absolute left-full ml-4 px-3 py-2 bg-slate-800 text-white text-[11px] font-bold rounded-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all whitespace-nowrap z-50 shadow-xl">Data Guru<div class="absolute right-full top-1/2 -translate-y-1/2 border-[5px] border-transparent border-r-slate-800"></div></div>
                    </a>
                    <a href="{{ route('admin.siswa') }}" class="group relative flex items-center font-bold text-sm transition-all duration-200 px-6 py-3 w-[92%] rounded-r-full gap-3.5 {{ request()->routeIs('admin.siswa*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-600 hover:bg-slate-50 hover:text-blue-600' }}" :class="(sidebarOpen || sidebarHovered) ? 'px-6 py-3 w-[92%] rounded-r-full gap-3.5' : 'w-12 h-12 justify-center mx-auto rounded-2xl py-0'">
                        <i class="fas fa-user-graduate w-5 text-center {{ request()->routeIs('admin.siswa*') ? 'text-white' : 'text-slate-400' }}"></i> 
                        <span x-show="sidebarOpen || sidebarHovered" class="whitespace-nowrap">Data Siswa & Ortu</span>
                        <div x-show="!(sidebarOpen || sidebarHovered)" class="absolute left-full ml-4 px-3 py-2 bg-slate-800 text-white text-[11px] font-bold rounded-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all whitespace-nowrap z-50 shadow-xl">Data Siswa & Ortu<div class="absolute right-full top-1/2 -translate-y-1/2 border-[5px] border-transparent border-r-slate-800"></div></div>
                    </a>
                </div>

                <!-- 4. KEGIATAN KBM & NILAI -->
                <div>
                    <p x-show="sidebarOpen || sidebarHovered" class="px-6 text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Kegiatan KBM & Nilai</p>
                    <a href="{{ route('admin.jadwal') }}" class="group relative flex items-center font-bold text-sm transition-all duration-200 px-6 py-3 w-[92%] rounded-r-full gap-3.5 mb-1 {{ request()->routeIs('admin.jadwal*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-600 hover:bg-slate-50 hover:text-blue-600' }}" :class="(sidebarOpen || sidebarHovered) ? 'px-6 py-3 w-[92%] rounded-r-full gap-3.5' : 'w-12 h-12 justify-center mx-auto rounded-2xl py-0'">
                        <i class="fas fa-calendar-alt w-5 text-center {{ request()->routeIs('admin.jadwal*') ? 'text-white' : 'text-slate-400' }}"></i> 
                        <span x-show="sidebarOpen || sidebarHovered" class="whitespace-nowrap">Jadwal Pelajaran</span>
                        <div x-show="!(sidebarOpen || sidebarHovered)" class="absolute left-full ml-4 px-3 py-2 bg-slate-800 text-white text-[11px] font-bold rounded-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all whitespace-nowrap z-50 shadow-xl">Jadwal Pelajaran<div class="absolute right-full top-1/2 -translate-y-1/2 border-[5px] border-transparent border-r-slate-800"></div></div>
                    </a>
                    
                    <a href="{{ route('admin.rapor.index') }}" class="group relative flex items-center font-bold text-sm transition-all duration-200 px-6 py-3 w-[92%] rounded-r-full gap-3.5 {{ request()->routeIs('admin.rapor.*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-600 hover:bg-slate-50 hover:text-blue-600' }}" :class="(sidebarOpen || sidebarHovered) ? 'px-6 py-3 w-[92%] rounded-r-full gap-3.5' : 'w-12 h-12 justify-center mx-auto rounded-2xl py-0'">
                        <i class="fas fa-file-signature w-5 text-center {{ request()->routeIs('admin.rapor.*') ? 'text-white' : 'text-slate-400' }}"></i> 
                        <span x-show="sidebarOpen || sidebarHovered" class="whitespace-nowrap">Data Nilai & Rapor</span>
                        
                        <span x-show="!(sidebarOpen || sidebarHovered)" class="absolute top-1 right-1 flex h-2.5 w-2.5">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-rose-500 border border-white"></span>
                        </span>
                        <div x-show="!(sidebarOpen || sidebarHovered)" class="absolute left-full ml-4 px-3 py-2 bg-slate-800 text-white text-[11px] font-bold rounded-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all whitespace-nowrap z-50 shadow-xl">Data Nilai & Rapor<div class="absolute right-full top-1/2 -translate-y-1/2 border-[5px] border-transparent border-r-slate-800"></div></div>
                    </a>
                </div>

                <!-- 5. SISTEM & UTILITAS -->
                <div>
                    <p x-show="sidebarOpen || sidebarHovered" class="px-6 text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Sistem & Utilitas</p>
                    <a href="{{ route('admin.pengumuman') }}" class="group relative flex items-center font-bold text-sm transition-all duration-200 px-6 py-3 w-[92%] rounded-r-full gap-3.5 {{ request()->routeIs('admin.pengumuman*') ? 'bg-blue-600 text-white shadow-lg shadow-blue-600/30' : 'text-slate-600 hover:bg-slate-50 hover:text-blue-600' }}" :class="(sidebarOpen || sidebarHovered) ? 'px-6 py-3 w-[92%] rounded-r-full gap-3.5' : 'w-12 h-12 justify-center mx-auto rounded-2xl py-0'">
                        <i class="fas fa-bullhorn w-5 text-center {{ request()->routeIs('admin.pengumuman*') ? 'text-white' : 'text-slate-400' }}"></i> 
                        <span x-show="sidebarOpen || sidebarHovered" class="whitespace-nowrap">Pengumuman</span>
                        <div x-show="!(sidebarOpen || sidebarHovered)" class="absolute left-full ml-4 px-3 py-2 bg-slate-800 text-white text-[11px] font-bold rounded-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all whitespace-nowrap z-50 shadow-xl">Pengumuman<div class="absolute right-full top-1/2 -translate-y-1/2 border-[5px] border-transparent border-r-slate-800"></div></div>
                    </a>
                </div>
            </div>

            <!-- Tombol Keluar Sistem -->
            <div class="p-4 border-t border-slate-100 bg-slate-50/50 shrink-0">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="group relative w-full flex items-center justify-center font-bold text-sm bg-rose-50 text-rose-600 hover:bg-rose-600 hover:text-white transition-all duration-200 border border-rose-100" :class="(sidebarOpen || sidebarHovered) ? 'px-4 py-3 rounded-2xl gap-2' : 'w-12 h-12 rounded-2xl mx-auto px-0'">
                        <i class="fas fa-sign-out-alt text-lg shrink-0"></i>
                        <span x-show="sidebarOpen || sidebarHovered" class="whitespace-nowrap">Keluar Sistem</span>
                        <div x-show="!(sidebarOpen || sidebarHovered)" class="absolute left-full ml-4 px-3 py-2 bg-rose-600 text-white text-[11px] font-bold rounded-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all whitespace-nowrap z-50 shadow-xl">Keluar Sistem<div class="absolute right-full top-1/2 -translate-y-1/2 border-[5px] border-transparent border-r-rose-600"></div></div>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- AREA UTAMA KANAN -->
    <div class="flex-1 flex flex-col h-screen min-w-0 overflow-hidden bg-slate-50 relative">
        <header class="h-20 bg-white border-b border-slate-200/80 px-8 flex items-center justify-between shrink-0 z-20 shadow-sm">
            <!-- Header Kiri dengan Tombol Hamburger Interaktif -->
            <div class="flex items-center gap-4">
                <button type="button" @click.stop="sidebarOpen = !sidebarOpen" class="w-10 h-10 flex items-center justify-center rounded-xl border border-slate-200/80 text-slate-500 hover:bg-slate-100 hover:text-blue-600 transition-all focus:outline-none shadow-sm">
                    <i class="fas fa-bars text-lg pointer-events-none"></i>
                </button>
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-ping hidden sm:block"></span>
                    <span class="bg-emerald-50 text-emerald-700 text-xs font-black px-3 py-1 rounded-full border border-emerald-200 uppercase tracking-wider hidden sm:block">Sistem Kendali Utama</span>
                    <!-- AMBIL DATA TAHUN AJARAN AKTIF -->
                    @php
                        $ta_aktif = \Illuminate\Support\Facades\Schema::hasTable('tahun_ajaran') 
                            ? \App\Models\TahunAjaran::where('is_active', true)->first() 
                            : null;
                    @endphp
                    
                    <!-- BADGE TAHUN AJARAN -->
                    <span class="bg-blue-50 text-blue-700 text-xs font-black px-3.5 py-1.5 rounded-full border border-blue-200 shadow-sm flex items-center gap-2 transition-all hidden md:flex ml-2">
                        <i class="fas fa-calendar-check text-blue-600"></i> 
                        @if($ta_aktif)
                            TA. {{ $ta_aktif->nama_tahun }} - Smt {{ $ta_aktif->semester }}
                        @else
                            <span class="text-rose-500 font-bold animate-pulse">Belum Diatur</span>
                        @endif
                    </span>
                </div>
            </div>

            @php
                $today = \Carbon\Carbon::today()->toDateString();
                // Diperlebar menjadi 7 hari terakhir agar data hasil percobaan sebelumnya tetap muncul
                $recentTime = \Carbon\Carbon::now()->subDays(7); 
                
                $kunjunganHariIni = \Illuminate\Support\Facades\Schema::hasTable('kunjungan') ? \Illuminate\Support\Facades\DB::table('kunjungan')->where('tanggal', $today)->count() : 0;
                $pengumumanTerbaru = \Illuminate\Support\Facades\Schema::hasTable('pengumuman') ? \Illuminate\Support\Facades\DB::table('pengumuman')->orderBy('created_at', 'desc')->take(5)->get() : collect();
                
                $guruTerbaru = \Illuminate\Support\Facades\DB::table('user')->where('role', 'guru')->where('created_at', '>=', $recentTime)->orderBy('created_at', 'desc')->take(3)->get();
                $siswaTerbaru = \Illuminate\Support\Facades\DB::table('user')->where('role', 'ortu')->where('created_at', '>=', $recentTime)->orderBy('created_at', 'desc')->take(3)->get();
                $kelasTerbaru = \Illuminate\Support\Facades\DB::table('kelas')->where('created_at', '>=', $recentTime)->orderBy('created_at', 'desc')->take(3)->get();
                $jadwalTerbaru = \Illuminate\Support\Facades\DB::table('jadwal')->where('created_at', '>=', $recentTime)->orderBy('created_at', 'desc')->take(3)->get();
                
                $notifCount = $pengumumanTerbaru->count() + ($kunjunganHariIni > 0 ? 1 : 0) + $guruTerbaru->count() + $siswaTerbaru->count() + $kelasTerbaru->count() + $jadwalTerbaru->count();
            @endphp

            <!-- Header Kanan -->
            <div class="flex items-center gap-4">

                <!-- FORM GLOBAL SEARCH -->
                <form action="{{ route('admin.search') }}" method="GET" class="hidden lg:flex items-center relative mr-2">
                    <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                    <input type="text" name="q" placeholder="Cari di SIAKAD..." value="{{ request('q') }}" class="bg-slate-100 border-none rounded-full py-2.5 pl-10 pr-4 text-sm font-bold focus:ring-2 focus:ring-blue-500 focus:bg-white w-72 transition-all shadow-inner" required>
                    <button type="submit" class="hidden"></button>
                </form>
                
                <!-- DROPDOWN NOTIFIKASI -->
                <div class="relative" x-data="{ openNotif: false }" @mouseenter="openNotif = true" @mouseleave="openNotif = false">
                    <button type="button" class="relative p-2 text-slate-400 hover:bg-slate-100 hover:text-blue-600 rounded-full transition-all flex items-center justify-center focus:outline-none">
                        <i class="fas fa-bell text-xl pointer-events-none"></i>
                        @if($notifCount > 0)
                            <span class="absolute top-1 right-1 w-2.5 h-2.5 bg-red-500 rounded-full border-2 border-white animate-pulse"></span>
                        @endif
                    </button>

                    <div x-show="openNotif" x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 translate-y-2"
                         class="absolute right-0 top-full pt-2 w-80 z-50">
                        <div class="bg-white rounded-2xl shadow-xl border border-slate-100 py-2 overflow-hidden">
                            <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/50 flex justify-between items-center">
                                <p class="text-[11px] font-black text-slate-600 uppercase tracking-wider">Notifikasi Sistem</p>
                                @if($notifCount > 0)
                                    <span class="bg-blue-100 text-blue-600 text-[10px] font-bold px-2 py-0.5 rounded-full">{{ $notifCount }} Baru</span>
                                @endif
                            </div>
                            <div class="max-h-64 overflow-y-auto hide-scrollbar divide-y divide-slate-100">
                                @if($notifCount > 0)
                                    @php
                                        // GABUNGKAN SEMUA NOTIFIKASI KE DALAM SATU KOLEKSI
                                        $semuaNotifikasi = collect();
                                        
                                        // 1. Aktivitas Login (Dianggap notifikasi hari ini)
                                        if($kunjunganHariIni > 0) {
                                            $semuaNotifikasi->push([
                                                'type' => 'aktivitas', 'created_at' => \Carbon\Carbon::now(), 'data' => $kunjunganHariIni
                                            ]);
                                        }

                                        // 2. Guru Baru
                                        foreach($guruTerbaru as $guru) {
                                            $semuaNotifikasi->push(['type' => 'guru', 'created_at' => $guru->created_at, 'data' => $guru]);
                                        }

                                        // 3. Siswa Baru
                                        foreach($siswaTerbaru as $siswa) {
                                            $semuaNotifikasi->push(['type' => 'siswa', 'created_at' => $siswa->created_at, 'data' => $siswa]);
                                        }

                                        // 4. Kelas Baru
                                        foreach($kelasTerbaru as $kls) {
                                            $semuaNotifikasi->push(['type' => 'kelas', 'created_at' => $kls->created_at, 'data' => $kls]);
                                        }

                                        // 5. Jadwal Baru
                                        foreach($jadwalTerbaru as $jdwl) {
                                            $semuaNotifikasi->push(['type' => 'jadwal', 'created_at' => $jdwl->created_at, 'data' => $jdwl]);
                                        }

                                        // 6. Pengumuman
                                        foreach($pengumumanTerbaru as $pengumuman) {
                                            $semuaNotifikasi->push(['type' => 'pengumuman', 'created_at' => $pengumuman->created_at, 'data' => $pengumuman]);
                                        }

                                        // URUTKAN SECARA GLOBAL DARI YANG TERBARU KE TERLAMA (Descending)
                                        $notifikasiBerurutan = $semuaNotifikasi->sortByDesc('created_at');
                                    @endphp

                                    @foreach($notifikasiBerurutan as $notif)
                                        @if($notif['type'] == 'aktivitas')
                                            <a href="{{ route('admin.dasbor') }}" class="px-4 py-3 hover:bg-slate-50 flex gap-3 block w-full text-left">
                                                <div class="mt-0.5"><i class="fas fa-users text-blue-500 bg-blue-50 p-2 rounded-full"></i></div>
                                                <div>
                                                    <p class="text-xs font-bold text-slate-800">Aktivitas Sistem</p>
                                                    <p class="text-[11px] text-slate-500 mt-0.5">Ada {{ $notif['data'] }} akses login hari ini.</p>
                                                    <p class="text-[10px] text-slate-400 mt-0.5">Hari ini</p>
                                                </div>
                                            </a>
                                        @elseif($notif['type'] == 'guru')
                                            <a href="{{ route('admin.guru') }}" class="px-4 py-3 hover:bg-slate-50 flex gap-3 block w-full text-left">
                                                <div class="mt-0.5"><i class="fas fa-chalkboard-teacher text-indigo-500 bg-indigo-50 p-2 rounded-full"></i></div>
                                                <div>
                                                    <p class="text-xs font-bold text-slate-800">Guru Baru</p>
                                                    <p class="text-[11px] text-slate-500 mt-0.5">Akun {{ $notif['data']->name }} telah dibuat.</p>
                                                    <p class="text-[10px] text-slate-400 mt-0.5">{{ \Carbon\Carbon::parse($notif['created_at'])->diffForHumans() }}</p>
                                                </div>
                                            </a>
                                        @elseif($notif['type'] == 'siswa')
                                            <a href="{{ route('admin.siswa') }}" class="px-4 py-3 hover:bg-slate-50 flex gap-3 block w-full text-left">
                                                <div class="mt-0.5"><i class="fas fa-user-graduate text-emerald-500 bg-emerald-50 p-2 rounded-full"></i></div>
                                                <div>
                                                    <p class="text-xs font-bold text-slate-800">Siswa Baru</p>
                                                    <p class="text-[11px] text-slate-500 mt-0.5">Akun {{ $notif['data']->name }} terdaftar.</p>
                                                    <p class="text-[10px] text-slate-400 mt-0.5">{{ \Carbon\Carbon::parse($notif['created_at'])->diffForHumans() }}</p>
                                                </div>
                                            </a>
                                        @elseif($notif['type'] == 'kelas')
                                            <a href="{{ route('admin.kelas') }}" class="px-4 py-3 hover:bg-slate-50 flex gap-3 block w-full text-left">
                                                <div class="mt-0.5"><i class="fas fa-school text-purple-500 bg-purple-50 p-2 rounded-full"></i></div>
                                                <div>
                                                    <p class="text-xs font-bold text-slate-800">Kelas Ditambahkan</p>
                                                    <p class="text-[11px] text-slate-500 mt-0.5">Kelas {{ $notif['data']->nama_kelas }} dibuat.</p>
                                                    <p class="text-[10px] text-slate-400 mt-0.5">{{ \Carbon\Carbon::parse($notif['created_at'])->diffForHumans() }}</p>
                                                </div>
                                            </a>
                                        @elseif($notif['type'] == 'jadwal')
                                            <a href="{{ route('admin.jadwal') }}" class="px-4 py-3 hover:bg-slate-50 flex gap-3 block w-full text-left">
                                                <div class="mt-0.5"><i class="fas fa-calendar-alt text-amber-500 bg-amber-50 p-2 rounded-full"></i></div>
                                                <div>
                                                    <p class="text-xs font-bold text-slate-800">Jadwal Ditambahkan</p>
                                                    <p class="text-[11px] text-slate-500 mt-0.5">{{ $notif['data']->mata_pelajaran ?? 'Mapel' }} hari {{ $notif['data']->hari }}.</p>
                                                    <p class="text-[10px] text-slate-400 mt-0.5">{{ \Carbon\Carbon::parse($notif['created_at'])->diffForHumans() }}</p>
                                                </div>
                                            </a>
                                        @elseif($notif['type'] == 'pengumuman')
                                            <a href="{{ route('admin.pengumuman') }}" class="px-4 py-3 hover:bg-slate-50 flex gap-3 block w-full text-left">
                                                <div class="mt-0.5"><i class="fas fa-bullhorn text-rose-500 bg-rose-50 p-2 rounded-full"></i></div>
                                                <div>
                                                    <p class="text-xs font-bold text-slate-800">Pengumuman Baru</p>
                                                    <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">{{ $notif['data']->judul }}</p>
                                                    <p class="text-[10px] text-slate-400 mt-0.5">{{ \Carbon\Carbon::parse($notif['created_at'])->diffForHumans() }}</p>
                                                </div>
                                            </a>
                                        @endif
                                    @endforeach

                                @else
                                    <div class="px-4 py-6 text-center"><p class="text-xs font-bold text-slate-500">Belum ada notifikasi terbaru.</p></div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="hidden md:block w-px h-8 bg-slate-200"></div>

                <!-- DROPDOWN PROFIL -->
                <div class="relative" x-data="{ openProfil: false }" @mouseenter="openProfil = true" @mouseleave="openProfil = false">
                    <button type="button" class="flex items-center gap-3.5 p-1.5 rounded-2xl hover:bg-slate-100/80 transition-all focus:outline-none">
                        <div class="text-right hidden sm:block">
                            <p class="font-extrabold text-slate-800 text-sm leading-tight">{{ auth()->user()?->name ?? 'Administrator' }}</p>
                            <p class="text-[11px] font-bold text-blue-600">Admin SD Gembala Baik 1</p>
                        </div>
                       <!-- Ganti bagian lingkaran profil menjadi kode ini -->
@if(auth()->user()->foto)
    <!-- Jika punya foto, tampilkan fotonya -->
    <img src="{{ asset('storage/' . auth()->user()->foto) }}" alt="Foto Profil" class="w-10 h-10 rounded-full object-cover border-2 border-blue-100 shadow-sm">
@else
    <!-- Jika tidak punya foto, tampilkan huruf inisial -->
    <div class="w-10 h-10 rounded-full bg-blue-600 text-white flex items-center justify-center font-bold text-sm shadow-md">
        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
    </div>
@endif
                        <i class="fas fa-chevron-down text-xs text-slate-400 pointer-events-none"></i>
                    </button>

                    <div x-show="openProfil" x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 translate-y-2"
                         class="absolute right-0 top-full pt-2 w-56 z-50">
                        <div class="bg-white rounded-2xl shadow-xl border border-slate-100 py-2">
                            <div class="px-4 py-2.5 border-b border-slate-100 bg-slate-50/50">
                                <p class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Akun Administrator</p>
                                <p class="text-xs font-bold text-slate-800 truncate">{{ auth()->user()?->name ?? 'Administrator' }}</p>
                            </div>
                            <a href="{{ route('admin.pengaturan') }}" class="flex items-center gap-3 px-4 py-2.5 text-xs font-bold text-slate-700 hover:bg-blue-50 hover:text-blue-600">
                                <i class="fas fa-cog text-slate-400 w-4"></i> Pengaturan Akun
                            </a>
                            <div class="border-t border-slate-100 my-1"></div>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full flex items-center gap-3 px-4 py-2.5 text-xs font-bold text-rose-600 hover:bg-rose-50 text-left">
                                    <i class="fas fa-sign-out-alt w-4"></i> Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <main class="flex-1 overflow-y-auto p-8 relative">
            @yield('content')
        </main>
    </div>

    <!-- Script Pengendali Animasi Toast Global -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const successToast = document.getElementById('toast-success');
            if(successToast) {
                setTimeout(() => { 
                    successToast.classList.remove('-translate-y-10', 'scale-95', 'opacity-0'); 
                    successToast.classList.add('translate-y-0', 'scale-100', 'opacity-100'); 
                }, 100);
                setTimeout(() => { closeToast('toast-success'); }, 5000);
            }
        });

        function closeToast(id) {
            const element = document.getElementById(id);
            if (element) {
                element.classList.remove('translate-y-0', 'scale-100', 'opacity-100'); 
                element.classList.add('-translate-y-10', 'scale-95', 'opacity-0');
                setTimeout(() => { element.style.display = 'none'; }, 500); 
            }
        }
    </script>
    @stack('scripts')
<script>
    // Fallback bila CDN Alpine gagal dimuat: sidebar tetap terbaca penuh.
    window.addEventListener('load', function () {
        setTimeout(function () {
            if (!window.Alpine) {
                document.querySelectorAll('[x-cloak]').forEach(function (el) { el.removeAttribute('x-cloak'); });
            }
        }, 1200);
    });
    </script>
</body>
</html>
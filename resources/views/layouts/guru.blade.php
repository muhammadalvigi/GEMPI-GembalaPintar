<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Guru | Sistem E-Learning SD Gembala Baik 1</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Nunito', 'sans-serif'] },
                    colors: {
                        primary: '#3B82F6',
                        darkBlue: '#1E3A8A',
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Nunito', sans-serif; }
        [x-cloak] { display: none !important; }
        #sidebar a.w-12, #sidebar button.w-12 { padding-left: 0; padding-right: 0; }
        .hide-scrollbar::-webkit-scrollbar { display: none; }
        .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        
        /* Animasi Kursor Mengetik */
        .typing-cursor {
            border-right: 2px solid #3B82F6;
            animation: blinkCursor 0.8s infinite normal;
        }
        @keyframes blinkCursor {
            0%, 100% { border-color: transparent; }
            50% { border-color: #3B82F6; }
        }
    </style>
    @stack('styles')
</head>

<body class="bg-slate-50 text-slate-800 antialiased flex h-screen overflow-hidden relative" x-data="{ sidebarOpen: true, sidebarHovered: false }">

    <!-- Animasi Toast Global -->
    <div id="toast-container" class="fixed top-6 left-1/2 -translate-x-1/2 z-[100] flex flex-col items-center gap-4 pointer-events-none w-full px-4">
        @if (session('success'))
            <div id="toast-success" class="transform -translate-y-10 scale-95 opacity-0 transition-all duration-500 ease-out bg-white border-b-4 border-blue-500 shadow-2xl rounded-2xl p-4 md:p-5 flex items-start gap-4 w-full md:w-[400px] pointer-events-auto">
                <div class="bg-blue-100 rounded-full p-2.5 text-blue-600 flex-shrink-0 mt-0.5"><i class="fas fa-check-circle text-xl"></i></div>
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
                    <h2 class="font-black text-base text-darkBlue tracking-tight leading-snug">SD Gembala Baik 1</h2>
                    <p class="text-[11px] font-bold text-primary tracking-wider uppercase">Portal Guru Pengampu</p>
                </div>
            </div>

            <!-- List Menu Navigasi (SISA 3 MENU UTAMA) -->
            <div class="py-4 space-y-4 mt-2 flex-1 overflow-y-auto hide-scrollbar">
                <div>
                    <p x-show="sidebarOpen || sidebarHovered" class="px-6 text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Menu Utama</p>
                    
                    <a href="{{ route('guru.dasbor') }}" class="group relative flex items-center font-bold text-sm transition-all duration-200 px-6 py-3 w-[92%] rounded-r-full gap-3.5 mb-1 {{ request()->routeIs('guru.dasbor*') ? 'bg-primary text-white shadow-lg shadow-blue-500/30' : 'text-slate-600 hover:bg-slate-50 hover:text-primary' }}" :class="(sidebarOpen || sidebarHovered) ? 'px-6 py-3 w-[92%] rounded-r-full gap-3.5' : 'w-12 h-12 justify-center mx-auto rounded-2xl py-0'">
                        <i class="fas fa-home w-5 text-center {{ request()->routeIs('guru.dasbor*') ? 'text-white' : 'text-slate-400' }}"></i> 
                        <span x-show="sidebarOpen || sidebarHovered" class="whitespace-nowrap">Ringkasan Guru</span>
                    </a>

                    <a href="{{ route('guru.siswa') }}" class="group relative flex items-center font-bold text-sm transition-all duration-200 px-6 py-3 w-[92%] rounded-r-full gap-3.5 mb-1 {{ request()->routeIs('guru.siswa*') ? 'bg-primary text-white shadow-lg shadow-blue-500/30' : 'text-slate-600 hover:bg-slate-50 hover:text-primary' }}" :class="(sidebarOpen || sidebarHovered) ? 'px-6 py-3 w-[92%] rounded-r-full gap-3.5' : 'w-12 h-12 justify-center mx-auto rounded-2xl py-0'">
                        <i class="fas fa-user-graduate w-5 text-center {{ request()->routeIs('guru.siswa*') ? 'text-white' : 'text-slate-400' }}"></i> 
                        <span x-show="sidebarOpen || sidebarHovered" class="whitespace-nowrap">Data Siswa Diajar</span>
                    </a>

                    <a href="{{ route('guru.jadwal') }}" class="group relative flex items-center font-bold text-sm transition-all duration-200 px-6 py-3 w-[92%] rounded-r-full gap-3.5 mb-1 {{ request()->routeIs('guru.jadwal*') ? 'bg-primary text-white shadow-lg shadow-blue-500/30' : 'text-slate-600 hover:bg-slate-50 hover:text-primary' }}" :class="(sidebarOpen || sidebarHovered) ? 'px-6 py-3 w-[92%] rounded-r-full gap-3.5' : 'w-12 h-12 justify-center mx-auto rounded-2xl py-0'">
                        <i class="fas fa-calendar-alt w-5 text-center {{ request()->routeIs('guru.jadwal*') ? 'text-white' : 'text-slate-400' }}"></i> 
                        <span x-show="sidebarOpen || sidebarHovered" class="whitespace-nowrap">Jadwal Mengajar</span>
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
            <div class="flex items-center gap-4">
                <button type="button" @click.stop="sidebarOpen = !sidebarOpen" class="w-10 h-10 flex items-center justify-center rounded-xl border border-slate-200/80 text-slate-500 hover:bg-slate-100 hover:text-primary transition-all focus:outline-none shadow-sm">
                    <i class="fas fa-bars text-lg pointer-events-none"></i>
                </button>
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-primary animate-ping hidden sm:block"></span>
                    
                    <!-- PERBAIKAN: Animasi Mengetik Teks -->
                    <div class="bg-blue-50 text-primary text-[11px] font-black px-3.5 py-1 rounded-full border border-blue-200 uppercase tracking-wider hidden sm:flex items-center min-w-[200px] h-[30px]"
                         x-data="{
                            text: '',
                            textArray: ['Portal Guru Terintegrasi', 'Sistem Manajemen Kelas', 'E-Learning SD Gembala Baik'],
                            textIndex: 0,
                            charIndex: 0,
                            isDeleting: false,
                            type() {
                                const currentText = this.textArray[this.textIndex];
                                if (this.isDeleting) {
                                    this.text = currentText.substring(0, this.charIndex - 1);
                                    this.charIndex--;
                                } else {
                                    this.text = currentText.substring(0, this.charIndex + 1);
                                    this.charIndex++;
                                }

                                let typeSpeed = this.isDeleting ? 40 : 80;

                                if (!this.isDeleting && this.charIndex === currentText.length) {
                                    typeSpeed = 2500;
                                    this.isDeleting = true;
                                } else if (this.isDeleting && this.charIndex === 0) {
                                    this.isDeleting = false;
                                    this.textIndex = (this.textIndex + 1) % this.textArray.length;
                                    typeSpeed = 500;
                                }

                                setTimeout(() => this.type(), typeSpeed);
                            }
                         }" 
                         x-init="setTimeout(() => type(), 1000)">
                        <span x-text="text" class="typing-cursor pr-1"></span>
                    </div>
                    
                    @php
                        $ta_aktif = \Illuminate\Support\Facades\Schema::hasTable('tahun_ajaran') 
                            ? \App\Models\TahunAjaran::where('is_active', true)->first() 
                            : null;
                    @endphp
                    
                    <span class="bg-blue-50 text-primary text-xs font-black px-3.5 py-1.5 rounded-full border border-blue-200 shadow-sm flex items-center gap-2 transition-all hidden md:flex ml-2">
                        <i class="fas fa-calendar-check text-primary"></i> 
                        @if($ta_aktif)
                            TA. {{ $ta_aktif->nama_tahun }} - Smt {{ $ta_aktif->semester }}
                        @else
                            <span class="text-rose-500 font-bold">Belum Diatur</span>
                        @endif
                    </span>
                </div>
            </div>

            <!-- Header Kanan (Profil Guru & Pengaturan) -->
            @php
                $authGuru = auth()->user();
                $jabatanGuru = trim((string) ($authGuru->jabatan ?? ''));

                if ($jabatanGuru === '' && $authGuru) {
                    foreach (['gurus', 'guru'] as $guruTable) {
                        if (\Illuminate\Support\Facades\Schema::hasTable($guruTable) && \Illuminate\Support\Facades\Schema::hasColumn($guruTable, 'jabatan')) {
                            $rowMaster = \Illuminate\Support\Facades\DB::table($guruTable)->where(function ($q) use ($authGuru, $guruTable) {
                                if (\Illuminate\Support\Facades\Schema::hasColumn($guruTable, 'user_id')) {
                                    $q->orWhere('user_id', $authGuru->id);
                                }
                                if (\Illuminate\Support\Facades\Schema::hasColumn($guruTable, 'username') && !empty($authGuru->username)) {
                                    $q->orWhere('username', $authGuru->username);
                                }
                                if (\Illuminate\Support\Facades\Schema::hasColumn($guruTable, 'nip') && !empty($authGuru->username)) {
                                    $q->orWhere('nip', $authGuru->username);
                                }
                            })->first();

                            if ($rowMaster && !empty(trim((string) $rowMaster->jabatan))) {
                                $jabatanGuru = trim((string) $rowMaster->jabatan);
                                break;
                            }
                        }
                    }
                }

                if ($jabatanGuru === '' && $authGuru) {
                    $waliKelasVal = trim((string) ($authGuru->wali_kelas ?? ''));
                    if ($waliKelasVal !== '') {
                        if (
                            stripos($waliKelasVal, 'wali kelas') === 0 ||
                            in_array(strtolower($waliKelasVal), ['kepala sekolah', 'guru mapel', 'guru mata pelajaran', 'operator', 'staf', 'tata usaha'], true)
                        ) {
                            $jabatanGuru = $waliKelasVal;
                        } else {
                            $jabatanGuru = 'Wali Kelas ' . $waliKelasVal;
                        }
                    }
                }

                if ($jabatanGuru === '' && $authGuru && \Illuminate\Support\Facades\Schema::hasTable('kelas') && \Illuminate\Support\Facades\Schema::hasColumn('kelas', 'wali_kelas_id')) {
                    $kelasWali = \Illuminate\Support\Facades\DB::table('kelas')->where('wali_kelas_id', $authGuru->id)->first();
                    if ($kelasWali && !empty($kelasWali->nama_kelas)) {
                        $namaKls = trim((string) $kelasWali->nama_kelas);
                        $jabatanGuru = stripos($namaKls, 'kelas') === 0 ? 'Wali ' . $namaKls : 'Wali Kelas ' . $namaKls;
                    }
                }

                if ($jabatanGuru === '') {
                    $jabatanGuru = 'Guru Mata Pelajaran';
                }

                $headerFotoPath = ($authGuru && !empty($authGuru->foto))
                    ? ltrim(preg_replace('#^storage/#', '', (string) $authGuru->foto), '/')
                    : '';
                $hasHeaderFoto = $headerFotoPath !== '' && \Illuminate\Support\Facades\Storage::disk('public')->exists($headerFotoPath);
            @endphp

            <div class="flex items-center gap-4">
                <div class="relative" x-data="{ openProfil: false }" @mouseenter="openProfil = true" @mouseleave="openProfil = false">
                    <button type="button" class="flex items-center gap-3.5 p-1.5 rounded-2xl hover:bg-slate-100/80 transition-all focus:outline-none">
                        <div class="text-right hidden sm:block">
                            <p class="font-extrabold text-slate-800 text-sm leading-tight">{{ $authGuru?->name ?? 'Guru' }}</p>
                            <p class="text-[11px] font-bold text-primary">{{ $jabatanGuru }}</p>
                        </div>
                        @if($hasHeaderFoto)
                            <img src="{{ asset('storage/' . $headerFotoPath) }}" alt="Profil" class="w-10 h-10 rounded-full object-cover shadow-md border-2 border-white pointer-events-none">
                        @else
                            <div class="w-10 h-10 rounded-full bg-gradient-to-tr from-primary to-darkBlue text-white font-black flex items-center justify-center border-2 border-white pointer-events-none">
                                {{ strtoupper(substr($authGuru?->name ?? 'G', 0, 1)) }}
                            </div>
                        @endif
                        <i class="fas fa-chevron-down text-xs text-slate-400 pointer-events-none"></i>
                    </button>

                    <div x-show="openProfil" x-cloak class="absolute right-0 top-full pt-2 w-56 z-50">
                        <div class="bg-white rounded-2xl shadow-xl border border-slate-100 py-2 overflow-hidden">
                            <div class="px-4 py-2.5 border-b border-slate-100 bg-slate-50/50">
                                <p class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Akun Guru</p>
                                <p class="text-xs font-bold text-slate-800 truncate">{{ $authGuru?->name ?? 'Guru' }}</p>
                            </div>
                            
                            <!-- PERBAIKAN: Penambahan Menu Pengaturan Akun -->
                            <a href="{{ route('guru.pengaturan') }}" class="w-full flex items-center gap-3 px-4 py-2.5 text-xs font-bold text-slate-600 hover:bg-slate-50 hover:text-primary transition-colors text-left border-b border-slate-50">
                                <i class="fas fa-user-cog w-4 text-center"></i> Pengaturan Akun
                            </a>
                            
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full flex items-center gap-3 px-4 py-2.5 text-xs font-bold text-rose-600 hover:bg-rose-50 transition-colors text-left">
                                    <i class="fas fa-sign-out-alt w-4 text-center"></i> Keluar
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
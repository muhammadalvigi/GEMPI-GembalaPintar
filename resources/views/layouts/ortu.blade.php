<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Portal Wali Murid') | SD Gembala Baik 1</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Nunito', 'sans-serif'] },
                    colors: { primary: '#F59E0B', darkBlue: '#1E3A8A' }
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
        
        .typing-cursor {
            border-right: 2px solid #F59E0B;
            animation: blinkCursor 0.8s infinite normal;
        }
        @keyframes blinkCursor {
            0%, 100% { border-color: transparent; }
            50% { border-color: #F59E0B; }
        }
    </style>
    @stack('styles')
</head>

<body class="bg-slate-50 text-slate-800 antialiased flex h-screen overflow-hidden relative" x-data="{ sidebarOpen: true, sidebarHovered: false }">

    <!-- ========================================================= -->
    <!-- NOTIFIKASI TOAST MENGAMBANG DARI ATAS (SEPERTI PORTAL GURU) -->
    <!-- ========================================================= -->
    <div id="toast-container" class="fixed top-6 left-1/2 -translate-x-1/2 z-[100] flex flex-col items-center gap-4 pointer-events-none w-full px-4">
        @if (session('success'))
            <div id="toast-success" class="transform -translate-y-10 scale-95 opacity-0 transition-all duration-500 ease-out bg-white border-b-4 border-amber-500 shadow-2xl rounded-2xl p-4 md:p-5 flex items-start gap-4 w-full md:w-[400px] pointer-events-auto">
                <div class="bg-amber-100 rounded-full p-2.5 text-amber-600 flex-shrink-0 mt-0.5">
                    <i class="fas fa-check-circle text-xl"></i>
                </div>
                <div class="flex-1">
                    <h4 class="text-gray-800 font-extrabold text-sm mb-1">Berhasil!</h4>
                    <p class="text-gray-500 text-xs font-medium">{{ session('success') }}</p>
                </div>
                <button type="button" onclick="closeToast('toast-success')" class="text-gray-300 hover:text-gray-600 transition-colors">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        @endif

        @if (session('error'))
            <div id="toast-error" class="transform -translate-y-10 scale-95 opacity-0 transition-all duration-500 ease-out bg-white border-b-4 border-rose-500 shadow-2xl rounded-2xl p-4 md:p-5 flex items-start gap-4 w-full md:w-[400px] pointer-events-auto">
                <div class="bg-rose-100 rounded-full p-2.5 text-rose-600 flex-shrink-0 mt-0.5">
                    <i class="fas fa-exclamation-circle text-xl"></i>
                </div>
                <div class="flex-1">
                    <h4 class="text-gray-800 font-extrabold text-sm mb-1">Perhatian!</h4>
                    <p class="text-gray-500 text-xs font-medium">{{ session('error') }}</p>
                </div>
                <button type="button" onclick="closeToast('toast-error')" class="text-gray-300 hover:text-gray-600 transition-colors">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        @endif
    </div>

    <!-- SIDEBAR ORTU / SISWA -->
    <aside id="sidebar" @mouseenter="sidebarHovered = true" @mouseleave="sidebarHovered = false" :style="(sidebarOpen || sidebarHovered) ? 'width:18rem' : 'width:85px'" style="width:18rem" class="bg-white border-r border-slate-200/80 h-screen flex flex-col justify-between shrink-0 shadow-sm z-30 transition-[width] duration-300 ease-in-out relative overflow-hidden">
        
        <div class="flex flex-col h-full overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center gap-3.5 bg-gradient-to-r from-amber-50/50 to-orange-50/30 shrink-0 h-20 transition-all duration-300" :class="(sidebarOpen || sidebarHovered) ? 'justify-start px-5' : 'justify-center px-0'">
                <img src="{{ asset('logogb1.png') }}" alt="Logo" class="w-11 h-11 object-contain drop-shadow-sm shrink-0">
                <div x-show="sidebarOpen || sidebarHovered" class="whitespace-nowrap transition-opacity duration-200">
                    <h2 class="font-black text-base text-darkBlue tracking-tight leading-snug">SD Gembala Baik 1</h2>
                    <p class="text-[11px] font-bold text-primary tracking-wider uppercase">Portal Orang Tua</p>
                </div>
            </div>

            <div class="py-4 space-y-4 mt-2 flex-1 overflow-y-auto hide-scrollbar">
                <div>
                    <p x-show="sidebarOpen || sidebarHovered" class="px-6 text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Pemantauan Anak</p>
                    
                    <a href="{{ url('/ortu/dasbor') }}" class="group relative flex items-center font-bold text-sm transition-all duration-200 px-6 py-3 w-[92%] rounded-r-full gap-3.5 mb-1 {{ request()->is('ortu/dasbor*') ? 'bg-primary text-white shadow-lg shadow-amber-500/30' : 'text-slate-600 hover:bg-amber-50 hover:text-amber-600' }}" :class="(sidebarOpen || sidebarHovered) ? 'px-6 py-3 w-[92%] rounded-r-full gap-3.5' : 'w-12 h-12 justify-center mx-auto rounded-2xl py-0'">
                        <i class="fas fa-home w-5 text-center {{ request()->is('ortu/dasbor*') ? 'text-white' : 'text-slate-400 group-hover:text-amber-500' }}"></i> 
                        <span x-show="sidebarOpen || sidebarHovered" class="whitespace-nowrap">Ringkasan</span>
                    </a>

                    <a href="{{ url('/ortu/jadwal') }}" class="group relative flex items-center font-bold text-sm transition-all duration-200 px-6 py-3 w-[92%] rounded-r-full gap-3.5 mb-1 {{ request()->is('ortu/jadwal*') ? 'bg-primary text-white shadow-lg shadow-amber-500/30' : 'text-slate-600 hover:bg-amber-50 hover:text-amber-600' }}" :class="(sidebarOpen || sidebarHovered) ? 'px-6 py-3 w-[92%] rounded-r-full gap-3.5' : 'w-12 h-12 justify-center mx-auto rounded-2xl py-0'">
                        <i class="fas fa-calendar-alt w-5 text-center {{ request()->is('ortu/jadwal*') ? 'text-white' : 'text-slate-400 group-hover:text-amber-500' }}"></i> 
                        <span x-show="sidebarOpen || sidebarHovered" class="whitespace-nowrap">Jadwal Pelajaran</span>
                    </a>

                    <a href="{{ url('/ortu/kehadiran') }}" class="group relative flex items-center font-bold text-sm transition-all duration-200 px-6 py-3 w-[92%] rounded-r-full gap-3.5 mb-1 {{ request()->is('ortu/kehadiran*') ? 'bg-primary text-white shadow-lg shadow-amber-500/30' : 'text-slate-600 hover:bg-amber-50 hover:text-amber-600' }}" :class="(sidebarOpen || sidebarHovered) ? 'px-6 py-3 w-[92%] rounded-r-full gap-3.5' : 'w-12 h-12 justify-center mx-auto rounded-2xl py-0'">
                        <i class="fas fa-user-check w-5 text-center {{ request()->is('ortu/kehadiran*') ? 'text-white' : 'text-slate-400 group-hover:text-amber-500' }}"></i> 
                        <span x-show="sidebarOpen || sidebarHovered" class="whitespace-nowrap">Kehadiran Siswa</span>
                    </a>

                    <a href="{{ url('/ortu/nilai') }}" class="group relative flex items-center font-bold text-sm transition-all duration-200 px-6 py-3 w-[92%] rounded-r-full gap-3.5 mb-1 {{ request()->is('ortu/nilai*') ? 'bg-primary text-white shadow-lg shadow-amber-500/30' : 'text-slate-600 hover:bg-amber-50 hover:text-amber-600' }}" :class="(sidebarOpen || sidebarHovered) ? 'px-6 py-3 w-[92%] rounded-r-full gap-3.5' : 'w-12 h-12 justify-center mx-auto rounded-2xl py-0'">
                        <i class="fas fa-book-reader w-5 text-center {{ request()->is('ortu/nilai*') ? 'text-white' : 'text-slate-400 group-hover:text-amber-500' }}"></i> 
                        <span x-show="sidebarOpen || sidebarHovered" class="whitespace-nowrap">Buku Nilai & Rapor</span>
                    </a>
                </div>
            </div>

            <div class="p-4 border-t border-slate-100 bg-slate-50/50 shrink-0">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="group relative w-full flex items-center justify-center font-bold text-sm bg-rose-50 text-rose-600 hover:bg-rose-600 hover:text-white transition-all duration-200 border border-rose-100 shadow-sm" :class="(sidebarOpen || sidebarHovered) ? 'px-4 py-3 rounded-2xl gap-2' : 'w-12 h-12 rounded-2xl mx-auto px-0'">
                        <i class="fas fa-sign-out-alt text-lg shrink-0"></i>
                        <span x-show="sidebarOpen || sidebarHovered" class="whitespace-nowrap">Keluar Sistem</span>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- AREA UTAMA KANAN -->
    <div class="flex-1 flex flex-col h-screen min-w-0 overflow-hidden bg-slate-50 relative">
        <header class="h-20 bg-white border-b border-slate-200/80 px-8 flex items-center justify-between shrink-0 z-20 shadow-sm">
            
            <div class="flex items-center gap-4">
                <button type="button" @click.stop="sidebarOpen = !sidebarOpen" class="w-10 h-10 flex items-center justify-center rounded-xl border border-slate-200/80 text-slate-500 hover:bg-slate-100 transition-all focus:outline-none shadow-sm">
                    <i class="fas fa-bars text-lg pointer-events-none"></i>
                </button>

                <div class="hidden sm:flex items-center gap-3">
                    <div class="bg-amber-50/70 text-amber-800 text-[11px] font-black px-3.5 py-2 rounded-xl border border-amber-200 uppercase tracking-wider hidden md:flex items-center min-w-[240px]"
                         x-data="{
                            text: '',
                            textArray: ['Portal Siswa Terintegrasi', 'Sistem Pemantauan Akademik', 'E-Learning SD Gembala Baik 1'],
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
                        <i class="fas fa-sparkles text-amber-500 mr-2"></i>
                        <span x-text="text" class="typing-cursor pr-1"></span>
                    </div>

                    <div class="bg-amber-50 text-amber-700 text-xs font-black px-4 py-2 rounded-xl border border-amber-200 shadow-sm flex items-center gap-2">
                        <i class="fas fa-calendar-alt text-amber-500"></i>
                        @php
                            $ta_aktif = \Illuminate\Support\Facades\Schema::hasTable('tahun_ajaran') 
                                ? \App\Models\TahunAjaran::where('is_active', true)->first() 
                                : null;
                        @endphp
                        <span>@if($ta_aktif) TA. {{ $ta_aktif->nama_tahun }} - Smt {{ $ta_aktif->semester }} @else TA. 2026/2027 - Smt Ganjil @endif</span>
                    </div>
                </div>
            </div>

            @php
                $headerUser = auth()->user();
                $headerFotoDb = '';
                $fotoColumns = ['foto', 'avatar', 'profile_photo_path', 'foto_profil'];

                if ($headerUser) {
                    foreach ($fotoColumns as $col) {
                        if (!empty($headerUser->{$col})) {
                            $headerFotoDb = trim((string) $headerUser->{$col});
                            break;
                        }
                    }

                    // Fallback cek ke tabel siswa / siswas jika foto disimpan di sana
                    if ($headerFotoDb === '') {
                        foreach (['siswa', 'siswas'] as $tblSiswa) {
                            if (\Illuminate\Support\Facades\Schema::hasTable($tblSiswa)) {
                                $qFoto = \Illuminate\Support\Facades\DB::table($tblSiswa);
                                $hasCond = false;

                                if (!empty($headerUser->siswa_id)) {
                                    $qFoto->orWhere('id', $headerUser->siswa_id);
                                    $hasCond = true;
                                }
                                if (\Illuminate\Support\Facades\Schema::hasColumn($tblSiswa, 'user_id')) {
                                    $qFoto->orWhere('user_id', $headerUser->id);
                                    $hasCond = true;
                                }
                                if (!empty($headerUser->username) && \Illuminate\Support\Facades\Schema::hasColumn($tblSiswa, 'nisn')) {
                                    $qFoto->orWhere('nisn', $headerUser->username);
                                    $hasCond = true;
                                }

                                if ($hasCond) {
                                    $rowSiswa = $qFoto->first();
                                    if ($rowSiswa) {
                                        foreach ($fotoColumns as $col) {
                                            if (!empty($rowSiswa->{$col})) {
                                                $headerFotoDb = trim((string) $rowSiswa->{$col});
                                                break 2;
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }

                $headerFotoUrl = '';
                if ($headerFotoDb !== '') {
                    if (str_starts_with($headerFotoDb, 'http://') || str_starts_with($headerFotoDb, 'https://')) {
                        $headerFotoUrl = $headerFotoDb;
                    } else {
                        $cleanHeaderFoto = preg_replace('#^(public/|storage/)#', '', ltrim($headerFotoDb, '/'));
                        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($cleanHeaderFoto)) {
                            $headerFotoUrl = asset('storage/' . $cleanHeaderFoto);
                        } elseif (file_exists(public_path($headerFotoDb))) {
                            $headerFotoUrl = asset($headerFotoDb);
                        }
                    }
                }

                $headerKelas = trim(preg_replace('/^kelas\s*/i', '', (string) ($headerUser->kelas ?? '6A')));
            @endphp

            <div class="flex items-center gap-4">
                <div class="relative" x-data="{ openProfil: false }" @mouseenter="openProfil = true" @mouseleave="openProfil = false">
                    <button type="button" class="flex items-center gap-3.5 p-1.5 rounded-2xl hover:bg-slate-100/80 transition-all focus:outline-none">
                        <div class="text-right hidden sm:block">
                            <p class="font-extrabold text-slate-800 text-sm leading-tight">{{ $headerUser->name ?? 'Wali Murid' }}</p>
                            <p class="text-[11px] font-bold text-amber-600">Siswa Kelas {{ $headerKelas !== '' ? $headerKelas : '6A' }}</p>
                        </div>
                        @if($headerFotoUrl !== '')
                            <img src="{{ $headerFotoUrl }}" alt="{{ $headerUser->name ?? 'Wali Murid' }}" class="w-10 h-10 rounded-full object-cover shadow-md border-2 border-white shrink-0">
                        @else
                            <div class="w-10 h-10 rounded-full bg-gradient-to-tr from-amber-500 to-orange-600 text-white font-black flex items-center justify-center shadow-md border-2 border-white shrink-0">
                                {{ strtoupper(substr($headerUser->name ?? 'O', 0, 2)) }}
                            </div>
                        @endif
                        <i class="fas fa-chevron-down text-xs text-slate-400"></i>
                    </button>

                    <div x-show="openProfil" x-cloak class="absolute right-0 top-full pt-2 w-60 z-50">
                        <div class="bg-white rounded-2xl shadow-2xl border border-slate-100 py-2 overflow-hidden">
                            <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/50">
                                <p class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Akun Wali Murid</p>
                                <p class="text-xs font-bold text-slate-800 truncate mt-0.5">{{ $headerUser->name ?? 'Wali Murid' }}</p>
                            </div>
                            
                            <a href="{{ url('/ortu/pengaturan') }}" class="w-full flex items-center gap-3 px-4 py-3 text-xs font-bold text-slate-600 hover:bg-amber-50 hover:text-amber-600 transition-colors text-left border-b border-slate-50">
                                <i class="fas fa-user-cog w-4 text-center text-amber-500"></i> Pengaturan Akun
                            </a>
                            
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full flex items-center gap-3 px-4 py-3 text-xs font-bold text-rose-600 hover:bg-rose-50 transition-colors text-left">
                                    <i class="fas fa-sign-out-alt w-4 text-center"></i> Keluar Sistem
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

    <!-- Skrip Animasi Toast Mengambang -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            ['toast-success', 'toast-error'].forEach(id => {
                const toast = document.getElementById(id);
                if(toast) {
                    setTimeout(() => { 
                        toast.classList.remove('-translate-y-10', 'scale-95', 'opacity-0'); 
                        toast.classList.add('translate-y-0', 'scale-100', 'opacity-100'); 
                    }, 100);
                    setTimeout(() => { closeToast(id); }, 5000);
                }
            });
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
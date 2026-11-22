@extends('layouts.guru')

@section('title', 'Jadwal Mengajar')

@push('styles')
<style>
    @media print {
        body { background-color: white !important; }
        .print\:hidden { display: none !important; }
        .print\:shadow-none { box-shadow: none !important; border: 1px solid #e2e8f0 !important; }
        .print\:text-black { color: black !important; }
        .print\:bg-transparent { background: transparent !important; }
        .print\:border-b { border-bottom: 1px solid #cbd5e1 !important; }
        .print\:break-inside-avoid { break-inside: avoid; }
    }
    
    .hide-scrollbar::-webkit-scrollbar { display: none; }
    .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    
    @keyframes fadeInUp {
        0% { opacity: 0; transform: translateY(20px); }
        100% { opacity: 1; transform: translateY(0); }
    }
    .animate-fade-in-up {
        opacity: 0;
        animation: fadeInUp 0.5s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
    
    @keyframes floatIcon {
        0%, 100% { transform: translateY(0) rotate(-12deg); }
        50% { transform: translateY(-8px) rotate(-12deg); }
    }
    .animate-float {
        animation: floatIcon 4s ease-in-out infinite;
    }
    
    /* Desain Tombol Outline Tipis & Elegan */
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
    <!-- Banner Header -->
    <div class="relative bg-gradient-to-r from-blue-600 via-blue-500 to-indigo-600 rounded-3xl p-7 shadow-lg shadow-blue-500/20 overflow-hidden mb-8 print:hidden group">
        <div class="absolute top-0 right-0 -mr-16 -mt-16 w-64 h-64 bg-white/10 rounded-full blur-3xl animate-pulse"></div>
        <div class="absolute bottom-0 left-10 w-32 h-32 bg-indigo-400/20 rounded-full blur-2xl animate-pulse delay-700"></div>
        <i class="fas fa-calendar-alt absolute -right-4 -bottom-6 text-9xl text-white opacity-10 group-hover:scale-110 transition-transform duration-700 transform -rotate-12 pointer-events-none"></i>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
            <div class="flex items-center gap-5">
                <div class="w-14 h-14 rounded-2xl bg-white/20 backdrop-blur-md flex items-center justify-center text-white text-2xl shadow-inner border border-white/30">
                    <i class="far fa-calendar-check animate-bounce" style="animation-duration: 2s;"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-black text-white tracking-tight drop-shadow-sm">Jadwal Mengajar Guru</h1>
                    <p class="text-blue-50 text-sm mt-1 font-medium flex items-center gap-2">
                        <span class="bg-white/20 px-2 py-0.5 rounded-md text-[10px] uppercase tracking-wider font-bold">TA. {{ $ta_aktif->nama_tahun ?? '-' }}</span>
                        Semester {{ $ta_aktif->semester ?? '-' }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    @php
        $mappingHari = ['Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'];
        $hariIni = $mappingHari[date('l')] ?? 'Senin';

        $jadwalHariIni = [];
        $jadwalHariLain = [];
        
        foreach($jadwals as $j) {
            if($j->hari == $hariIni) {
                $jadwalHariIni[] = $j;
            } else {
                $jadwalHariLain[] = $j;
            }
        }

        usort($jadwalHariIni, function($a, $b) { return strtotime($a->jam_mulai) <=> strtotime($b->jam_mulai); });
        
        $urutanHari = ['Senin' => 1, 'Selasa' => 2, 'Rabu' => 3, 'Kamis' => 4, 'Jumat' => 5, 'Sabtu' => 6];
        usort($jadwalHariLain, function($a, $b) use ($urutanHari) {
            $h1 = $urutanHari[$a->hari] ?? 99;
            $h2 = $urutanHari[$b->hari] ?? 99;
            if($h1 == $h2) return strtotime($a->jam_mulai) <=> strtotime($b->jam_mulai);
            return $h1 <=> $h2;
        });
    @endphp

    <div class="hidden print:block mb-6">
        <h2 class="text-xl font-bold text-center text-slate-800">Jadwal Mengajar - {{ $guru->name ?? auth()->user()->name ?? 'Guru' }}</h2>
        <p class="text-center text-sm text-slate-500">Tahun Ajaran: {{ $ta_aktif->nama_tahun ?? '-' }} / Semester {{ $ta_aktif->semester ?? '-' }}</p>
        <hr class="mt-4 border-slate-300">
    </div>

    <!-- =========================================================================
         SECTION 1: JADWAL HARI INI
    ========================================================================== -->
    <div class="mb-12 print:mb-8">
        <div class="flex items-center justify-between mb-6 print:hidden">
            <h2 class="text-lg font-black text-slate-800 flex items-center gap-3 tracking-tight">
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shadow-sm border border-blue-100">
                    <i class="fas fa-bolt text-sm"></i>
                </div>
                Jadwal Hari Ini ({{ $hariIni }})
            </h2>
            <span class="bg-blue-600 text-white px-3 py-1.5 rounded-full text-[11px] font-extrabold shadow-md shadow-blue-500/20 tracking-wide">
                {{ count($jadwalHariIni) }} Sesi Kelas
            </span>
        </div>

        @if(count($jadwalHariIni) > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6 items-start print:grid-cols-1">
                @foreach($jadwalHariIni as $jadwal)
                    @php
                        $mulai = date('H:i', strtotime($jadwal->jam_mulai));
                        $selesai = date('H:i', strtotime($jadwal->jam_selesai));
                        $waktuSekarang = date('H:i');
                        $isBerlangsung = ($waktuSekarang >= $mulai && $waktuSekarang <= $selesai);
                        
                        $namaMapel = isset($jadwal->mata_pelajaran) ? $jadwal->mata_pelajaran : (\App\Models\MataPelajaran::find($jadwal->mapel_id)->nama_mapel ?? 'Belum Diatur');
                        $namaKelas = $jadwal->kelas->nama_kelas ?? '-';
                        $jumlahSiswa = \App\Models\User::where('role', 'ortu')->whereRaw('LOWER(kelas) = ?', [strtolower(trim($namaKelas))])->count();
                    @endphp

                    <div class="animate-fade-in-up h-full" style="animation-delay: {{ $loop->index * 100 }}ms;">
                        <!-- PERBAIKAN: shadow-xl dipasang statis, hover hanya translate-y -->
                        <div class="bg-white rounded-[2rem] shadow-xl border border-slate-100 flex flex-col h-full overflow-hidden group transform transition-transform duration-300 hover:-translate-y-2 print:shadow-none print:border-slate-300 print:transform-none print:break-inside-avoid">
                            
                            <div class="bg-gradient-to-br from-blue-600 to-indigo-600 print:bg-transparent print:border-b p-6 text-white print:text-black relative overflow-hidden">
                                <i class="fas fa-book-reader absolute -right-2 -bottom-4 text-7xl text-white opacity-10 animate-float pointer-events-none print:hidden"></i>
                                
                                <div class="flex justify-between items-start mb-3 print:hidden relative z-10">
                                    <h3 class="text-xl font-black uppercase tracking-tight drop-shadow-sm pr-4">{{ $namaMapel }}</h3>
                                    @if($isBerlangsung)
                                        <span class="bg-amber-400 text-amber-900 text-[10px] font-black px-3 py-1 rounded-full shadow-sm flex items-center gap-1.5 animate-pulse shrink-0">
                                            <i class="fas fa-broadcast-tower"></i> LIVE
                                        </span>
                                    @else
                                        <span class="bg-white/20 text-white text-[10px] font-bold px-3 py-1 rounded-full shadow-sm flex items-center gap-1.5 border border-white/30 shrink-0 uppercase">
                                            <i class="fas fa-calendar-day"></i> {{ $hariIni }}
                                        </span>
                                    @endif
                                </div>
                                
                                <div class="flex items-center justify-between mt-2 relative z-10">
                                    <p class="text-xs font-medium flex items-center gap-2 opacity-90 text-blue-50">
                                        <i class="fas fa-layer-group"></i> Kelas: <span class="font-black text-white">{{ $namaKelas }}</span>
                                    </p>
                                    <button type="button" onclick="toggleModal('modalDetailSiswa{{ $jadwal->id }}')" class="px-2.5 py-1 rounded-lg bg-white/20 hover:bg-white/30 text-white text-[10px] font-bold transition-colors border border-white/10 flex items-center gap-1 cursor-pointer">
                                        <i class="fas fa-users"></i> {{ $jumlahSiswa }} Siswa
                                    </button>
                                </div>
                            </div>

                            <div class="px-6 py-5 flex-1 space-y-4 text-xs bg-white text-slate-500 relative z-10">
                                <div class="flex justify-between items-center border-b border-dashed border-slate-100 pb-3">
                                    <span class="flex items-center gap-2 font-bold"><i class="far fa-clock w-4 text-center text-slate-400"></i> Jam:</span>
                                    <span class="font-black text-blue-600 text-[13px] print:text-black">{{ $mulai }} - {{ $selesai }} WIB</span>
                                </div>
                                <div class="flex justify-between items-start border-b border-dashed border-slate-100 pb-3">
                                    <span class="flex items-center gap-2 font-bold whitespace-nowrap mt-0.5"><i class="far fa-user w-4 text-center text-slate-400"></i> Guru:</span>
                                    <span class="font-extrabold text-slate-700 uppercase text-right leading-tight">
                                        {{ $guru->name ?? auth()->user()->name ?? '-' }}
                                    </span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="flex items-center gap-2 font-bold"><i class="far fa-building w-4 text-center text-slate-400"></i> Ruang:</span>
                                    <span class="font-extrabold text-slate-700 uppercase">Ruang Kelas {{ $namaKelas }}</span>
                                </div>
                            </div>

                            <!-- PERBAIKAN: Tombol digabung jadi 1 tombol untuk materi/tugas -->
                            <div class="px-6 pb-6 mt-auto print:hidden bg-white relative z-10 space-y-3">
                                <a href="{{ url('guru/jadwal/'.$jadwal->id.'/absensi?mode=harian&tanggal='.date('Y-m-d')) }}" 
                                   class="block w-full py-2.5 rounded-xl font-bold text-xs transition-colors duration-200 text-center btn-outline-green flex items-center justify-center gap-2">
                                    <i class="fas fa-sign-in-alt"></i> Buka Kelas / Absen
                                </a>
                                
                                <a href="{{ url('guru/jadwal/'.$jadwal->id.'/materi-tugas') }}" 
                                   class="block w-full py-2.5 rounded-xl font-bold text-xs transition-colors duration-200 text-center btn-outline-blue flex items-center justify-center gap-2">
                                    <i class="fas fa-folder-open"></i> Kelola Materi & Tugas
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-center py-12 px-4 bg-white rounded-3xl border border-slate-100 shadow-sm print:hidden animate-fade-in-up">
                <div class="w-16 h-16 bg-blue-50 rounded-full flex items-center justify-center mx-auto mb-4 text-blue-500 shadow-inner">
                    <i class="fas fa-mug-hot text-2xl"></i>
                </div>
                <h4 class="font-black text-lg text-slate-800 mb-1.5 tracking-tight">Tidak Ada Jadwal Hari Ini</h4>
                <p class="text-sm font-medium text-slate-500">Anda dapat beristirahat sejenak, tidak ada jadwal untuk hari ini.</p>
            </div>
        @endif
    </div>

    <!-- =========================================================================
         SECTION 2: JADWAL HARI LAINNYA
    ========================================================================== -->
    <div class="mt-10 print:mt-8 pt-8 border-t border-slate-100 print:border-none">
        <div class="flex items-center justify-between mb-6 print:hidden">
            <h2 class="text-lg font-black text-slate-800 flex items-center gap-3 tracking-tight">
                <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shadow-sm border border-indigo-100">
                    <i class="far fa-calendar-alt text-sm"></i>
                </div>
                Jadwal Hari Lainnya
            </h2>
            <span class="bg-indigo-600 text-white px-3 py-1.5 rounded-full text-[11px] font-extrabold shadow-md shadow-indigo-500/20 tracking-wide">
                {{ count($jadwalHariLain) }} Sesi Kelas
            </span>
        </div>

        @if(count($jadwalHariLain) > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6 items-start print:grid-cols-1">
                @foreach($jadwalHariLain as $index => $jadwal)
                    @php
                        $mulai = date('H:i', strtotime($jadwal->jam_mulai));
                        $selesai = date('H:i', strtotime($jadwal->jam_selesai));
                        $namaMapel = isset($jadwal->mata_pelajaran) ? $jadwal->mata_pelajaran : (\App\Models\MataPelajaran::find($jadwal->mapel_id)->nama_mapel ?? 'Belum Diatur');
                        $namaKelas = $jadwal->kelas->nama_kelas ?? '-';
                        $jumlahSiswa = \App\Models\User::where('role', 'ortu')->whereRaw('LOWER(kelas) = ?', [strtolower(trim($namaKelas))])->count();
                        
                        $gradients = [
                            'from-blue-500 to-blue-600',
                            'from-indigo-500 to-indigo-600',
                            'from-sky-500 to-blue-500',
                        ];
                        $headerColor = $gradients[$index % count($gradients)];
                    @endphp

                    <div class="animate-fade-in-up h-full" style="animation-delay: {{ $loop->index * 100 }}ms;">
                        <!-- PERBAIKAN: shadow-xl dipasang statis, hover hanya translate-y -->
                        <div class="bg-white rounded-[2rem] shadow-xl border border-slate-100 flex flex-col h-full overflow-hidden group transform transition-transform duration-300 hover:-translate-y-2 print:shadow-none print:border-slate-300 print:transform-none print:break-inside-avoid">
                            
                            <div class="bg-gradient-to-br {{ $headerColor }} print:bg-transparent print:border-b p-6 text-white print:text-black relative overflow-hidden">
                                <i class="fas fa-layer-group absolute -left-2 -bottom-2 text-7xl text-white opacity-10 group-hover:rotate-12 transition-transform duration-500 pointer-events-none print:hidden"></i>

                                <div class="flex justify-between items-start mb-3 print:hidden relative z-10">
                                    <h3 class="text-xl font-black uppercase tracking-tight drop-shadow-sm pr-4">{{ $namaMapel }}</h3>
                                    <span class="bg-white/20 text-white text-[10px] font-black px-3 py-1 rounded-full shadow-sm flex items-center gap-1.5 border border-white/20 shrink-0 uppercase tracking-wider">
                                        <i class="far fa-calendar-alt"></i> {{ $jadwal->hari }}
                                    </span>
                                </div>
                                
                                <div class="flex items-center justify-between mt-2 relative z-10">
                                    <p class="text-xs font-medium flex items-center gap-2 opacity-90 text-white">
                                        <i class="fas fa-layer-group"></i> Kelas: <span class="font-black text-white">{{ $namaKelas }}</span>
                                    </p>
                                    <button type="button" onclick="toggleModal('modalDetailSiswa{{ $jadwal->id }}')" class="px-2.5 py-1 rounded-lg bg-white/20 hover:bg-white/30 text-white text-[10px] font-bold transition-colors border border-white/10 flex items-center gap-1 cursor-pointer">
                                        <i class="fas fa-users"></i> {{ $jumlahSiswa }} Siswa
                                    </button>
                                </div>
                            </div>

                            <div class="px-6 py-5 flex-1 space-y-4 text-xs bg-white text-slate-500 relative z-10">
                                <div class="flex justify-between items-center border-b border-dashed border-slate-100 pb-3">
                                    <span class="flex items-center gap-2 font-bold"><i class="far fa-clock w-4 text-center text-slate-400"></i> Jam:</span>
                                    <span class="font-black text-indigo-600 text-[13px] print:text-black">{{ $mulai }} - {{ $selesai }} WIB</span>
                                </div>
                                <div class="flex justify-between items-start border-b border-dashed border-slate-100 pb-3">
                                    <span class="flex items-center gap-2 font-bold whitespace-nowrap mt-0.5"><i class="far fa-user w-4 text-center text-slate-400"></i> Guru:</span>
                                    <span class="font-extrabold text-slate-700 uppercase text-right leading-tight">
                                        {{ $guru->name ?? auth()->user()->name ?? '-' }}
                                    </span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="flex items-center gap-2 font-bold"><i class="far fa-building w-4 text-center text-slate-400"></i> Ruang:</span>
                                    <span class="font-extrabold text-slate-700 uppercase">Ruang Kelas {{ $namaKelas }}</span>
                                </div>
                            </div>

                            <!-- PERBAIKAN: Tombol digabung jadi 1 tombol untuk materi/tugas -->
                            <div class="px-6 pb-6 mt-auto print:hidden bg-white relative z-10 space-y-3">
                                <a href="{{ url('guru/jadwal/'.$jadwal->id.'/absensi?mode=harian&tanggal='.date('Y-m-d')) }}" 
                                   class="block w-full py-2.5 rounded-xl font-bold text-xs transition-colors duration-200 text-center btn-outline-green flex items-center justify-center gap-2">
                                    <i class="fas fa-sign-in-alt"></i> Buka Kelas / Absen
                                </a>
                                
                                <a href="{{ url('guru/jadwal/'.$jadwal->id.'/materi-tugas') }}" 
                                   class="block w-full py-2.5 rounded-xl font-bold text-xs transition-colors duration-200 text-center btn-outline-blue flex items-center justify-center gap-2">
                                    <i class="fas fa-folder-open"></i> Kelola Materi & Tugas
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-center py-12 px-4 bg-white rounded-3xl border border-slate-100 shadow-sm print:hidden animate-fade-in-up">
                <div class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4 text-slate-400 shadow-inner">
                    <i class="fas fa-calendar-times text-2xl"></i>
                </div>
                <h4 class="font-black text-lg text-slate-800 mb-1.5 tracking-tight">Jadwal Kosong</h4>
                <p class="text-sm font-medium text-slate-500">Anda tidak memiliki alokasi jam mengajar di hari lainnya.</p>
            </div>
        @endif
    </div>

    <!-- ========================================== -->
    <!-- MODAL DAFTAR SISWA (LOOPING UNTUK SEMUA JADWAL) -->
    <!-- ========================================== -->
    @foreach($jadwals as $jadwal)
        @php
            $namaKelas = $jadwal->kelas->nama_kelas ?? '-';
            $siswaKelas = \App\Models\User::where('role', 'ortu')
                ->whereRaw('LOWER(kelas) = ?', [strtolower(trim($namaKelas))])
                ->orderBy('name', 'asc')
                ->get();
            $jumlahSiswaModal = $siswaKelas->count();
        @endphp

        <div id="modalDetailSiswa{{ $jadwal->id }}" class="fixed inset-0 z-[999] flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
            <!-- Backdrop gelap transparan -->
            <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" onclick="toggleModal('modalDetailSiswa{{ $jadwal->id }}')"></div>
            
            <!-- Kontainer Modal -->
            <div class="bg-white rounded-[2rem] shadow-2xl w-full max-w-md mx-4 relative z-10 p-7 overflow-hidden flex flex-col max-h-[85vh]">
                
                <!-- Header Modal -->
                <div class="flex justify-between items-start mb-6">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-blue-50 text-blue-500 flex items-center justify-center shrink-0">
                            <i class="fas fa-user-friends text-lg"></i>
                        </div>
                        <div>
                            <h3 class="font-extrabold text-slate-800 text-lg leading-tight">Daftar Siswa</h3>
                            <p class="text-xs text-slate-400 font-medium mt-0.5">Kelas {{ $namaKelas }} &bull; {{ $jumlahSiswaModal }} Siswa</p>
                        </div>
                    </div>
                    
                    <button type="button" onclick="toggleModal('modalDetailSiswa{{ $jadwal->id }}')" class="text-slate-300 hover:text-slate-500 bg-slate-100 hover:bg-slate-200 w-8 h-8 rounded-full flex items-center justify-center transition-colors">
                        <i class="fas fa-times text-xs"></i>
                    </button>
                </div>
                
                <!-- Body List Siswa -->
                <div class="overflow-y-auto hide-scrollbar flex-1 space-y-3 pr-1">
                    @forelse($siswaKelas as $index => $s)
                        <div class="flex items-center justify-between p-3.5 bg-slate-50/70 hover:bg-blue-50/40 rounded-2xl border border-slate-100/80 transition-colors">
                            <div class="flex items-center gap-3.5">
                                <div class="w-8 h-8 rounded-full bg-blue-100/70 text-blue-600 font-black text-xs flex items-center justify-center shrink-0">
                                    {{ $index + 1 }}
                                </div>
                                <div>
                                    <p class="font-bold text-slate-800 text-sm leading-tight">{{ $s->name }}</p>
                                    <p class="text-[11px] text-slate-400 font-mono mt-0.5">{{ $s->username }}</p>
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-500 text-[10px] font-extrabold tracking-wider border border-emerald-100/60 uppercase">AKTIF</span>
                        </div>
                    @empty
                        <div class="text-center py-10 text-slate-400">
                            <i class="fas fa-users-slash text-4xl mb-3 opacity-30"></i>
                            <p class="text-sm font-bold text-slate-600">Belum Ada Siswa</p>
                            <p class="text-xs text-slate-400">Tidak ada siswa terdaftar pada kelas ini.</p>
                        </div>
                    @endforelse
                </div>

                <!-- Footer Modal -->
                <div class="mt-6 pt-4 flex justify-end">
                    <button type="button" onclick="toggleModal('modalDetailSiswa{{ $jadwal->id }}')" class="px-6 py-2.5 rounded-xl font-bold bg-slate-800 text-white hover:bg-slate-900 transition-colors shadow-sm text-xs">
                        Tutup Daftar
                    </button>
                </div>

            </div>
        </div>
    @endforeach

    @push('scripts')
    <script>
        window.onbeforeprint = function() { document.body.classList.add('printing'); };
        window.onafterprint = function() { document.body.classList.remove('printing'); };
        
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
    </script>
    @endpush
@endsection
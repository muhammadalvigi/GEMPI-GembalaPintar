{{-- PERINTAH EXTENDS HARUS SELALU BERADA DI BARIS PALING ATAS --}}
@extends(Auth::check() && Auth::user()->role === 'ortu' ? 'layouts.ortu' : 'layouts.admin')

@section('content')
@php
    // 1. Deteksi Role (Admin / Guru / Ortu)
    $role = Auth::check() ? Auth::user()->role : 'admin';

    // 2. Peta Warna Tema yang Aman
    if ($role === 'guru') {
        $theme = ['head' => 'bg-emerald-800', 'btn' => 'bg-emerald-600', 'text' => 'text-emerald-800', 'hover' => 'hover:bg-emerald-700', 'ring' => 'ring-emerald-300', 'bg_light' => 'bg-emerald-50', 'bg_page' => 'bg-stone-50', 'text_hover' => 'hover:text-emerald-600'];
    } elseif ($role === 'ortu') {
        $theme = ['head' => 'bg-amber-600', 'btn' => 'bg-amber-500', 'text' => 'text-amber-700', 'hover' => 'hover:bg-amber-600', 'ring' => 'ring-amber-300', 'bg_light' => 'bg-amber-50', 'bg_page' => 'bg-[#fbf8f3]', 'text_hover' => 'hover:text-amber-600'];
    } else {
        $theme = ['head' => 'bg-blue-800', 'btn' => 'bg-blue-600', 'text' => 'text-blue-800', 'hover' => 'hover:bg-blue-700', 'ring' => 'ring-blue-300', 'bg_light' => 'bg-blue-50', 'bg_page' => 'bg-slate-50', 'text_hover' => 'hover:text-blue-600'];
    }

    // ==========================================
    // MESIN KALENDER REAL-TIME MENGGUNAKAN CARBON
    // ==========================================
    use Carbon\Carbon;
    
    // Set zona waktu ke Indonesia
    $hariIni = Carbon::now('Asia/Jakarta');
    $tahunAktif = $hariIni->year;
    $bulanAktif = $hariIni->month;
    $tanggalHariIni = $hariIni->day; // Angka tanggal hari ini (misal: 15)

    $namaBulanList = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $namaBulan = $namaBulanList[$bulanAktif - 1];

    // Kalkulasi Kotak Kalender
    $awalBulan = Carbon::createFromDate($tahunAktif, $bulanAktif, 1, 'Asia/Jakarta');
    $hariPertama = $awalBulan->dayOfWeek; // 0=Minggu, 1=Senin, ..., 6=Sabtu
    $jumlahHari = $awalBulan->daysInMonth;
    $hariBulanLalu = $awalBulan->copy()->subMonth()->daysInMonth;
@endphp

<!-- Container Utama Halaman -->
<div class="-m-6 {{ $theme['bg_page'] }} min-h-screen pb-12 transition-colors duration-500">
    
    <!-- Hero Banner Dinamis -->
    <div class="{{ $theme['head'] }} text-white py-12 px-6 md:px-12 text-center mb-6 shadow-md transition-colors duration-500">
        <p class="text-[11px] font-bold tracking-[0.2em] text-white/70 uppercase mb-2">Informasi Sekolah</p>
        <h1 class="text-3xl md:text-4xl font-black mb-3" style="font-family: 'Georgia', serif;">Kalender Akademik</h1>
        <p class="text-white/80 text-sm max-w-xl mx-auto font-light">Jadwal lengkap kegiatan, ujian, hari libur, dan agenda sekolah sepanjang tahun.</p>
    </div>

    <div class="max-w-7xl mx-auto px-4 md:px-8">
        
        <button onclick="history.back()" class="flex items-center gap-2 text-sm font-bold text-gray-500 {{ $theme['text_hover'] }} transition-colors w-fit px-4 py-2 bg-white rounded-xl shadow-sm border border-gray-200 mb-6 group">
            <i class="fas fa-arrow-left group-hover:-translate-x-1 transition-transform"></i> Kembali ke Dasbor
        </button>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- KALENDER -->
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm overflow-hidden">
                    <div class="{{ $theme['head'] }} text-white p-4 flex items-center justify-between transition-colors duration-500">
                        <button onclick="alert('Fitur bulan sebelumnya sedang dikembangkan')" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 flex items-center justify-center text-xs transition-colors"><i class="fas fa-chevron-left"></i></button>
                        
                        <!-- Judul Kalender Real-Time -->
                        <h2 id="cal-title" class="text-lg font-bold" style="font-family: 'Georgia', serif;">{{ $namaBulan }} {{ $tahunAktif }}</h2>
                        
                        <div class="flex items-center gap-2">
                            <button onclick="alert('Fitur bulan selanjutnya sedang dikembangkan')" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 flex items-center justify-center text-xs transition-colors"><i class="fas fa-chevron-right"></i></button>
                            <button class="{{ $theme['btn'] }} {{ $theme['hover'] }} text-white text-xs font-bold px-3 py-1.5 rounded-lg transition-colors shadow-sm">Hari Ini</button>
                        </div>
                    </div>

                    <div class="p-4 md:p-6" id="cal-container">
                        <div class="grid grid-cols-7 text-center text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-2">
                            <div>MIN</div><div>SEN</div><div>SEL</div><div>RAB</div><div>KAM</div><div>JUM</div><div>SAB</div>
                        </div>

                        <!-- Grid Tanggal Real-Time -->
                        <div class="grid grid-cols-7 gap-1 text-xs" id="cal-grid">
                            
                            <!-- 1. Menampilkan Sisa Tanggal Bulan Lalu -->
                            @for ($i = 0; $i < $hariPertama; $i++)
                                <div class="min-h-[70px] p-1 text-gray-300 font-medium flex flex-col justify-start items-center pt-2">
                                    {{ $hariBulanLalu - $hariPertama + $i + 1 }}
                                </div>
                            @endfor
                            
                            <!-- 2. Menampilkan Tanggal Bulan Ini (Otomatis Cek Hari Ini) -->
                            @for ($i = 1; $i <= $jumlahHari; $i++)
                                @php
                                    // Deteksi akhir pekan (Minggu=0, Sabtu=6)
                                    $hariDalamMinggu = ($hariPertama + $i - 1) % 7;
                                    $isAkhirPekan = in_array($hariDalamMinggu, [0, 6]);
                                    $warnaTeks = $isAkhirPekan ? 'text-red-500 font-bold hover:bg-red-50' : 'text-gray-700 font-medium hover:bg-gray-50';
                                @endphp

                                @if($i == $tanggalHariIni)
                                    <!-- KOTAK HARI INI (DI-HIGHLIGHT) -->
                                    <div class="cal-date min-h-[70px] p-1 border border-gray-100 rounded-lg {{ $theme['bg_light'] }} cursor-pointer transition-all shadow-sm ring-2 {{ $theme['ring'] }} z-10 scale-105" onclick="selectDate(this)">
                                        <span class="w-6 h-6 rounded-full {{ $theme['head'] }} text-white flex items-center justify-center font-bold mx-auto text-xs mt-1">{{ $i }}</span>
                                    </div>
                                @else
                                    <!-- KOTAK BIASA -->
                                    <div class="cal-date min-h-[70px] p-1 {{ $warnaTeks }} border border-gray-100 rounded-lg cursor-pointer transition-all flex flex-col justify-start items-center pt-2" onclick="selectDate(this)">
                                        {{ $i }}
                                    </div>
                                @endif
                            @endfor

                            <!-- 3. Menampilkan Tanggal Bulan Depan (Agar Kotak Genap) -->
                            @php
                                $totalKotak = $hariPertama + $jumlahHari;
                                $sisaKotak = $totalKotak > 35 ? 42 - $totalKotak : 35 - $totalKotak;
                            @endphp
                            @for ($i = 1; $i <= $sisaKotak; $i++)
                                <div class="min-h-[70px] p-1 text-gray-300 font-medium flex flex-col justify-start items-center pt-2">
                                    {{ $i }}
                                </div>
                            @endfor

                        </div>
                    </div>
                </div>

                <!-- Box Detail Kegiatan -->
                <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm p-6">
                    <h3 id="kegiatan-title" class="text-sm font-bold text-gray-700 flex items-center gap-2 mb-4">
                        <i class="fas fa-list {{ $theme['text'] }}"></i> Kegiatan Bulan Ini
                    </h3>
                    <div class="bg-gray-50/60 p-4 rounded-xl border border-gray-100 flex items-center justify-between hover:shadow-sm transition-shadow">
                        <div class="flex items-center gap-4">
                            <div class="text-center">
                                <span class="text-xl font-black text-gray-800 block leading-none">28</span>
                                <span class="text-[9px] font-bold text-gray-400 uppercase">OKT</span>
                            </div>
                            <div class="border-l border-gray-200 pl-4">
                                <h4 class="font-bold text-gray-800 text-sm">Upacara Sumpah Pemuda</h4>
                                <div class="flex items-center gap-3 mt-1">
                                    <span class="bg-blue-50 text-blue-600 border border-blue-200 text-[10px] font-bold px-2 py-0.5 rounded">Kegiatan</span>
                                    <span class="text-xs text-gray-400 font-medium"><i class="far fa-calendar mr-1"></i> Wajib bagi Guru & Siswa</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SIDEBAR FILTER -->
            <div class="space-y-6">
                <!-- Card Tahun -->
                <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm p-5">
                    <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-3 flex items-center gap-2"><i class="far fa-calendar"></i> Tahun Aktif</h4>
                    <div class="flex flex-wrap gap-2">
                        <button class="btn-year px-4 py-1.5 rounded-lg {{ $theme["btn"] }} text-white shadow-md transform scale-105 border-transparent text-xs font-bold transition-all">
                            {{ $tahunAktif }}
                        </button>
                    </div>
                </div>

                <!-- Card Keterangan -->
                <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm p-5">
                    <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-3 flex items-center gap-2"><i class="fas fa-tags"></i> Keterangan</h4>
                    <div class="space-y-2 text-xs font-semibold text-gray-600">
                        <div class="flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full bg-red-500"></span> Hari Libur / Akhir Pekan</div>
                        <div class="flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span> Kegiatan Sekolah</div>
                        <div class="flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full {{ $theme['head'] }}"></span> Hari Ini</div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function selectDate(element) {
        document.querySelectorAll('.cal-date').forEach(date => {
            date.classList.remove('ring-2', 'ring-offset-2', '{{ $theme["ring"] }}', 'scale-105', 'z-10', 'shadow-md');
        });
        element.classList.add('ring-2', 'ring-offset-2', '{{ $theme["ring"] }}', 'scale-105', 'z-10', 'shadow-md');
    }
</script>
@endpush
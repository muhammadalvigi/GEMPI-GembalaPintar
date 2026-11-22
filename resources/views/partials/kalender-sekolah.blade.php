@php
    use Carbon\Carbon;
    
    // 1. Setup Zona Waktu ke Indonesia (Real-Time)
    $hariIni = Carbon::now('Asia/Jakarta');
    $tahunAktif = $hariIni->year;
    $bulanAktif = $hariIni->month;
    $tanggalHariIni = $hariIni->day; // Angka tanggal hari ini

    $namaBulanList = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $namaBulan = $namaBulanList[$bulanAktif - 1];

    $awalBulan = Carbon::createFromDate($tahunAktif, $bulanAktif, 1, 'Asia/Jakarta');
    $hariPertama = $awalBulan->dayOfWeek; // 0=Minggu, 1=Senin, dst.
    $jumlahHari = $awalBulan->daysInMonth;

    // =========================================================
    // LINK WEBSITE ASLI SD GEMBALA BAIK 1 PONTIANAK
    // =========================================================
    $urlWebAsli = "https://sdgembalabaik1ptk.sch.id/kalender-akademik"; 
    // =========================================================
@endphp

<!-- Container Utama Bagian Kalender -->
<div class="bg-slate-50/50 rounded-[2rem] p-6 md:p-8 border border-gray-100 mb-8 mt-10">
    
    <!-- Bagian Header Utama -->
    <div class="flex flex-col md:flex-row justify-between md:items-start gap-4 mb-8">
        <div>
            <h2 class="text-2xl md:text-3xl font-black text-blue-900 tracking-tight">Kalender Akademik</h2>
            <p class="text-sm text-gray-500 mt-1">Jadwal kegiatan, ujian, dan hari libur sekolah sepanjang tahun ajaran.</p>
        </div>
        <!-- TOMBOL 1: Mengarah ke Web SD Gembala Baik (Tab Baru) -->
        <a href="{{ $urlWebAsli }}" target="_blank" class="w-fit px-5 py-2.5 rounded-full border border-blue-200 text-blue-800 font-bold text-sm hover:bg-blue-50 transition-colors flex items-center gap-2 shrink-0 bg-white shadow-sm">
            Kalender Lengkap <i class="fas fa-arrow-right"></i>
        </a>
    </div>

    <!-- Bagian Konten (Kiri & Kanan) -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 lg:gap-12">
        
        <!-- KOLOM KIRI: Widget Kalender Biru -->
        <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden h-fit">
            
            <!-- Top Bar Biru -->
            <div class="bg-[#2563eb] text-white p-5 flex justify-between items-center">
                <h3 class="font-bold text-lg">{{ $namaBulan }} {{ $tahunAktif }}</h3>
                <!-- TOMBOL 2: Mengarah ke Web SD Gembala Baik (Tab Baru) -->
                <a href="{{ $urlWebAsli }}" target="_blank" class="text-[11px] text-white/90 hover:text-white font-medium flex items-center gap-1.5 transition-colors">
                    Buka Penuh <i class="fas fa-external-link-alt"></i>
                </a>
            </div>

            <!-- Grid Tanggal -->
            <div class="p-6 md:p-8">
                <!-- Nama Hari -->
                <div class="grid grid-cols-7 text-center text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-4">
                    <div>MIN</div><div>SEN</div><div>SEL</div><div>RAB</div><div>KAM</div><div>JUM</div><div>SAB</div>
                </div>

                <!-- Angka Tanggal -->
                <div class="grid grid-cols-7 gap-y-4 text-sm text-center font-medium">
                    
                    <!-- Kotak Kosong (Sebelum Tanggal 1) -->
                    @for ($i = 0; $i < $hariPertama; $i++)
                        <div></div>
                    @endfor

                    <!-- Looping Tanggal Bulan Ini -->
                    @for ($i = 1; $i <= $jumlahHari; $i++)
                        @php
                            $hariDalamMinggu = ($hariPertama + $i - 1) % 7;
                            $isAkhirPekan = in_array($hariDalamMinggu, [0, 6]); // Deteksi Minggu & Sabtu
                            $warnaTeks = $isAkhirPekan ? 'text-red-500 font-bold' : 'text-gray-700';
                        @endphp

                        <div class="flex items-center justify-center">
                            @if($i == $tanggalHariIni)
                                <!-- HARI INI (Lingkaran Biru Solid) -->
                                <span class="w-8 h-8 rounded-full bg-blue-600 text-white shadow-md flex items-center justify-center font-bold">{{ $i }}</span>
                            @else
                                <!-- HARI BIASA -->
                                <span class="{{ $warnaTeks }} w-8 h-8 flex items-center justify-center">{{ $i }}</span>
                            @endif
                        </div>
                    @endfor
                </div>

                <!-- Legend Titik Keterangan -->
                <div class="flex flex-wrap justify-center gap-4 mt-8 text-[10px] font-bold text-gray-400">
                    <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-red-500"></span> Libur</div>
                    <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> Ujian</div>
                    <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span> Kegiatan</div>
                    <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Akademik</div>
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN: Daftar Kegiatan -->
        <div class="pt-2">
            <h4 class="text-[11px] font-bold text-blue-500 uppercase tracking-wider mb-5 flex items-center gap-2">
                <i class="far fa-clock"></i> KEGIATAN MENDATANG
            </h4>
            
            <div class="space-y-4">
                <!-- Kegiatan 1 -->
                <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-100 flex gap-5 items-center">
                    <div class="text-center shrink-0 w-12">
                        <span class="block text-2xl font-black text-red-500 leading-none">02</span>
                        <span class="block text-[10px] font-bold text-red-400 uppercase tracking-widest mt-1">NOV</span>
                    </div>
                    <div class="border-l border-gray-100 pl-5">
                        <h5 class="font-bold text-gray-800 text-sm">Hari Peringatan Arwah Orang Beriman</h5>
                        <span class="inline-block mt-2 bg-red-50 text-red-500 text-[9px] font-bold px-2 py-0.5 rounded tracking-wide">LIBUR</span>
                    </div>
                </div>

                <!-- Kegiatan 2 -->
                <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-100 flex gap-5 items-center">
                    <div class="text-center shrink-0 w-12">
                        <span class="block text-2xl font-black text-emerald-500 leading-none">25</span>
                        <span class="block text-[10px] font-bold text-emerald-400 uppercase tracking-widest mt-1">NOV</span>
                    </div>
                    <div class="border-l border-gray-100 pl-5">
                        <h5 class="font-bold text-gray-800 text-sm">Hari Guru</h5>
                        <span class="inline-block mt-2 bg-emerald-50 text-emerald-500 text-[9px] font-bold px-2 py-0.5 rounded tracking-wide">AKADEMIK</span>
                    </div>
                </div>
            </div>

            <!-- TOMBOL 3: Mengarah ke Web SD Gembala Baik (Tab Baru) -->
            <a href="{{ $urlWebAsli }}" target="_blank" class="inline-block mt-6 text-xs font-bold text-blue-800 hover:text-blue-600 transition-colors">
                Lihat semua kegiatan &rarr;
            </a>
        </div>
        
    </div>
</div>
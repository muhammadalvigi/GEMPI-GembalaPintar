@extends('layouts.guru')

@section('title', 'Data Siswa Diajar')

@push('styles')
<style>
    @keyframes fadeInUp {
        0% { opacity: 0; transform: translateY(15px); }
        100% { opacity: 1; transform: translateY(0); }
    }
    .animate-fade-in-up {
        opacity: 0;
        animation: fadeInUp 0.5s ease-out forwards;
    }
    .scroll-hide::-webkit-scrollbar { display: none; }
    .scroll-hide { -ms-overflow-style: none; scrollbar-width: none; }

    input[type=number]::-webkit-inner-spin-button, 
    input[type=number]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
    input[type=number] { -moz-appearance: textfield; }

    @media print {
        @page { size: A4 landscape; margin: 1cm 1.5cm; }
        body { background: white !important; -webkit-print-color-adjust: exact; color: black !important; }
        #sidebar, header, .print-hidden, #toast-container { display: none !important; }
        .flex-1 { margin: 0 !important; padding: 0 !important; }
        main { padding: 0 !important; background: white !important; }
        .max-w-7xl { max-width: 100% !important; margin: 0 !important; }
        .print-show { display: block !important; }
        .print-table { width: 100%; border-collapse: collapse; margin-top: 15px; margin-bottom: 20px; }
        .print-table th, .print-table td { border: 1px solid black !important; padding: 6px 8px !important; font-size: 10px !important; color: black !important; vertical-align: top; }
        .print-table th { font-weight: bold !important; text-align: center !important; text-transform: uppercase; background-color: #f3f4f6 !important; }
    }
</style>
@endpush

@section('content')

<!-- ========================================================= -->
<!-- 1. TAMPILAN WEB (AKAN DISEMBUNYIKAN SAAT DI-PRINT)        -->
<!-- ========================================================= -->
<div class="max-w-7xl mx-auto space-y-6 animate-fade-in-up print-hidden">
    
    <!-- Alert Notifikasi Error -->
    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-600 px-4 py-3 rounded-2xl flex flex-col gap-1 shadow-sm">
            @foreach($errors->all() as $error)
                <span class="font-bold text-sm"><i class="fas fa-exclamation-triangle mr-2"></i> {{ $error }}</span>
            @endforeach
        </div>
    @endif

    <div class="relative bg-gradient-to-r from-blue-600 via-blue-500 to-indigo-600 rounded-[2.5rem] p-8 lg:p-10 shadow-xl shadow-blue-600/20 overflow-hidden group">
        <div class="absolute top-0 right-0 w-72 h-72 bg-white/10 rounded-full blur-3xl animate-pulse"></div>
        <div class="absolute -bottom-10 left-10 w-40 h-40 bg-indigo-300/20 rounded-full blur-2xl"></div>
        
        <div class="relative z-10 flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
            <div class="animate-fade-in-up">
                <div class="flex items-center gap-3 mb-3">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/20 text-white text-[10px] font-black uppercase tracking-widest backdrop-blur-md border border-white/20">
                        <i class="fas fa-graduation-cap"></i> Akademik Siswa
                    </span>
                </div>
                <h1 class="text-3xl lg:text-4xl font-black text-white tracking-tight leading-tight drop-shadow-sm mb-2">
                    Daftar Siswa Diajar
                </h1>
                <p class="text-blue-50 text-sm font-medium max-w-xl opacity-90 leading-relaxed mt-2">
                    Kelola dan pantau daftar siswa dari seluruh kelas yang Anda ampu pada semester ini dengan mudah.
                </p>
            </div>
            
            <div class="hidden lg:block animate-fade-in-up" style="animation-delay: 100ms;">
                 <i class="fas fa-users text-7xl text-white opacity-20 transform rotate-12"></i>
            </div>
        </div>
    </div>

    <!-- Filter Kelas & Tombol Cetak/Excel -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 md:p-6 flex flex-col md:flex-row md:items-center justify-between gap-5 animate-fade-in-up" style="animation-delay: 150ms;">
        <div class="flex flex-col md:flex-row md:items-center gap-4 flex-1">
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                <i class="fas fa-filter"></i>
            </div>
            <div class="mr-4">
                <h3 class="font-black text-slate-800 text-sm">Filter Berdasarkan Kelas</h3>
                <p class="text-xs text-slate-500 font-medium">Pilih salah satu kelas untuk menyaring data siswa.</p>
            </div>
            
            <div class="flex items-center gap-2 overflow-x-auto pb-2 md:pb-0 scroll-hide w-full md:w-auto">
                <a href="{{ route('guru.siswa') }}" 
                   class="shrink-0 px-4 py-2 rounded-xl text-xs font-bold transition-all {{ request('kelas') == '' ? 'bg-blue-600 text-white shadow-md shadow-blue-500/20' : 'bg-slate-50 text-slate-600 hover:bg-slate-100 border border-slate-200/60' }}">
                    Semua Kelas
                </a>
                @if(isset($kelasDiajar))
                    @foreach($kelasDiajar as $k)
                        <a href="{{ route('guru.siswa', ['kelas' => $k]) }}" 
                           class="shrink-0 px-4 py-2 rounded-xl text-xs font-bold transition-all {{ request('kelas') == $k ? 'bg-blue-600 text-white shadow-md shadow-blue-500/20' : 'bg-slate-50 text-slate-600 hover:bg-slate-100 border border-slate-200/60' }}">
                            Kelas {{ $k }}
                        </a>
                    @endforeach
                @endif
            </div>
        </div>

        <div class="flex items-center gap-3 shrink-0 border-t md:border-t-0 md:border-l border-slate-100 pt-4 md:pt-0 md:pl-5">
             <button type="button" onclick="window.print()" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-all flex items-center justify-center gap-2 cursor-pointer border border-slate-200/60">
                <i class="fas fa-print"></i> Cetak / PDF
            </button>
            <a href="{{ route('guru.siswa.export', ['kelas' => request('kelas')]) }}" class="px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-xs shadow-md shadow-emerald-500/20 transition-all transform hover:-translate-y-0.5 flex items-center justify-center gap-2 cursor-pointer">
                <i class="fas fa-file-excel"></i> Unduh Excel
            </a>
        </div>
    </div>

    <!-- PERBAIKAN: Mengubah div penampung menjadi <form> agar data bisa dikirim ke server -->
    <form action="{{ route('guru.siswa.simpan-nilai') }}" method="POST" class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden animate-fade-in-up flex flex-col" style="animation-delay: 200ms;">
        @csrf

        <div class="p-4 border-b border-slate-100 bg-slate-50/50 flex justify-between items-center">
            <h2 class="text-sm font-black text-slate-800 tracking-tight flex items-center gap-2">
                <i class="fas fa-user-edit text-blue-500"></i> Data & Evaluasi Penilaian Siswa
            </h2>
            <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md flex items-center justify-center gap-2 transition-colors shrink-0">
                <i class="fas fa-save"></i> Simpan Penilaian
            </button>
        </div>

        <div class="overflow-x-auto flex-1">
            <table class="w-full text-left border-collapse" x-data="{
                getPredikat(nilai) {
                    if(!nilai || nilai === '') return '-';
                    let n = parseInt(nilai);
                    if(n >= 90) return 'A';
                    if(n >= 80) return 'B';
                    if(n >= 70) return 'C';
                    return 'D';
                },
                getColor(predikat) {
                    if(predikat === 'A') return 'text-emerald-600 bg-emerald-50 border-emerald-200';
                    if(predikat === 'B') return 'text-blue-600 bg-blue-50 border-blue-200';
                    if(predikat === 'C') return 'text-amber-600 bg-amber-50 border-amber-200';
                    if(predikat === 'D') return 'text-rose-600 bg-rose-50 border-rose-200';
                    return 'text-slate-400 bg-slate-50 border-slate-100';
                }
            }">
                <thead>
                    <tr class="bg-white border-b-2 border-slate-100 text-[10px] uppercase tracking-widest text-slate-400">
                        <th class="px-6 py-4 font-black w-12 text-center">No</th>
                        <th class="px-6 py-4 font-black min-w-[180px]">Identitas Siswa</th>
                        <th class="px-6 py-4 font-black text-center">Kelas</th>
                        <th class="px-6 py-4 font-black text-center w-32">Status Pengumpulan</th>
                        <th class="px-6 py-4 font-black text-center w-36">Nilai Tugas</th>
                        <th class="px-6 py-4 font-black text-center w-24">Predikat</th>
                        <th class="px-6 py-4 font-black text-center w-56">Catatan Perilaku</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($siswas as $index => $siswa)
                        @php 
                            $initials = strtoupper(substr($siswa->name, 0, 2)); 
                            $isSubmitted = false; 
                            // Mengambil data lama dari database jika ada
                            $nilaiLama = isset($nilais[$siswa->id]) ? $nilais[$siswa->id]->nilai_tugas : '';
                        @endphp
                        
                        <!-- MENGHUBUNGKAN DATA DARI DATABASE KE ALPINE JS STATE -->
                        <tr class="hover:bg-blue-50/20 transition-colors group" x-data="{ 
                                nilaiSiswa: '{{ $nilaiLama }}',
                                catatanSiswa: {{ isset($nilais[$siswa->id]) ? json_encode($nilais[$siswa->id]->catatan_perilaku) : "''" }},
                                modalCatatan: false
                            }">
                            
                            <!-- HIDDEN INPUT: Ini rahasianya! Menghubungkan Modal (di luar tabel) agar tetap tersubmit bersama Form -->
                            <input type="hidden" name="catatan[{{ $siswa->id }}]" x-model="catatanSiswa">

                            <td class="px-6 py-4 text-center text-sm font-bold text-slate-400">{{ $index + 1 }}</td>
                            
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full bg-blue-600 text-white flex items-center justify-center text-xs font-black shadow-sm shrink-0">
                                        {{ $initials }}
                                    </div>
                                    <div>
                                        <p class="font-black text-slate-800 text-sm group-hover:text-blue-600 transition-colors">{{ $siswa->name }}</p>
                                        <p class="text-[10px] text-slate-400 font-mono mt-0.5">NIS/ID: {{ $siswa->username }}</p>
                                    </div>
                                </div>
                            </td>
                            
                            <td class="px-6 py-4 text-center">
                                <span class="text-[11px] font-bold text-slate-700 bg-blue-50 text-blue-700 px-3 py-1 rounded-lg border border-blue-100/50 whitespace-nowrap">Kelas {{ $siswa->kelas ?? '-' }}</span>
                            </td>

                            <td class="px-6 py-4 text-center">
                                @if($isSubmitted)
                                    <div class="inline-flex items-center gap-1.5 bg-emerald-50 text-emerald-600 border border-emerald-200 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider shadow-sm">
                                        <i class="fas fa-check-circle"></i> Sudah Kumpul
                                    </div>
                                @else
                                    <div class="inline-flex items-center gap-1.5 bg-rose-50 text-rose-600 border border-rose-200 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider shadow-sm">
                                        <i class="fas fa-times-circle"></i> Belum Kumpul
                                    </div>
                                @endif
                            </td>

                            <td class="px-6 py-4 text-center">
                                <div class="relative w-24 mx-auto">
                                    <input type="number" min="0" max="100" name="nilai[{{ $siswa->id }}]" x-model="nilaiSiswa" placeholder="0" 
                                        class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-center text-sm font-black text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all placeholder-slate-300">
                                    <span class="absolute right-2 top-1/2 -translate-y-1/2 text-[9px] font-bold text-slate-400 pointer-events-none">/100</span>
                                </div>
                            </td>

                            <td class="px-6 py-4 text-center">
                                <span class="px-3 py-1 rounded-lg text-xs font-black border" 
                                      :class="getColor(getPredikat(nilaiSiswa))"
                                      x-text="getPredikat(nilaiSiswa)">
                                </span>
                            </td>

                            <td class="px-6 py-4 text-center align-middle relative">
                                <!-- Preview Teks Catatan -->
                                <div x-show="catatanSiswa !== null && catatanSiswa !== ''" style="display: none;" class="mb-2 text-left animate-fade-in-up">
                                    <div class="p-2.5 bg-amber-50/80 border border-amber-200/60 rounded-xl relative group/note">
                                        <i class="fas fa-quote-left text-amber-300 text-[10px] absolute top-2.5 left-2.5"></i>
                                        <p class="text-[10px] text-slate-700 italic line-clamp-2 leading-relaxed pl-5 pr-1" x-text="catatanSiswa"></p>
                                    </div>
                                </div>
                                
                                <button type="button" @click="modalCatatan = true" class="inline-flex w-full justify-center items-center gap-2 bg-white text-amber-500 hover:bg-amber-500 hover:text-white px-3 py-1.5 rounded-lg text-[10px] font-black uppercase tracking-wider transition-all shadow-sm border border-amber-200/60 hover:border-amber-500" :class="(catatanSiswa !== null && catatanSiswa !== '') ? 'bg-amber-50 border-amber-200 text-amber-600' : ''">
                                    <i class="fas" :class="(catatanSiswa !== null && catatanSiswa !== '') ? 'fa-pen' : 'fa-plus'"></i> 
                                    <span x-text="(catatanSiswa !== null && catatanSiswa !== '') ? 'Edit Catatan' : 'Tulis Catatan'"></span>
                                </button>

                                <!-- MODAL MENGGUNAKAN x-teleport -->
                                <template x-teleport="body">
                                    <div x-show="modalCatatan" style="display: none;" class="fixed inset-0 z-[999] flex items-center justify-center text-left print-hidden">
                                        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="modalCatatan = false" x-transition.opacity></div>
                                        
                                        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-xl mx-4 relative z-10 p-6 md:p-8 border border-slate-100" x-transition.scale.origin.center>
                                            <div class="flex justify-between items-center mb-5 pb-4 border-b border-slate-100">
                                                <h3 class="font-black text-slate-800 flex items-center gap-3 text-lg">
                                                    <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center shadow-inner">
                                                        <i class="fas fa-comment-dots"></i>
                                                    </div>
                                                    Catatan Perilaku & Evaluasi
                                                </h3>
                                                <button type="button" @click="modalCatatan = false" class="text-slate-400 hover:text-red-500 bg-slate-50 hover:bg-red-50 w-8 h-8 rounded-full flex items-center justify-center transition-colors">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>
                                            
                                            <div class="flex items-center gap-4 p-4 bg-blue-50/40 rounded-2xl border border-blue-100/50 mb-6">
                                                <div class="w-12 h-12 rounded-full bg-blue-600 text-white flex items-center justify-center font-black shadow-sm">
                                                    {{ $initials }}
                                                </div>
                                                <div>
                                                    <p class="font-black text-slate-800 text-base leading-tight">{{ $siswa->name }}</p>
                                                    <p class="text-[11px] font-bold text-blue-600 mt-1 uppercase tracking-wider">
                                                        Kelas {{ $siswa->kelas ?? '-' }} &bull; NIS: {{ $siswa->username }}
                                                    </p>
                                                </div>
                                            </div>

                                            <div class="space-y-3">
                                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider">Deskripsi Evaluasi / Perilaku</label>
                                                <textarea x-model="catatanSiswa" rows="5" class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-4 py-3 text-sm font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:bg-white transition-all placeholder-slate-300" placeholder="Contoh: Siswa ini sangat aktif di kelas, namun..."></textarea>
                                                <p class="text-[10px] font-bold text-emerald-600 bg-emerald-50 px-3 py-1.5 rounded-lg border border-emerald-100 flex items-center gap-1.5">
                                                    <i class="fas fa-check-circle"></i> Klik 'Terapkan' lalu tekan tombol 'Simpan Penilaian' di atas tabel.
                                                </p>
                                            </div>

                                            <div class="mt-6 pt-5 border-t border-slate-100 flex justify-end gap-3">
                                                <button type="button" @click="modalCatatan = false" class="px-5 py-2.5 rounded-xl font-bold bg-slate-100 text-slate-500 hover:bg-slate-200 hover:text-slate-700 transition-colors text-xs">
                                                    Batal
                                                </button>
                                                <button type="button" @click="modalCatatan = false" class="px-6 py-2.5 rounded-xl font-black bg-amber-500 text-white hover:bg-amber-600 transition-all transform hover:-translate-y-0.5 text-xs shadow-md shadow-amber-500/20 flex items-center gap-2">
                                                    <i class="fas fa-check"></i> Terapkan Catatan
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-16 text-center text-slate-400">
                                <i class="fas fa-users-slash text-5xl mb-4 opacity-20 block"></i>
                                <p class="font-black text-lg text-slate-600">Tidak Ada Siswa</p>
                                <p class="text-sm mt-1">Belum ada data siswa untuk kelas yang dipilih.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        @if($siswas->count() > 0)
        <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50 flex justify-between items-center">
            <span class="text-[11px] font-bold text-slate-500">Total: <span class="text-blue-600">{{ $siswas->count() }}</span> Siswa Diajar</span>
        </div>
        @endif
    </form>
</div>

<!-- ========================================================= -->
<!-- 2. TAMPILAN CETAK (HANYA MUNCUL SAAT DI-PRINT)            -->
<!-- ========================================================= -->
<div class="hidden print-show w-full text-black" style="font-family: 'Times New Roman', Times, serif;">
    
    <div style="border-bottom: 3px double black; padding-bottom: 8px; margin-bottom: 15px; display: flex; align-items: center; justify-content: center;">
        <img src="{{ asset('logogb1.png') }}" style="width: 75px; height: 75px; object-fit: contain; margin-right: 15px; filter: grayscale(100%);">
        <div style="text-align: center;">
            <h4 style="margin: 0; font-size: 13px; font-weight: bold; text-transform: uppercase;">Yayasan Gembala Baik</h4>
            <h2 style="margin: 0; font-size: 18px; font-weight: 900; text-transform: uppercase; letter-spacing: 1px;">SD Gembala Baik 1 Pontianak</h2>
            <p style="margin: 2px 0 0 0; font-size: 11px; font-style: italic;">Jalan Jendral Ahmad Yani No. 5, Kota Pontianak, Kalimantan Barat</p>
            <p style="margin: 0; font-size: 11px;">Email: sdgembalabaik1ptk@gmail.com | Website: sdgembalabaik1.sch.id</p>
        </div>
        <div style="width: 75px; margin-left: 15px;"></div>
    </div>

    <div style="text-align: center; margin-bottom: 15px;">
        <h3 style="margin: 0; font-size: 14px; font-weight: bold; text-transform: uppercase; text-decoration: underline;">
            Laporan Evaluasi & Daftar Siswa Diajar
        </h3>
    </div>

    <div style="display: flex; justify-content: space-between; font-size: 11px; margin-bottom: 10px; font-weight: bold;">
        <table style="border: none; width: 48%; text-align: left; border-collapse: collapse;">
            <tr><td style="padding: 2px 0; width: 85px; border: none;">Nama Guru</td><td style="padding: 2px 0; border: none;">: {{ $guru->name ?? auth()->user()->name ?? '-' }}</td></tr>
            <tr><td style="padding: 2px 0; border: none;">Wali Kelas</td><td style="padding: 2px 0; border: none;">: {{ $guru->wali_kelas ?? auth()->user()->wali_kelas ?? '-' }}</td></tr>
        </table>
        <table style="border: none; width: 48%; text-align: left; border-collapse: collapse;">
            <tr><td style="padding: 2px 0; width: 85px; border: none;">Filter Kelas</td><td style="padding: 2px 0; border: none;">: {{ request('kelas') ? 'Kelas ' . request('kelas') : 'Semua Kelas' }}</td></tr>
            <tr><td style="padding: 2px 0; border: none;">Tahun Ajaran</td><td style="padding: 2px 0; border: none;">: {{ $ta_aktif->nama_tahun ?? '-' }} / Smt {{ $ta_aktif->semester ?? '-' }}</td></tr>
        </table>
    </div>

    <table class="print-table">
        <thead>
            <tr>
                <th style="width: 4%;">NO</th>
                <th style="width: 12%;">NOMOR INDUK</th>
                <th style="width: 20%;">NAMA SISWA</th>
                <th style="width: 9%;">KELAS</th>
                <th style="width: 10%;">STATUS</th>
                <th style="width: 10%;">NILAI TUGAS</th>
                <th style="width: 10%;">PREDIKAT</th>
                <th style="width: 25%;">CATATAN PERILAKU</th>
            </tr>
        </thead>
        <tbody>
            @forelse($siswas as $index => $siswa)
                @php 
                    $nilaiLama = isset($nilais[$siswa->id]) ? $nilais[$siswa->id]->nilai_tugas : '';
                    $catatanLama = isset($nilais[$siswa->id]) ? $nilais[$siswa->id]->catatan_perilaku : '';
                    
                    // Predikat Logic untuk Print
                    $predikat = '-';
                    if($nilaiLama != ''){
                        if($nilaiLama >= 90) $predikat = 'A';
                        elseif($nilaiLama >= 80) $predikat = 'B';
                        elseif($nilaiLama >= 70) $predikat = 'C';
                        else $predikat = 'D';
                    }
                @endphp
                <tr>
                    <td style="text-align: center;">{{ $index + 1 }}</td>
                    <td style="text-align: center;">{{ $siswa->username }}</td>
                    <td style="text-transform: uppercase; font-weight: bold; text-align: left;">{{ $siswa->name }}</td>
                    <td style="text-align: center; text-transform: uppercase;">{{ $siswa->kelas ?? '-' }}</td>
                    <td style="text-align: center; text-transform: uppercase;">{{ $isSubmitted ?? false ? 'SDH KUMPUL' : 'BLM KUMPUL' }}</td>
                    <td style="text-align: center; font-weight: bold;">{{ $nilaiLama }}</td> 
                    <td style="text-align: center; font-weight: bold;">{{ $predikat }}</td>
                    <td style="font-style: italic; color: #333 !important;">{{ $catatanLama }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align: center; padding: 20px !important;">Tidak ada data siswa untuk kelas yang dipilih.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if($siswas->count() > 0)
    <div style="margin-top: 30px; width: 100%; display: table;">
        <div style="float: right; width: 250px; text-align: center;">
            <p style="margin: 0 0 5px 0; font-size: 11px;">Pontianak, {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}</p>
            <p style="margin: 0 0 50px 0; font-size: 11px;">Guru Pengampu / Wali Kelas,</p>
            <p style="margin: 0; font-size: 11px; font-weight: bold; text-decoration: underline;">( {{ $guru->name ?? auth()->user()->name ?? '-' }} )</p>
        </div>
        <div style="clear: both;"></div>
    </div>
    @endif
</div>
@endsection
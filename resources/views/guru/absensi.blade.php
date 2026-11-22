@extends('layouts.guru')

@section('title', 'Input Kehadiran Siswa')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <div class="flex flex-col xl:flex-row xl:items-end justify-between mb-2 gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800 mb-2">Input Kehadiran Siswa</h1>
            <p class="text-sm text-slate-500 font-medium">Pilih jadwal mengajar untuk menampilkan form absensi.</p>
        </div>
    </div>

    <!-- Filter Pilihan Jadwal -->
    <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-sm mb-6">
        <form action="{{ route('guru.absensi') }}" method="GET" class="flex flex-col md:flex-row gap-4 items-end" id="formPilihJadwal">
            
            <div class="w-full md:w-1/2">
                <label class="block text-[11px] font-black text-slate-400 uppercase tracking-wider mb-2">Pilih Kelas / Jadwal</label>
                <select name="jadwal_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3.5 text-sm font-bold text-slate-700 focus:ring-2 focus:ring-blue-500 outline-none cursor-pointer" required>
                    <option value="" disabled selected>-- Silakan Pilih Jadwal Mengajar --</option>
                    @foreach($jadwals as $j)
                        <!-- PERBAIKAN: Memanggil nama_mapel dari relasi Mapel_id secara manual agar tidak strip -->
                        @php
                            $namaMapel = \App\Models\MataPelajaran::find($j->mapel_id)->nama_mapel ?? 'Belum Diatur';
                        @endphp
                        
                        <option value="{{ $j->id }}">
                            {{ $j->hari }} ({{ date('H:i', strtotime($j->jam_mulai)) }}) - Kelas {{ $j->kelas->nama_kelas ?? '-' }} - {{ $namaMapel }}
                        </option>
                    @endforeach
                </select>
            </div>
            
            <div class="w-full md:w-1/4">
                <label class="block text-[11px] font-black text-slate-400 uppercase tracking-wider mb-2">Pilih Tanggal</label>
                <input type="date" name="tanggal" value="{{ $tanggal }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm font-bold text-slate-700 focus:ring-2 focus:ring-blue-500 outline-none cursor-pointer">
            </div>
            
            <div class="w-full md:w-1/4">
                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-sm py-3.5 rounded-xl transition-all shadow-lg shadow-blue-600/20 flex items-center justify-center gap-2">
                    <i class="fas fa-search"></i> Tampilkan Form
                </button>
            </div>
        </form>
    </div>

    <!-- Tampilan Kosong Ketika Belum Memilih Jadwal -->
    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-16 text-center flex flex-col items-center justify-center mt-4">
        <div class="w-24 h-24 rounded-full bg-slate-50 flex items-center justify-center text-5xl mb-5 text-slate-200 shadow-inner">
            <i class="fas fa-id-badge"></i>
        </div>
        <h3 class="text-xl font-black text-slate-700 mb-2">Pilih Jadwal Terlebih Dahulu</h3>
        <p class="text-sm text-slate-500 max-w-md font-medium">Gunakan filter di atas untuk memilih jadwal mengajar dan menampilkan data siswa.</p>
    </div>

</div>
@endsection
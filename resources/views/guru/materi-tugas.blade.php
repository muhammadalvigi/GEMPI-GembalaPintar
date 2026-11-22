@extends('layouts.guru')

@section('title', 'Materi & Tugas Kelas')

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
    input[type=number]::-webkit-inner-spin-button, 
    input[type=number]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
    input[type=number] { -moz-appearance: textfield; }
</style>
@endpush

@section('content')
<div class="max-w-7xl mx-auto space-y-6 animate-fade-in-up relative z-10">
    
    <!-- ========================================================= -->
    <!-- KONDISI 1: JIKA BELUM MEMILIH KELAS -->
    <!-- ========================================================= -->
    @if(!isset($jadwalPilih))
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-6 gap-4">
            <div>
                <h1 class="text-3xl font-black text-slate-800 tracking-tight">Materi & Penugasan</h1>
                <p class="text-slate-500 text-sm mt-1">Pilih kelas dan jadwal mengajar Anda untuk mengelola modul ajar serta tugas siswa.</p>
            </div>
        </div>

        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden mb-8">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 text-[11px] uppercase tracking-wider border-b border-slate-100">
                            <th class="px-6 py-5 font-extrabold w-48">Hari & Waktu</th>
                            <th class="px-6 py-5 font-extrabold">Kelas</th>
                            <th class="px-6 py-5 font-extrabold">Mata Pelajaran</th>
                            <th class="px-6 py-5 font-extrabold text-right">Aksi Modul</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @php
                            $mappingHari = ['Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'];
                            $hariIni = $mappingHari[date('l')] ?? '';
                            $jadwalHariIni = collect($jadwals)->filter(function($j) use ($hariIni) { return strtolower(trim($j->hari)) === strtolower(trim($hariIni)); });
                            $jadwalLainnya = collect($jadwals)->filter(function($j) use ($hariIni) { return strtolower(trim($j->hari)) !== strtolower(trim($hariIni)); });
                            $sortedJadwals = $jadwalHariIni->concat($jadwalLainnya);
                        @endphp

                        @forelse($sortedJadwals as $jadwal)
                            @php 
                                $isHariIni = (strtolower(trim($jadwal->hari)) === strtolower(trim($hariIni))); 
                                $namaKelas = $jadwal->kelas->nama_kelas ?? '';
                                $jumlahSiswa = \App\Models\User::where('role', 'ortu')->whereRaw('LOWER(kelas) = ?', [strtolower(trim($namaKelas))])->count();
                                $namaMapel = \App\Models\MataPelajaran::find($jadwal->mapel_id)->nama_mapel ?? 'Belum Diatur';
                            @endphp
                            
                            <tr class="transition-colors group hover:bg-slate-50/50 {{ $isHariIni ? 'bg-amber-50/20' : '' }}">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <span class="inline-block {{ $isHariIni ? 'bg-amber-500 text-white shadow-md shadow-amber-500/30' : 'bg-blue-50 text-blue-700 border border-blue-100' }} text-[11px] font-black px-3 py-1 rounded-lg uppercase tracking-wider">
                                            {{ $jadwal->hari }}
                                        </span>
                                        @if($isHariIni)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-800 border border-amber-300">
                                                <span class="w-1.5 h-1.5 mr-1 bg-amber-600 rounded-full animate-ping"></span> HARI INI
                                            </span>
                                        @endif
                                    </div>
                                    <div class="font-mono text-slate-700 font-bold text-xs mt-2.5">
                                        <i class="far fa-clock text-amber-500 mr-1"></i> {{ date('H:i', strtotime($jadwal->jam_mulai)) }} - {{ date('H:i', strtotime($jadwal->jam_selesai)) }} WIB
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="font-black text-slate-800 text-base">Kelas {{ $namaKelas ?: '-' }}</span>
                                        <div class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-600 text-[11px] font-bold shadow-sm border border-blue-200/50">
                                            <i class="fas fa-users"></i> {{ $jumlahSiswa }} Siswa
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 font-black text-emerald-600">
                                    {{ $namaMapel }}
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ url('/guru/materi-tugas?jadwal_id=' . $jadwal->id) }}" class="inline-flex px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white items-center justify-center transition-all shadow-md shadow-blue-600/20 text-xs font-bold gap-2">
                                        <i class="fas fa-folder-open"></i> Kelola Materi & Tugas
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-12 text-center text-slate-400">
                                    <i class="fas fa-book-open text-5xl mb-4 opacity-20 block"></i>
                                    <p class="font-black text-lg text-slate-600">Tidak Ada Jadwal</p>
                                    <p class="text-sm mt-1">Anda belum memiliki jadwal mengajar untuk mengelola materi.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    
    <!-- ========================================================= -->
    <!-- KONDISI 2: JIKA SUDAH MEMILIH KELAS -->
    <!-- ========================================================= -->
    @else
        <!-- Header Info Modul -->
        <div class="bg-white rounded-3xl p-6 lg:p-8 shadow-sm border border-slate-100 flex flex-col xl:flex-row xl:items-center justify-between gap-6 relative overflow-hidden">
            <div class="absolute -right-10 -bottom-10 opacity-5 pointer-events-none">
                <i class="fas fa-book-open text-9xl"></i>
            </div>
            
            <div class="flex items-center gap-5 relative z-10">
                <a href="{{ url('/guru/jadwal') }}" class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center hover:bg-blue-600 hover:text-white transition-colors shadow-sm shrink-0">
                    <i class="fas fa-arrow-left"></i>
                </a>
                <div>
                    <h1 class="text-2xl font-black text-slate-800 tracking-tight mb-2">Materi & Tugas Kelas {{ $jadwalPilih->kelas->nama_kelas ?? '-' }}</h1>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-3 py-1.5 rounded-lg bg-blue-50 text-blue-700 text-[10px] font-black uppercase border border-blue-100 flex items-center gap-1.5"><i class="fas fa-book"></i> {{ \App\Models\MataPelajaran::find($jadwalPilih->mapel_id)->nama_mapel ?? '-' }}</span>
                        <span class="px-3 py-1.5 rounded-lg bg-amber-50 text-amber-700 text-[10px] font-black uppercase border border-amber-100 flex items-center gap-1.5"><i class="far fa-calendar-alt"></i> {{ $jadwalPilih->hari }}</span>
                        <span class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-700 text-[10px] font-black uppercase border border-rose-100 flex items-center gap-1.5"><i class="far fa-clock"></i> {{ date('H:i', strtotime($jadwalPilih->jam_mulai)) }} - {{ date('H:i', strtotime($jadwalPilih->jam_selesai)) }} WIB</span>
                        <span class="px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 text-[10px] font-black uppercase border border-emerald-100 flex items-center gap-1.5"><i class="far fa-user"></i> {{ $guru->name }}</span>
                    </div>
                </div>
            </div>
            
            <div class="flex items-center gap-3 relative z-10 w-full xl:w-auto mt-4 xl:mt-0">
                <button type="button" onclick="toggleModal('modalMateri')" class="flex-1 xl:flex-none px-6 py-3 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-black text-xs uppercase tracking-wider shadow-lg shadow-emerald-500/30 transition-transform hover:-translate-y-0.5 flex items-center justify-center gap-2">
                    <i class="fas fa-file-upload"></i> Unggah Materi
                </button>
                <button type="button" onclick="toggleModal('modalTugas')" class="flex-1 xl:flex-none px-6 py-3 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-black text-xs uppercase tracking-wider shadow-lg shadow-amber-500/30 transition-transform hover:-translate-y-0.5 flex items-center justify-center gap-2">
                    <i class="fas fa-tasks"></i> Buat Tugas Baru
                </button>
            </div>
        </div>

        <!-- GRID UTAMA: MATERI & PENUGASAN -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            
            <!-- PANEL MATERI PEMBELAJARAN -->
            <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6 flex flex-col justify-between">
                <div>
                    <div class="flex justify-between items-center mb-6 pb-3 border-b border-slate-100">
                        <h3 class="font-black text-slate-800 flex items-center gap-2 text-sm"><i class="fas fa-book text-emerald-500"></i> Materi Pembelajaran</h3>
                        <span class="bg-emerald-50 text-emerald-600 text-[10px] font-bold px-2.5 py-1 rounded-md border border-emerald-100">{{ $materiList->count() }} File</span>
                    </div>
                    
                    @if($materiList->count() > 0)
                        <div class="space-y-3">
                            @foreach($materiList as $materi)
                                @php
                                    $ekstensiMateri = pathinfo($materi->file_path, PATHINFO_EXTENSION);
                                    $namaFileMateri = \Illuminate\Support\Str::slug($materi->judul) . '.' . $ekstensiMateri;
                                @endphp
                                <div class="p-4 rounded-2xl border border-slate-100 hover:border-emerald-200 transition-all flex items-center justify-between gap-4 bg-slate-50/50">
                                    <div class="min-w-0 flex-1">
                                        <h4 class="text-xs font-bold text-slate-800 truncate" title="{{ $materi->judul }}">{{ $materi->judul }}</h4>
                                        <p class="text-[11px] text-slate-500 mt-0.5 truncate">{{ $materi->deskripsi ?: 'Tidak ada deskripsi' }}</p>
                                        <p class="text-[10px] text-slate-400 mt-1"><i class="far fa-clock mr-1"></i> {{ $materi->created_at->translatedFormat('d/m/Y H:i') }} WIB</p>
                                    </div>
                                    @if($materi->file_path)
                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <a href="{{ Storage::url($materi->file_path) }}" download="{{ $namaFileMateri }}" class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 hover:bg-emerald-500 hover:text-white flex items-center justify-center transition-colors shadow-sm" title="Unduh Materi">
                                                <i class="fas fa-download text-xs"></i>
                                            </a>
                                            <button type="button" onclick="openEditMateri('{{ $materi->id }}', '{{ addslashes($materi->judul) }}', '{{ addslashes($materi->deskripsi) }}')" class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 hover:bg-blue-500 hover:text-white flex items-center justify-center transition-colors shadow-sm" title="Edit Materi">
                                                <i class="fas fa-edit text-xs"></i>
                                            </button>
                                            <button type="button" onclick="openDeleteModal('{{ route('guru.materi.destroy', $materi->id) }}', 'materi')" class="w-9 h-9 rounded-xl bg-rose-50 text-rose-500 hover:bg-rose-500 hover:text-white flex items-center justify-center transition-colors shadow-sm" title="Hapus Materi">
                                                <i class="fas fa-trash-alt text-xs"></i>
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-10">
                            <i class="fas fa-folder-open text-3xl text-slate-200 mb-2 block"></i>
                            <p class="text-xs font-bold text-slate-400">Belum ada materi pembelajaran.</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- PANEL PENUGASAN SEKOLAH -->
            <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6 flex flex-col justify-between">
                <div>
                    <div class="flex justify-between items-center mb-6 pb-3 border-b border-slate-100">
                        <h3 class="font-black text-slate-800 flex items-center gap-2 text-sm"><i class="fas fa-clipboard-list text-amber-500"></i> Penugasan Sekolah</h3>
                        <span class="bg-amber-50 text-amber-600 text-[10px] font-bold px-2.5 py-1 rounded-md border border-amber-100">{{ $tugasList->count() }} Tugas</span>
                    </div>
                    
                    @if($tugasList->count() > 0)
                        <div class="space-y-3">
                            @foreach($tugasList as $tugas)
                                @php
                                    $ekstensiTugas = pathinfo($tugas->file_tugas, PATHINFO_EXTENSION);
                                    $namaFileTugas = \Illuminate\Support\Str::slug($tugas->judul) . '.' . $ekstensiTugas;
                                @endphp
                                <div class="p-4 rounded-2xl border border-slate-100 hover:border-amber-200 transition-all flex flex-col gap-2 bg-slate-50/50">
                                    <div class="flex items-start justify-between gap-4">
                                        <div class="min-w-0 flex-1">
                                            <h4 class="text-xs font-bold text-slate-800 truncate" title="{{ $tugas->judul }}">{{ $tugas->judul }}</h4>
                                            <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">{{ $tugas->deskripsi }}</p>
                                        </div>
                                        @if($tugas->file_tugas)
                                            <div class="flex items-center gap-1.5 shrink-0">
                                                <a href="{{ Storage::url($tugas->file_tugas) }}" download="{{ $namaFileTugas }}" class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 hover:bg-emerald-500 hover:text-white flex items-center justify-center transition-colors shadow-sm" title="Unduh Tugas">
                                                    <i class="fas fa-download text-xs"></i>
                                                </a>
                                                <button type="button" onclick="openEditTugas('{{ $tugas->id }}', '{{ addslashes($tugas->judul) }}', '{{ addslashes($tugas->deskripsi) }}', '{{ $tugas->waktu_mulai }}', '{{ $tugas->tenggat_waktu }}')" class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 hover:bg-blue-500 hover:text-white flex items-center justify-center transition-colors shadow-sm" title="Edit Tugas">
                                                    <i class="fas fa-edit text-xs"></i>
                                                </button>
                                                <button type="button" onclick="openDeleteModal('{{ route('guru.tugas.destroy', $tugas->id) }}', 'tugas')" class="w-9 h-9 rounded-xl bg-rose-50 text-rose-500 hover:bg-rose-500 hover:text-white flex items-center justify-center transition-colors shadow-sm" title="Hapus Tugas">
                                                    <i class="fas fa-trash-alt text-xs"></i>
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-200/60 text-[10px] font-bold text-slate-400">
                                        <span class="text-blue-600"><i class="fas fa-play-circle mr-1"></i> Mulai: {{ date('d/m/Y H:i', strtotime($tugas->waktu_mulai)) }} WIB</span>
                                        <span class="text-rose-500"><i class="far fa-clock mr-1"></i> Deadline: {{ date('d/m/Y H:i', strtotime($tugas->tenggat_waktu)) }} WIB</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-10">
                            <i class="fas fa-tasks text-3xl text-slate-200 mb-2 block"></i>
                            <p class="text-xs font-bold text-slate-400">Belum ada tugas untuk kelas ini.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- ========================================================= -->
        <!-- TABEL EVALUASI & PENILAIAN TUGAS SISWA -->
        <!-- ========================================================= -->
        @php
            $namaKelas = $jadwalPilih->kelas->nama_kelas ?? '';
            $namaMapelEval = \App\Models\MataPelajaran::find($jadwalPilih->mapel_id)->nama_mapel ?? '-';
            $siswaList = \App\Models\User::where('role', 'ortu')
                             ->whereRaw('LOWER(kelas) = ?', [strtolower(trim($namaKelas))])
                             ->orderBy('name', 'asc')
                             ->get();

            $kirimanTugasList = \Illuminate\Support\Facades\Schema::hasTable('pengumpulan_tugas')
                ? \App\Models\PengumpulanTugas::where('jadwal_id', $jadwalPilih->id)->latest()->get()
                : collect();

            $k13PengetahuanList = \Illuminate\Support\Facades\Schema::hasTable('penilaian_k13')
                ? \Illuminate\Support\Facades\DB::table('penilaian_k13')
                    ->where('jadwal_id', $jadwalPilih->id)
                    ->where('jenis', 'pengetahuan')
                    ->get()
                : collect();

            $k13KeterampilanList = \Illuminate\Support\Facades\Schema::hasTable('penilaian_k13')
                ? \Illuminate\Support\Facades\DB::table('penilaian_k13')
                    ->where('jadwal_id', $jadwalPilih->id)
                    ->where('jenis', 'keterampilan')
                    ->get()
                : collect();
        @endphp

        <form action="{{ route('guru.materi-tugas.simpan', $jadwalPilih->id ?? 0) }}" method="POST"
              x-data="{ tabNilai: 'pengetahuan', detailKdIndex: null }"
              class="bg-white rounded-3xl border border-slate-100 shadow-sm overflow-hidden flex flex-col mt-6">
            @csrf

            <div class="p-6 border-b border-slate-100 bg-slate-50/50 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-black text-slate-800 tracking-tight flex items-center gap-2">
                        <i class="fas fa-user-edit text-blue-500"></i> Evaluasi & Penilaian Tugas Siswa
                    </h2>
                    <p class="text-xs font-medium text-slate-500 mt-1">Periksa tugas siswa pada kolom Status, pilih kategori penilaian di samping, lalu klik Simpan Penilaian.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <div class="inline-flex p-1 rounded-xl bg-slate-200/70 border border-slate-200">
                        <button type="button"
                            @click="tabNilai = 'pengetahuan'"
                            :class="tabNilai === 'pengetahuan' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:text-indigo-700'"
                            class="px-3.5 py-2 rounded-lg text-xs font-extrabold transition-all flex items-center gap-1.5 cursor-pointer">
                            <i class="fas fa-brain"></i> Nilai Pengetahuan
                        </button>
                        <button type="button"
                            @click="tabNilai = 'keterampilan'"
                            :class="tabNilai === 'keterampilan' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-emerald-700'"
                            class="px-3.5 py-2 rounded-lg text-xs font-extrabold transition-all flex items-center gap-1.5 cursor-pointer">
                            <i class="fas fa-tools"></i> Nilai Keterampilan
                        </button>
                    </div>

                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md flex items-center justify-center gap-2 transition-colors shrink-0 cursor-pointer">
                        <i class="fas fa-save"></i> Simpan Penilaian
                    </button>
                </div>
            </div>

            <div x-show="tabNilai === 'pengetahuan'" class="px-6 py-2.5 bg-indigo-50/70 border-b border-indigo-100 flex items-center justify-between text-[11px] font-extrabold text-indigo-800">
                <span><i class="fas fa-info-circle mr-1.5"></i> Mode Penilaian Pengetahuan (KI-3): Input nilai secara lengkap melalui Rincian KD 1 s.d. 5</span>
                <span class="hidden sm:inline text-indigo-600">Terhubung ke Rapor Siswa &amp; Data Admin</span>
            </div>
            <div x-show="tabNilai === 'keterampilan'" style="display: none;" class="px-6 py-2.5 bg-emerald-50/70 border-b border-emerald-100 flex items-center justify-between text-[11px] font-extrabold text-emerald-800">
                <span><i class="fas fa-info-circle mr-1.5"></i> Mode Penilaian Keterampilan (KI-4): Input nilai secara lengkap melalui Rincian KD 1 s.d. 5</span>
                <span class="hidden sm:inline text-emerald-600">Terhubung ke Rapor Siswa &amp; Data Admin</span>
            </div>

            @if($siswaList->count() > 0)
                <div class="overflow-x-auto flex-1">
                    <table class="w-full text-left border-collapse" x-data="{
                        getPredikat(nilai) {
                            if(nilai === null || nilai === undefined || nilai === '') return '-';
                            let n = parseFloat(nilai);
                            if(isNaN(n)) return '-';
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
                            <tr class="bg-white border-b-2 border-slate-100 text-[10px] uppercase tracking-wider text-slate-400">
                                <th class="py-4 px-6 font-black w-16 text-center">No</th>
                                <th class="py-4 px-6 font-black min-w-[220px]">Nama Siswa</th>
                                <th class="py-4 px-6 font-black text-center min-w-[280px]">Status &amp; Tugas Siswa</th>
                                <th class="py-4 px-6 font-black text-center w-48">Aksi Nilai</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($siswaList as $index => $siswa)
                                @php
                                    $tugasSiswaIni = $kirimanTugasList->filter(function ($k) use ($siswa) {
                                        return ($k->user_id && $k->user_id == $siswa->id)
                                            || ($siswa->siswa_id && $k->siswa_id && $k->siswa_id == $siswa->siswa_id)
                                            || strtolower(trim((string) $k->nama_siswa)) === strtolower(trim((string) $siswa->name));
                                    })->values();

                                    $isSubmitted = $tugasSiswaIni->count() > 0;

                                    $savedP = $k13PengetahuanList->first(function ($r) use ($siswa) {
                                        return ($r->user_id && $r->user_id == $siswa->id)
                                            || strtolower(trim((string) $r->nama_siswa)) === strtolower(trim((string) $siswa->name));
                                    });
                                    $jsonP = ($savedP && $savedP->rincian_kd) ? json_decode($savedP->rincian_kd, true) : [];

                                    $nilaiLamaP = $savedP && $savedP->nilai_akhir !== null
                                        ? rtrim(rtrim(number_format($savedP->nilai_akhir, 2), '0'), '.')
                                        : '';

                                    $savedK = $k13KeterampilanList->first(function ($r) use ($siswa) {
                                        return ($r->user_id && $r->user_id == $siswa->id)
                                            || strtolower(trim((string) $r->nama_siswa)) === strtolower(trim((string) $siswa->name));
                                    });
                                    $jsonK = ($savedK && $savedK->rincian_kd) ? json_decode($savedK->rincian_kd, true) : [];

                                    $nilaiLamaK = $savedK && $savedK->nilai_akhir !== null
                                        ? rtrim(rtrim(number_format($savedK->nilai_akhir, 2), '0'), '.')
                                        : '';
                                @endphp
                                
                                <tr class="hover:bg-blue-50/20 transition-colors group"
                                    x-data="{ nilaiP: '{{ $nilaiLamaP }}', nilaiK: '{{ $nilaiLamaK }}' }"
                                    @sync-nilai-k13.window="if ($event.detail.idx === {{ $index }}) { nilaiP = $event.detail.nasP; nilaiK = $event.detail.raporK; }">

                                    <input type="hidden" name="penilaian[{{ $index }}][siswa_id]" value="{{ $siswa->siswa_id ?? '' }}">
                                    <input type="hidden" name="penilaian[{{ $index }}][user_id]" value="{{ $siswa->id }}">
                                    <input type="hidden" name="penilaian[{{ $index }}][nama_siswa]" value="{{ $siswa->name }}">
                                    
                                    <!-- Hidden Input untuk dikirim ke Controller -->
                                    <input type="hidden" id="p_nas_{{ $index }}" name="penilaian[{{ $index }}][pengetahuan][nas]" x-model="nilaiP">
                                    <input type="hidden" id="k_rapor_{{ $index }}" name="penilaian[{{ $index }}][keterampilan][nilai_rapor]" x-model="nilaiK">

                                    <td class="py-4 px-6 text-center text-sm font-bold text-slate-400">{{ $index + 1 }}</td>
                                    <td class="py-4 px-6">
                                        <p class="font-black text-slate-800 text-sm group-hover:text-blue-600 transition-colors">{{ $siswa->name }}</p>
                                        <p class="text-[10px] text-slate-400 font-mono mt-0.5">{{ $siswa->username }}</p>
                                    </td>
                                    
                                    <!-- STATUS & TUGAS SISWA DENGAN PRATINJAU MODAL -->
                                    <td class="py-4 px-6 text-center">
                                        @if($isSubmitted)
                                            <div class="flex flex-col items-center gap-1.5">
                                                <div class="inline-flex items-center gap-1.5 bg-emerald-50 text-emerald-600 border border-emerald-200 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider shadow-sm">
                                                    <i class="fas fa-check-circle"></i> Selesai ({{ $tugasSiswaIni->count() }})
                                                </div>
                                                @foreach($tugasSiswaIni as $kiriman)
                                                    @php
                                                        $isTugas = !empty($kiriman->tugas_id) || stripos($kiriman->judul_tugas, 'tugas') !== false;
                                                        $fileUrl = route('guru.pengumpulan-tugas.file', $kiriman->id);
                                                    @endphp
                                                    <div class="flex items-center gap-1 w-full max-w-[240px]">
                                                        <button type="button"
                                                                onclick="openPreviewModal('{{ $fileUrl }}', '{{ addslashes($kiriman->judul_tugas) }}')"
                                                                class="flex-1 inline-flex items-center justify-between gap-2 px-3 py-1.5 rounded-xl {{ $isTugas ? 'bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-900 border border-emerald-200' }} text-[10px] font-extrabold transition-colors cursor-pointer"
                                                                title="Pratinjau tugas">
                                                            <div class="flex items-center gap-1.5 min-w-0">
                                                                <i class="{{ $isTugas ? 'fas fa-tasks text-amber-600' : 'fas fa-book text-emerald-600' }} shrink-0"></i>
                                                                <span class="truncate">{{ $kiriman->judul_tugas }}</span>
                                                            </div>
                                                            <i class="fas fa-eye text-slate-400 ml-1"></i>
                                                        </button>

                                                        <button type="button"
                                                                onclick="openDeleteModal('{{ route('guru.pengumpulan-tugas.hapus', $kiriman->id) }}', 'kiriman tugas siswa')"
                                                                class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-500 text-rose-500 hover:text-white flex items-center justify-center transition-colors shadow-sm shrink-0 cursor-pointer"
                                                                title="Hapus kiriman siswa">
                                                            <i class="fas fa-trash-alt text-[10px]"></i>
                                                        </button>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <div class="inline-flex items-center gap-1.5 bg-rose-50 text-rose-600 border border-rose-200 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider shadow-sm">
                                                <i class="fas fa-times-circle"></i> Belum Mengumpulkan
                                            </div>
                                        @endif
                                    </td>

                                    <!-- TOMBOL INPUT NILAI (WARNA INDIGO, TEKS "Input Nilai") -->
                                    <td class="py-4 px-6 text-center">
                                        <button type="button" @click="detailKdIndex = {{ $index }}"
                                                class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black shadow-md shadow-indigo-600/20 transition-all inline-flex items-center gap-2 cursor-pointer">
                                            <i class="fas fa-edit text-amber-300"></i>
                                            <span>Input Nilai</span>
                                        </button>
                                    </td>
                                </tr>

                                <!-- =============================================================== -->
                                <!-- MODAL RINCIAN KD (KD 1 s.d. 5 + INPUT LENGKAP + PREDIKAT WARNA)  -->
                                <!-- =============================================================== -->
                                <template x-teleport="body">
                                    <div x-show="detailKdIndex === {{ $index }}" style="display: none;"
                                         class="fixed inset-0 z-[120] flex items-center justify-center p-4">
                                        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="detailKdIndex = null"></div>

                                        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-7xl relative z-10 overflow-hidden flex flex-col max-h-[92vh]">
                                            <div class="px-6 py-4 bg-slate-800 text-white flex items-center justify-between gap-4 shrink-0">
                                                <div>
                                                    <span class="px-2.5 py-0.5 rounded bg-amber-400 text-slate-950 text-[10px] font-black uppercase">
                                                        SD SWASTA GEMBALA BAIK I PONTIANAK
                                                    </span>
                                                    <h3 class="text-sm sm:text-base font-black mt-1">
                                                        <span x-text="tabNilai === 'pengetahuan' ? 'INPUT &amp; RINCIAN NILAI PENGETAHUAN (KI-3)' : 'INPUT &amp; RINCIAN NILAI KETERAMPILAN (KI-4)'"></span>
                                                        — {{ $siswa->name }} ({{ $namaMapelEval }} • Kelas {{ $namaKelas }})
                                                    </h3>
                                                </div>
                                                <button type="button" @click="detailKdIndex = null"
                                                        class="w-9 h-9 rounded-xl bg-white/10 hover:bg-rose-500 text-white flex items-center justify-center cursor-pointer">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>

                                            <div class="p-6 overflow-y-auto space-y-4 bg-slate-50/70">
                                                <!-- TABEL KD PENGETAHUAN (KD 1 s.d. 5) -->
                                                <div x-show="tabNilai === 'pengetahuan'" class="space-y-4">
                                                    <div class="overflow-x-auto bg-white rounded-2xl border border-slate-200 shadow-sm p-3">
                                                        <table class="w-full text-xs border-collapse" x-data="{}">
                                                            <thead>
                                                                <tr class="bg-amber-400 text-slate-950 font-black uppercase text-center">
                                                                    <th rowspan="2" class="border border-amber-500 px-4 py-3 w-20">KD</th>
                                                                    <th colspan="10" class="border border-amber-500 px-3 py-2 text-sm">PENILAIAN HARIAN (PB 1 s.d. 10)</th>
                                                                    <th rowspan="2" class="border border-amber-500 px-3 py-2 bg-amber-300 w-20">NPH</th>
                                                                    <th rowspan="2" class="border border-amber-500 px-3 py-2 w-20">NPTS</th>
                                                                    <th rowspan="2" class="border border-amber-500 px-3 py-2 w-20">NPAS</th>
                                                                    <th rowspan="2" class="border border-amber-500 px-4 py-2 bg-amber-300 w-24">NILAI KD</th>
                                                                    <th rowspan="2" class="border border-amber-500 px-4 py-2 bg-amber-400 w-24">PREDIKAT</th>
                                                                </tr>
                                                                <tr class="bg-amber-300 text-slate-950 font-extrabold text-center">
                                                                    @for($pb = 1; $pb <= 10; $pb++)
                                                                        <th class="border border-amber-500 px-2 py-1.5 text-xs">PB {{ $pb }}</th>
                                                                    @endfor
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach(['1', '2', '3', '4', '5'] as $kdIdx => $kdKode)
                                                                    @php $kdSaved = $jsonP['kd'][$kdKode] ?? []; @endphp
                                                                    <tr class="text-center hover:bg-slate-50">
                                                                        <td class="border border-slate-200 px-3 py-3 font-black bg-slate-100 text-slate-800 text-sm">KD {{ $kdKode }}</td>
                                                                        @for($pb = 1; $pb <= 10; $pb++)
                                                                            <td class="border border-slate-200 p-1.5">
                                                                                <input type="number" min="0" max="100"
                                                                                       name="penilaian[{{ $index }}][pengetahuan][kd][{{ $kdKode }}][pb][{{ $pb }}]"
                                                                                       value="{{ $kdSaved['pb'][$pb] ?? '' }}"
                                                                                       oninput="hitungGridPengetahuan({{ $index }})"
                                                                                       class="w-12 py-1.5 text-center font-bold text-slate-800 rounded bg-slate-50 border border-slate-200 focus:bg-indigo-50 focus:border-indigo-500 focus:outline-none p-grid-pb-{{ $index }}-{{ $kdIdx }}">
                                                                            </td>
                                                                        @endfor
                                                                        <td class="border border-slate-200 p-1 bg-slate-50">
                                                                            <input type="number" readonly id="p_grid_nph_{{ $index }}_{{ $kdIdx }}"
                                                                                   name="penilaian[{{ $index }}][pengetahuan][kd][{{ $kdKode }}][nph]"
                                                                                   value="{{ $kdSaved['nph'] ?? '' }}"
                                                                                   class="w-14 py-1.5 text-center font-black text-indigo-700 bg-transparent focus:outline-none">
                                                                        </td>
                                                                        <td class="border border-slate-200 p-1">
                                                                            <input type="number" min="0" max="100" id="p_grid_npts_{{ $index }}_{{ $kdIdx }}"
                                                                                   name="penilaian[{{ $index }}][pengetahuan][kd][{{ $kdKode }}][npts]"
                                                                                   value="{{ $kdSaved['npts'] ?? '' }}"
                                                                                   oninput="hitungGridPengetahuan({{ $index }})"
                                                                                   class="w-14 py-1.5 text-center font-bold text-slate-800 rounded border border-slate-200 focus:border-indigo-500 focus:outline-none">
                                                                        </td>
                                                                        <td class="border border-slate-200 p-1">
                                                                            <input type="number" min="0" max="100" id="p_grid_npas_{{ $index }}_{{ $kdIdx }}"
                                                                                   name="penilaian[{{ $index }}][pengetahuan][kd][{{ $kdKode }}][npas]"
                                                                                   value="{{ $kdSaved['npas'] ?? '' }}"
                                                                                   oninput="hitungGridPengetahuan({{ $index }})"
                                                                                   class="w-14 py-1.5 text-center font-bold text-slate-800 rounded border border-slate-200 focus:border-indigo-500 focus:outline-none">
                                                                        </td>
                                                                        <td class="border border-slate-200 p-1 bg-indigo-50/70">
                                                                            <input type="number" readonly id="p_grid_nkd_{{ $index }}_{{ $kdIdx }}"
                                                                                   name="penilaian[{{ $index }}][pengetahuan][kd][{{ $kdKode }}][nilai_kd]"
                                                                                   value="{{ $kdSaved['nilai_kd'] ?? '' }}"
                                                                                   class="w-16 py-1.5 text-center font-black text-indigo-900 bg-transparent focus:outline-none">
                                                                        </td>
                                                                        <!-- PREDIKAT PER KD DENGAN WARNA SESUAI -->
                                                                        <td class="border border-slate-200 p-2 bg-slate-50 text-center">
                                                                            <span id="p_grid_pred_{{ $index }}_{{ $kdIdx }}" 
                                                                                  class="px-2.5 py-1 rounded-lg text-xs font-black border inline-block min-w-[36px]"
                                                                                  :class="getColor(getPredikat(document.getElementById('p_grid_nkd_{{ $index }}_{{ $kdIdx }}')?.value))"
                                                                                  x-text="getPredikat(document.getElementById('p_grid_nkd_{{ $index }}_{{ $kdIdx }}')?.value)">
                                                                                -
                                                                            </span>
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-extrabold text-slate-700 mb-1">Deskripsi Capaian Pengetahuan (Rapor)</label>
                                                        <textarea name="penilaian[{{ $index }}][pengetahuan][deskripsi]" rows="2"
                                                                  placeholder="Tuliskan deskripsi capaian pengetahuan siswa..."
                                                                  class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-medium text-slate-700 focus:outline-none focus:border-indigo-500">{{ $savedP->deskripsi ?? '' }}</textarea>
                                                    </div>
                                                </div>

                                                <!-- TABEL KD KETERAMPILAN (KD 1 s.d. 5) -->
                                                <div x-show="tabNilai === 'keterampilan'" class="space-y-4">
                                                    <div class="overflow-x-auto bg-white rounded-2xl border border-slate-200 shadow-sm p-3">
                                                        <table class="w-full text-xs border-collapse">
                                                            <thead>
                                                                <tr class="bg-amber-400 text-slate-950 font-black uppercase text-center">
                                                                    <th rowspan="2" class="border border-amber-500 px-4 py-3 w-20">KD</th>
                                                                    <th colspan="5" class="border border-amber-500 px-2 py-2">Nilai Produk (1)</th>
                                                                    <th colspan="5" class="border border-amber-500 px-2 py-2">Nilai Praktik (2)</th>
                                                                    <th colspan="5" class="border border-amber-500 px-2 py-2">Nilai Proyek (3)</th>
                                                                    <th colspan="3" class="border border-amber-500 px-2 py-2 bg-amber-300">Optimum</th>
                                                                    <th rowspan="2" class="border border-amber-500 px-3 py-2 bg-amber-300 w-24">Nilai KD</th>
                                                                    <th rowspan="2" class="border border-amber-500 px-4 py-2 bg-amber-400 w-24">PREDIKAT</th>
                                                                </tr>
                                                                <tr class="bg-amber-300 text-slate-950 font-extrabold text-center">
                                                                    @for($i = 1; $i <= 5; $i++) <th class="border border-amber-500 px-1 py-1">P{{$i}}</th> @endfor
                                                                    @for($i = 1; $i <= 5; $i++) <th class="border border-amber-500 px-1 py-1">P{{$i}}</th> @endfor
                                                                    @for($i = 1; $i <= 5; $i++) <th class="border border-amber-500 px-1 py-1">P{{$i}}</th> @endfor
                                                                    <th class="border border-amber-500 px-1 py-1">1</th>
                                                                    <th class="border border-amber-500 px-1 py-1">2</th>
                                                                    <th class="border border-amber-500 px-1 py-1">3</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach(['1', '2', '3', '4', '5'] as $kdIdx => $kdKode)
                                                                    @php $kdSavedK = $jsonK['kd'][$kdKode] ?? []; @endphp
                                                                    <tr class="text-center hover:bg-slate-50">
                                                                        <td class="border border-slate-200 px-3 py-3 font-black bg-slate-100 text-slate-800 text-sm">KD {{ $kdKode }}</td>
                                                                        @for($pb = 1; $pb <= 5; $pb++)
                                                                            <td class="border border-slate-200 p-1">
                                                                                <input type="number" min="0" max="100" name="penilaian[{{ $index }}][keterampilan][kd][{{ $kdKode }}][produk][{{ $pb }}]" value="{{ $kdSavedK['produk'][$pb] ?? '' }}" oninput="hitungGridKeterampilan({{ $index }})" class="w-10 py-1 text-center font-bold border border-slate-200 rounded k-prod-{{ $index }}-{{ $kdIdx }}">
                                                                            </td>
                                                                        @endfor
                                                                        @for($pb = 1; $pb <= 5; $pb++)
                                                                            <td class="border border-slate-200 p-1">
                                                                                <input type="number" min="0" max="100" name="penilaian[{{ $index }}][keterampilan][kd][{{ $kdKode }}][praktik][{{ $pb }}]" value="{{ $kdSavedK['praktik'][$pb] ?? '' }}" oninput="hitungGridKeterampilan({{ $index }})" class="w-10 py-1 text-center font-bold border border-slate-200 rounded k-prak-{{ $index }}-{{ $kdIdx }}">
                                                                            </td>
                                                                        @endfor
                                                                        @for($pb = 1; $pb <= 5; $pb++)
                                                                            <td class="border border-slate-200 p-1">
                                                                                <input type="number" min="0" max="100" name="penilaian[{{ $index }}][keterampilan][kd][{{ $kdKode }}][proyek][{{ $pb }}]" value="{{ $kdSavedK['proyek'][$pb] ?? '' }}" oninput="hitungGridKeterampilan({{ $index }})" class="w-10 py-1 text-center font-bold border border-slate-200 rounded k-proy-{{ $index }}-{{ $kdIdx }}">
                                                                            </td>
                                                                        @endfor
                                                                        <td class="border border-slate-200 p-1 bg-slate-50"><input type="number" readonly id="k_grid_opt1_{{ $index }}_{{ $kdIdx }}" name="penilaian[{{ $index }}][keterampilan][kd][{{ $kdKode }}][opt1]" value="{{ $kdSavedK['opt1'] ?? '' }}" class="w-11 py-1 text-center font-black text-emerald-700 bg-transparent"></td>
                                                                        <td class="border border-slate-200 p-1 bg-slate-50"><input type="number" readonly id="k_grid_opt2_{{ $index }}_{{ $kdIdx }}" name="penilaian[{{ $index }}][keterampilan][kd][{{ $kdKode }}][opt2]" value="{{ $kdSavedK['opt2'] ?? '' }}" class="w-11 py-1 text-center font-black text-emerald-700 bg-transparent"></td>
                                                                        <td class="border border-slate-200 p-1 bg-slate-50"><input type="number" readonly id="k_grid_opt3_{{ $index }}_{{ $kdIdx }}" name="penilaian[{{ $index }}][keterampilan][kd][{{ $kdKode }}][opt3]" value="{{ $kdSavedK['opt3'] ?? '' }}" class="w-11 py-1 text-center font-black text-emerald-700 bg-transparent"></td>
                                                                        <td class="border border-slate-200 p-1 bg-emerald-50/70"><input type="number" readonly id="k_grid_nkd_{{ $index }}_{{ $kdIdx }}" name="penilaian[{{ $index }}][keterampilan][kd][{{ $kdKode }}][nilai_kd]" value="{{ $kdSavedK['nilai_kd'] ?? '' }}" class="w-14 py-1 text-center font-black text-emerald-900 bg-transparent"></td>
                                                                        <!-- PREDIKAT PER KD KETERAMPILAN -->
                                                                        <td class="border border-slate-200 p-2 bg-slate-50 text-center">
                                                                            <span id="k_grid_pred_{{ $index }}_{{ $kdIdx }}" 
                                                                                  class="px-2.5 py-1 rounded-lg text-xs font-black border inline-block min-w-[36px]"
                                                                                  :class="getColor(getPredikat(document.getElementById('k_grid_nkd_{{ $index }}_{{ $kdIdx }}')?.value))"
                                                                                  x-text="getPredikat(document.getElementById('k_grid_nkd_{{ $index }}_{{ $kdIdx }}')?.value)">
                                                                                -
                                                                            </span>
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-extrabold text-slate-700 mb-1">Deskripsi Capaian Keterampilan (Rapor)</label>
                                                        <textarea name="penilaian[{{ $index }}][keterampilan][deskripsi]" rows="2"
                                                                  placeholder="Tuliskan deskripsi capaian keterampilan siswa..."
                                                                  class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-medium text-slate-700 focus:outline-none focus:border-emerald-500">{{ $savedK->deskripsi ?? '' }}</textarea>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="px-6 py-4 bg-white border-t border-slate-100 flex justify-end shrink-0">
                                                <button type="button" @click="detailKdIndex = null"
                                                        class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold cursor-pointer">
                                                    Selesai
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="py-16 flex flex-col items-center justify-center text-center bg-white flex-1">
                    <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center border-2 border-slate-100 mb-4">
                        <i class="fas fa-users-slash text-3xl text-slate-300"></i>
                    </div>
                    <h3 class="font-black text-slate-700 text-lg mb-1">Kelas Masih Kosong</h3>
                    <p class="text-slate-500 text-sm">Belum ada siswa yang terdaftar di kelas ini.</p>
                </div>
            @endif
        </form>

    @endif
</div>

<!-- ========================================================= -->
<!-- MODAL PRATINJAU TUGAS SISWA (FULL UKURAN + TAB BARU)       -->
<!-- ========================================================= -->
<div id="previewModal" class="fixed inset-0 z-[130] flex items-center justify-center hidden opacity-0 transition-opacity duration-300">
    <div class="absolute inset-0 bg-slate-900/70 backdrop-blur-sm" onclick="closePreviewModal()"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-6xl mx-4 relative z-20 overflow-hidden flex flex-col max-h-[92vh] transform scale-95 transition-all duration-300" id="previewModalContent">
        <div class="px-6 py-4 bg-slate-800 text-white flex items-center justify-between gap-4 shrink-0">
            <h3 class="text-sm sm:text-base font-black flex items-center gap-2">
                <i class="fas fa-eye text-amber-400"></i> Pratinjau Tugas Siswa: <span id="previewTitle" class="text-amber-300"></span>
            </h3>
            <div class="flex items-center gap-2">
                <!-- Tombol Buka di Tab Baru -->
                <a id="previewNewTabBtn" href="" target="_blank" class="px-3.5 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold inline-flex items-center gap-1.5 transition-colors shadow-sm" title="Buka file di tab baru">
                    <i class="fas fa-external-link-alt text-[10px]"></i> Buka di Tab Baru
                </a>
                <button type="button" onclick="closePreviewModal()" class="w-9 h-9 rounded-xl bg-white/10 hover:bg-rose-500 text-white flex items-center justify-center cursor-pointer transition-colors">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        <div class="p-4 bg-slate-100 flex-1 overflow-auto flex items-center justify-center min-h-[550px]">
            <iframe id="previewIframe" src="" class="w-full h-[70vh] rounded-2xl border border-slate-300 bg-white shadow-inner"></iframe>
        </div>
        <div class="px-6 py-4 bg-white border-t border-slate-100 flex justify-between items-center shrink-0">
            <a id="previewDownloadBtn" href="" download class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black inline-flex items-center gap-2 shadow-sm">
                <i class="fas fa-download"></i> Unduh File Asli
            </a>
            <button type="button" onclick="closePreviewModal()" class="px-6 py-2.5 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-black cursor-pointer">
                Tutup Pratinjau
            </button>
        </div>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL TAMBAH & EDIT MATERI -->
<!-- ========================================================= -->
<div id="modalMateri" class="fixed inset-0 z-[100] flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="toggleModal('modalMateri')"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg mx-4 relative z-10 overflow-hidden transform scale-95 transition-transform duration-200" id="modalMateriContent">
        <div class="flex justify-between items-center p-6 border-b border-slate-100">
            <h3 id="modalMateriTitle" class="text-lg font-bold text-slate-800 flex items-center gap-2">
                <i class="fas fa-file-upload text-emerald-500"></i> Unggah Materi Pembelajaran
            </h3>
            <button onclick="toggleModal('modalMateri')" class="w-8 h-8 rounded-full bg-slate-100 text-slate-400 hover:text-rose-500 hover:bg-rose-50 flex items-center justify-center transition-colors">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form id="formMateri" action="{{ isset($jadwalPilih) ? route('guru.materi.store') : '#' }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
            @csrf
            <div id="materiMethod"></div>
            @if(isset($jadwalPilih)) <input type="hidden" name="jadwal_ids[]" value="{{ $jadwalPilih->id }}"> @endif
            
            <div>
                <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-2">Judul Materi</label>
                <input type="text" id="materiJudul" name="judul" placeholder="Contoh: Modul Bahasa Indonesia Bab 1" class="w-full px-4 py-3 rounded-2xl border border-slate-200 focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 outline-none text-sm font-semibold transition-all" required>
            </div>
            <div>
                <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-2">Deskripsi Singkat (Opsional)</label>
                <textarea id="materiDeskripsi" name="deskripsi" rows="3" placeholder="Tuliskan keterangan singkat mengenai materi..." class="w-full px-4 py-3 rounded-2xl border border-slate-200 focus:border-emerald-500 focus:ring-4 focus:ring-emerald-500/10 outline-none text-sm font-semibold transition-all"></textarea>
            </div>
            <div>
                <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-2">Pilih File (PDF, DOCX, PPT)</label>
                <input type="file" name="file_materi" class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-slate-50 text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 cursor-pointer">
            </div>

            <div class="flex justify-end gap-3 mt-8 pt-4 border-t border-slate-100">
                <button type="button" onclick="toggleModal('modalMateri')" class="px-5 py-3 rounded-2xl text-slate-500 font-bold hover:bg-slate-100 transition-colors text-sm">Batal</button>
                <button type="submit" id="materiSubmitBtn" class="px-6 py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-black shadow-lg shadow-emerald-600/25 transition-all text-sm">Unggah File</button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL TAMBAH & EDIT TUGAS -->
<!-- ========================================================= -->
<div id="modalTugas" class="fixed inset-0 z-[100] flex items-center justify-center hidden opacity-0 transition-opacity duration-200">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="toggleModal('modalTugas')"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg mx-4 relative z-10 overflow-hidden transform scale-95 transition-transform duration-200" id="modalTugasContent">
        <div class="flex justify-between items-center p-6 border-b border-slate-100">
            <h3 id="modalTugasTitle" class="text-lg font-bold text-slate-800 flex items-center gap-2">
                <i class="fas fa-tasks text-amber-500"></i> Buat Penugasan Baru
            </h3>
            <button onclick="toggleModal('modalTugas')" class="w-8 h-8 rounded-full bg-slate-100 text-slate-400 hover:text-rose-500 hover:bg-rose-50 flex items-center justify-center transition-colors">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form id="formTugas" action="{{ isset($jadwalPilih) ? route('guru.tugas.store') : '#' }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
            @csrf
            <div id="tugasMethod"></div>
            @if(isset($jadwalPilih)) <input type="hidden" name="jadwal_ids[]" value="{{ $jadwalPilih->id }}"> @endif
            
            <div>
                <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-2">Judul Tugas</label>
                <input type="text" id="tugasJudul" name="judul" placeholder="Contoh: Latihan Soal Matematika" class="w-full px-4 py-3 rounded-2xl border border-slate-200 focus:border-amber-500 focus:ring-4 focus:ring-amber-500/10 outline-none text-sm font-semibold transition-all" required>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-2">Waktu Mulai</label>
                    <input type="date" id="tugasMulai" name="waktu_mulai" value="{{ date('Y-m-d') }}" class="w-full px-4 py-3 rounded-2xl border border-slate-200 focus:border-amber-500 focus:ring-4 focus:ring-amber-500/10 outline-none text-sm font-semibold transition-all" required>
                </div>
                <div>
                    <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-2">Tenggat Waktu</label>
                    <input type="date" id="tugasTenggat" name="tenggat_waktu" class="w-full px-4 py-3 rounded-2xl border border-slate-200 focus:border-amber-500 focus:ring-4 focus:ring-amber-500/10 outline-none text-sm font-semibold transition-all" required>
                </div>
            </div>
            <div>
                <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-2">Instruksi Tugas</label>
                <textarea id="tugasDeskripsi" name="deskripsi" rows="3" placeholder="Tuliskan instruksi pengerjaan tugas secara rinci..." class="w-full px-4 py-3 rounded-2xl border border-slate-200 focus:border-amber-500 focus:ring-4 focus:ring-amber-500/10 outline-none text-sm font-semibold transition-all" required></textarea>
            </div>
            <div>
                <label class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-2">Lampiran File (Opsional)</label>
                <input type="file" name="file_tugas" class="w-full px-4 py-3 rounded-2xl border border-slate-200 bg-slate-50 text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-amber-50 file:text-amber-700 hover:file:bg-amber-100 cursor-pointer">
            </div>

            <div class="flex justify-end gap-3 mt-8 pt-4 border-t border-slate-100">
                <button type="button" onclick="toggleModal('modalTugas')" class="px-5 py-3 rounded-2xl text-slate-500 font-bold hover:bg-slate-100 transition-colors text-sm">Batal</button>
                <button type="submit" id="tugasSubmitBtn" class="px-6 py-3 rounded-2xl bg-amber-600 hover:bg-amber-700 text-white font-black shadow-lg shadow-amber-600/25 transition-all text-sm">Terbitkan Tugas</button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================= -->
<!-- MODAL KONFIRMASI HAPUS -->
<!-- ========================================================= -->
<div id="deleteModal" class="fixed inset-0 z-[110] flex items-center justify-center hidden opacity-0 transition-opacity duration-300">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="closeDeleteModal()"></div>
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-sm mx-4 relative z-20 p-8 text-center transform scale-95 transition-all duration-300" id="deleteModalContent">
        <div class="w-20 h-20 bg-rose-50 text-rose-500 rounded-full flex items-center justify-center mx-auto mb-5 text-3xl shadow-inner border-4 border-rose-100">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        <h3 class="text-xl font-black text-slate-800 mb-2">Konfirmasi Hapus</h3>
        <p id="deleteModalText" class="text-sm text-slate-500 mb-8 leading-relaxed">Apakah Anda yakin ingin menghapus item ini? Tindakan ini tidak dapat dibatalkan.</p>
        
        <div class="flex items-center gap-3 w-full">
            <button type="button" onclick="closeDeleteModal()" class="flex-1 py-3.5 rounded-2xl bg-slate-100 text-slate-600 font-bold text-sm hover:bg-slate-200 transition-colors">Batal</button>
            <form id="deleteForm" method="POST" class="flex-1">
                @csrf @method('DELETE')
                <button type="submit" class="w-full py-3.5 rounded-2xl bg-rose-500 text-white font-bold text-sm hover:bg-rose-600 shadow-lg shadow-rose-500/30 transition-all transform hover:-translate-y-0.5">Ya, Hapus</button>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function toggleModal(modalID) {
        const modal = document.getElementById(modalID);
        if (!modal) return;
        
        if (modal.classList.contains('hidden')) {
            if(modalID === 'modalMateri') {
                document.getElementById('modalMateriTitle').innerHTML = '<i class="fas fa-file-upload text-emerald-500 mr-2"></i> Unggah Materi Pembelajaran';
                @if(isset($jadwalPilih)) document.getElementById('formMateri').action = "{{ route('guru.materi.store') }}"; @endif
                document.getElementById('materiMethod').innerHTML = '';
                document.getElementById('materiJudul').value = '';
                document.getElementById('materiDeskripsi').value = '';
                document.getElementById('materiSubmitBtn').innerText = 'Unggah File';
            }
            if(modalID === 'modalTugas') {
                document.getElementById('modalTugasTitle').innerHTML = '<i class="fas fa-tasks text-amber-500 mr-2"></i> Buat Penugasan Baru';
                @if(isset($jadwalPilih)) document.getElementById('formTugas').action = "{{ route('guru.tugas.store') }}"; @endif
                document.getElementById('tugasMethod').innerHTML = '';
                document.getElementById('tugasJudul').value = '';
                document.getElementById('tugasDeskripsi').value = '';
                document.getElementById('tugasTenggat').value = '';
                document.getElementById('tugasSubmitBtn').innerText = 'Terbitkan Tugas';
            }

            modal.classList.remove('hidden');
            setTimeout(() => { 
                modal.classList.remove('opacity-0'); 
                modal.querySelector('div[id$="Content"]')?.classList.remove('scale-95');
            }, 10);
        } else {
            modal.classList.add('opacity-0');
            modal.querySelector('div[id$="Content"]')?.classList.add('scale-95');
            setTimeout(() => { modal.classList.add('hidden'); }, 200);
        }
    }

    // Fungsi Pratinjau Tugas Siswa dalam Modal Full Size + Tab Baru
    function openPreviewModal(fileUrl, title) {
        const modal = document.getElementById('previewModal');
        const iframe = document.getElementById('previewIframe');
        const titleSpan = document.getElementById('previewTitle');
        const downloadBtn = document.getElementById('previewDownloadBtn');
        const newTabBtn = document.getElementById('previewNewTabBtn');

        iframe.src = fileUrl;
        titleSpan.innerText = title;
        downloadBtn.href = fileUrl;
        newTabBtn.href = fileUrl;

        modal.classList.remove('hidden');
        setTimeout(() => {
            modal.classList.remove('opacity-0');
            document.getElementById('previewModalContent').classList.remove('scale-95');
        }, 10);
    }

    function closePreviewModal() {
        const modal = document.getElementById('previewModal');
        const iframe = document.getElementById('previewIframe');
        modal.classList.add('opacity-0');
        document.getElementById('previewModalContent').classList.add('scale-95');
        setTimeout(() => {
            modal.classList.add('hidden');
            iframe.src = '';
        }, 300);
    }

    function openEditMateri(id, judul, deskripsi) {
        document.getElementById('modalMateriTitle').innerHTML = '<i class="fas fa-edit text-blue-500 mr-2"></i> Edit Materi Pembelajaran';
        document.getElementById('formMateri').action = "{{ url('guru/materi') }}/" + id;
        document.getElementById('materiMethod').innerHTML = '<input type="hidden" name="_method" value="PUT">';
        document.getElementById('materiJudul').value = judul;
        document.getElementById('materiDeskripsi').value = deskripsi;
        document.getElementById('materiSubmitBtn').innerText = 'Simpan Perubahan';
        
        const modal = document.getElementById('modalMateri');
        modal.classList.remove('hidden');
        setTimeout(() => { 
            modal.classList.remove('opacity-0'); 
            document.getElementById('modalMateriContent').classList.remove('scale-95');
        }, 10);
    }

    function openEditTugas(id, judul, deskripsi, mulai, tenggat) {
        document.getElementById('modalTugasTitle').innerHTML = '<i class="fas fa-edit text-blue-500 mr-2"></i> Edit Penugasan';
        document.getElementById('formTugas').action = "{{ url('guru/tugas') }}/" + id;
        document.getElementById('tugasMethod').innerHTML = '<input type="hidden" name="_method" value="PUT">';
        document.getElementById('tugasJudul').value = judul;
        document.getElementById('tugasDeskripsi').value = deskripsi;
        document.getElementById('tugasMulai').value = mulai ? mulai.split(' ')[0] : '';
        document.getElementById('tugasTenggat').value = tenggat ? tenggat.split(' ')[0] : '';
        document.getElementById('tugasSubmitBtn').innerText = 'Simpan Perubahan';
        
        const modal = document.getElementById('modalTugas');
        modal.classList.remove('hidden');
        setTimeout(() => { 
            modal.classList.remove('opacity-0'); 
            document.getElementById('modalTugasContent').classList.remove('scale-95');
        }, 10);
    }

    function openDeleteModal(actionUrl, type) {
        const modal = document.getElementById('deleteModal');
        const form = document.getElementById('deleteForm');
        const text = document.getElementById('deleteModalText');
        
        form.action = actionUrl;
        text.innerText = `Apakah Anda yakin ingin menghapus ${type} ini? Tindakan ini tidak dapat dibatalkan.`;
        
        modal.classList.remove('hidden');
        setTimeout(() => { 
            modal.classList.remove('opacity-0'); 
            document.getElementById('deleteModalContent').classList.remove('scale-95');
        }, 10);
    }

    function closeDeleteModal() {
        const modal = document.getElementById('deleteModal');
        modal.classList.add('opacity-0');
        document.getElementById('deleteModalContent').classList.add('scale-95');
        setTimeout(() => { modal.classList.add('hidden'); }, 300);
    }

    function getPredikatJS(nilai) {
        if(nilai === null || nilai === undefined || nilai === '') return '-';
        let n = parseFloat(nilai);
        if(isNaN(n)) return '-';
        if(n >= 90) return 'A';
        if(n >= 80) return 'B';
        if(n >= 70) return 'C';
        return 'D';
    }

    function updatePredikatKd(inputId, predId) {
        const inputVal = document.getElementById(inputId)?.value;
        const predSpan = document.getElementById(predId);
        if (!predSpan) return;
        const pred = getPredikatJS(inputVal);
        predSpan.innerText = pred;
        predSpan.className = "px-2.5 py-1 rounded-lg text-xs font-black border inline-block min-w-[36px] " + getPredikatColorClass(pred);
    }

    function getPredikatColorClass(predikat) {
        if(predikat === 'A') return 'text-emerald-600 bg-emerald-50 border-emerald-200';
        if(predikat === 'B') return 'text-blue-600 bg-blue-50 border-blue-200';
        if(predikat === 'C') return 'text-amber-600 bg-amber-50 border-amber-200';
        if(predikat === 'D') return 'text-rose-600 bg-rose-50 border-rose-200';
        return 'text-slate-400 bg-slate-50 border-slate-100';
    }

    function sinkronAlpineNilai(idx) {
        const nasP = document.getElementById(`p_nas_${idx}`)?.value ?? '';
        const raporK = document.getElementById(`k_rapor_${idx}`)?.value ?? '';
        window.dispatchEvent(new CustomEvent('sync-nilai-k13', {
            detail: { idx: idx, nasP: nasP, raporK: raporK }
        }));
    }

    function hitungGridPengetahuan(idx) {
        let listNilaiKd = [], listNph = [], listNpts = [], listNpas = [];

        for (let kd = 0; kd < 5; kd++) {
            const pbVals = Array.from(document.querySelectorAll(`.p-grid-pb-${idx}-${kd}`))
                .map(el => el.value)
                .filter(v => v !== '' && !isNaN(v))
                .map(Number);

            const nphEl = document.getElementById(`p_grid_nph_${idx}_${kd}`);
            let nphVal = null;
            if (pbVals.length > 0) {
                nphVal = Math.round(pbVals.reduce((a, b) => a + b, 0) / pbVals.length);
                if (nphEl) nphEl.value = nphVal;
                listNph.push(nphVal);
            } else if (nphEl) {
                nphEl.value = '';
            }

            const nptsRaw = document.getElementById(`p_grid_npts_${idx}_${kd}`)?.value;
            const npasRaw = document.getElementById(`p_grid_npas_${idx}_${kd}`)?.value;
            const nptsVal = (nptsRaw !== '' && nptsRaw !== undefined && !isNaN(nptsRaw)) ? Number(nptsRaw) : null;
            const npasVal = (npasRaw !== '' && npasRaw !== undefined && !isNaN(npasRaw)) ? Number(npasRaw) : null;

            if (nptsVal !== null) listNpts.push(nptsVal);
            if (npasVal !== null) listNpas.push(npasVal);

            const komponenKd = [nphVal, nptsVal, npasVal].filter(v => v !== null);
            const nkdEl = document.getElementById(`p_grid_nkd_${idx}_${kd}`);
            if (komponenKd.length > 0) {
                const nkd = Math.round(komponenKd.reduce((a, b) => a + b, 0) / komponenKd.length);
                if (nkdEl) nkdEl.value = nkd;
                updatePredikatKd(`p_grid_nkd_${idx}_${kd}`, `p_grid_pred_${idx}_${kd}`);
                listNilaiKd.push(nkd);
            } else if (nkdEl) {
                nkdEl.value = '';
                updatePredikatKd(`p_grid_nkd_${idx}_${kd}`, `p_grid_pred_${idx}_${kd}`);
            }
        }

        if (listNilaiKd.length > 0) {
            document.getElementById(`p_nas_${idx}`).value = Math.round(listNilaiKd.reduce((a, b) => a + b, 0) / listNilaiKd.length);
        }
        sinkronAlpineNilai(idx);
    }

    function hitungGridKeterampilan(idx) {
        let listNilaiKd = [], listOpt1 = [], listOpt2 = [], listOpt3 = [];

        for (let kd = 0; kd < 5; kd++) {
            const getMax = (cls) => {
                const vals = Array.from(document.querySelectorAll(cls))
                    .map(el => el.value)
                    .filter(v => v !== '' && !isNaN(v))
                    .map(Number);
                return vals.length > 0 ? Math.max(...vals) : null;
            };

            const opt1 = getMax(`.k-prod-${idx}-${kd}`);
            const opt2 = getMax(`.k-prak-${idx}-${kd}`);
            const opt3 = getMax(`.k-proy-${idx}-${kd}`);

            document.getElementById(`k_grid_opt1_${idx}_${kd}`).value = opt1 !== null ? opt1 : '';
            document.getElementById(`k_grid_opt2_${idx}_${kd}`).value = opt2 !== null ? opt2 : '';
            document.getElementById(`k_grid_opt3_${idx}_${kd}`).value = opt3 !== null ? opt3 : '';

            const opts = [opt1, opt2, opt3].filter(v => v !== null);
            const nkdEl = document.getElementById(`k_grid_nkd_${idx}_${kd}`);
            if (opts.length > 0) {
                const nkd = Math.round(opts.reduce((a, b) => a + b, 0) / opts.length);
                if (nkdEl) nkdEl.value = nkd;
                updatePredikatKd(`k_grid_nkd_${idx}_${kd}`, `k_grid_pred_${idx}_${kd}`);
                listNilaiKd.push(nkd);
            } else if (nkdEl) {
                nkdEl.value = '';
                updatePredikatKd(`k_grid_nkd_${idx}_${kd}`, `k_grid_pred_${idx}_${kd}`);
            }
        }

        if (listNilaiKd.length > 0) {
            document.getElementById(`k_rapor_${idx}`).value = Math.round(listNilaiKd.reduce((a, b) => a + b, 0) / listNilaiKd.length);
        }
        sinkronAlpineNilai(idx);
    }
</script>
@endpush
@endsection
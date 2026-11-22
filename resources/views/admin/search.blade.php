@extends('layouts.admin')

@section('content')
<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-black text-slate-800 tracking-tight">Hasil Pencarian Global</h1>
        <p class="text-slate-500 text-sm mt-1">Ditemukan hasil pencarian di seluruh modul untuk kata kunci: <strong class="text-blue-600">"{{ $keyword }}"</strong></p>
    </div>
    <a href="{{ route('admin.dasbor') }}" class="px-5 py-2.5 rounded-xl font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 transition-colors flex items-center gap-2 w-fit">
        <i class="fas fa-arrow-left"></i> Kembali ke Dasbor
    </a>
</div>

<div class="space-y-6">

    <!-- 1. HASIL DATA SISWA -->
    @if($siswas->count() > 0)
        <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-sm">
            <h3 class="font-bold text-slate-800 text-lg mb-4 border-b border-slate-100 pb-3 flex items-center gap-2">
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-500 flex items-center justify-center"><i class="fas fa-user-graduate"></i></div> 
                Data Siswa ({{ $siswas->count() }})
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($siswas as $siswa)
                    <div class="p-4 bg-slate-50 rounded-2xl border border-slate-100">
                        <p class="font-bold text-slate-800">{{ $siswa->name }}</p>
                        <p class="text-[11px] text-slate-500 font-mono mt-0.5"><i class="fas fa-id-card mr-1"></i> NISN: {{ $siswa->username }}</p>
                        <div class="mt-3 flex items-center justify-between">
                            <span class="text-[10px] font-bold bg-blue-50 text-blue-600 px-2.5 py-1 rounded-md">Kelas {{ $siswa->kelas ?? 'Belum Diatur' }}</span>
                            <a href="{{ route('admin.siswa') }}?kelas={{ $siswa->kelas }}" class="text-[11px] font-bold text-emerald-600 hover:underline">Kelola <i class="fas fa-chevron-right ml-1 text-[9px]"></i></a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- 2. HASIL DATA GURU -->
    @if($gurus->count() > 0)
        <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-sm">
            <h3 class="font-bold text-slate-800 text-lg mb-4 border-b border-slate-100 pb-3 flex items-center gap-2">
                <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-500 flex items-center justify-center"><i class="fas fa-chalkboard-teacher"></i></div> 
                Data Guru ({{ $gurus->count() }})
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($gurus as $guru)
                    <div class="p-4 bg-slate-50 rounded-2xl border border-slate-100">
                        <p class="font-bold text-slate-800">{{ $guru->name }}</p>
                        <p class="text-[11px] text-slate-500 mt-0.5"><i class="fas fa-book mr-1"></i> {{ $guru->mata_pelajaran ?? 'Mapel Belum Diatur' }}</p>
                        <div class="mt-3 flex items-center justify-between">
                            @if($guru->wali_kelas)
                                <span class="text-[10px] font-bold bg-purple-50 text-purple-600 px-2.5 py-1 rounded-md">Wali Kelas {{ $guru->wali_kelas }}</span>
                            @else
                                <span></span>
                            @endif
                            <a href="{{ route('admin.guru') }}" class="text-[11px] font-bold text-indigo-600 hover:underline">Kelola <i class="fas fa-chevron-right ml-1 text-[9px]"></i></a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- 3. HASIL DATA KELAS -->
    @if($kelas->count() > 0)
        <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-sm">
            <h3 class="font-bold text-slate-800 text-lg mb-4 border-b border-slate-100 pb-3 flex items-center gap-2">
                <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-500 flex items-center justify-center"><i class="fas fa-school"></i></div> 
                Ruang Kelas ({{ $kelas->count() }})
            </h3>
            <ul class="space-y-3">
                @foreach($kelas as $k)
                    <li class="p-4 bg-slate-50 rounded-2xl border border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <p class="font-bold text-slate-800 text-base">Kelas {{ $k->nama_kelas }}</p>
                            <p class="text-xs text-slate-500 mt-1"><i class="fas fa-user-tie mr-1"></i> Wali Kelas: <strong class="text-slate-700">{{ $k->wali_kelas ?? 'Belum Ditentukan' }}</strong></p>
                        </div>
                        <a href="{{ route('admin.kelas') }}" class="text-xs font-bold bg-purple-50 text-purple-600 hover:bg-purple-100 px-4 py-2 rounded-xl text-center w-full sm:w-auto transition-colors">Menuju Manajemen Kelas</a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- 4. HASIL MATA PELAJARAN -->
    @if($mapels->count() > 0)
        <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-sm">
            <h3 class="font-bold text-slate-800 text-lg mb-4 border-b border-slate-100 pb-3 flex items-center gap-2">
                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-500 flex items-center justify-center"><i class="fas fa-book-open"></i></div> 
                Mata Pelajaran ({{ $mapels->count() }})
            </h3>
            <ul class="space-y-3">
                @foreach($mapels as $mapel)
                    <li class="p-3 bg-slate-50 rounded-2xl border border-slate-100 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="w-12 h-12 rounded-xl bg-white border border-slate-200 flex items-center justify-center font-mono font-bold text-xs text-slate-600 shadow-sm">{{ $mapel->kode_mapel }}</span>
                            <div>
                                <p class="font-bold text-slate-800">{{ $mapel->nama_mapel }}</p>
                                <p class="text-[11px] text-slate-500 mt-0.5">KKM: {{ $mapel->kkm }}</p>
                            </div>
                        </div>
                        <a href="{{ route('admin.mapel') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-100 transition-colors"><i class="fas fa-arrow-right text-sm"></i></a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- 5. HASIL JADWAL PELAJARAN -->
    @if($jadwals->count() > 0)
        <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-sm">
            <h3 class="font-bold text-slate-800 text-lg mb-4 border-b border-slate-100 pb-3 flex items-center gap-2">
                <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-500 flex items-center justify-center"><i class="fas fa-calendar-alt"></i></div> 
                Jadwal Pelajaran ({{ $jadwals->count() }})
            </h3>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                @foreach($jadwals as $jadwal)
                    <div class="p-4 bg-slate-50 rounded-2xl border border-slate-100 flex items-center justify-between">
                        <div>
                            <p class="font-bold text-slate-800">{{ $jadwal->mata_pelajaran }}</p>
                            <div class="flex items-center gap-3 mt-1.5 text-[11px] font-bold">
                                <span class="bg-amber-100 text-amber-700 px-2 py-0.5 rounded-md uppercase">{{ $jadwal->hari }}</span>
                                <span class="text-slate-500"><i class="far fa-clock mr-1"></i> {{ date('H:i', strtotime($jadwal->jam_mulai)) }} - {{ date('H:i', strtotime($jadwal->jam_selesai)) }}</span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-1.5"><i class="fas fa-user-tie mr-1"></i> {{ $jadwal->guru->name ?? 'Pengampu Belum Diatur' }}</p>
                        </div>
                        <div class="text-right">
                            <span class="block text-sm font-black text-slate-800 mb-2">Kelas {{ $jadwal->kelas->nama_kelas ?? '-' }}</span>
                            <a href="{{ route('admin.jadwal') }}?kelas={{ $jadwal->kelas->nama_kelas ?? '' }}" class="text-[11px] font-bold text-amber-600 hover:underline">Kelola Jadwal</a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- 6. HASIL PENGUMUMAN -->
    @if($pengumumans->count() > 0)
        <div class="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-sm">
            <h3 class="font-bold text-slate-800 text-lg mb-4 border-b border-slate-100 pb-3 flex items-center gap-2">
                <div class="w-8 h-8 rounded-lg bg-rose-50 text-rose-500 flex items-center justify-center"><i class="fas fa-bullhorn"></i></div> 
                Pengumuman Sistem ({{ $pengumumans->count() }})
            </h3>
            <ul class="space-y-3">
                @foreach($pengumumans as $pengumuman)
                    <li class="p-4 bg-slate-50 rounded-2xl border border-slate-100">
                        <div class="flex items-center justify-between mb-1">
                            <p class="font-bold text-slate-800">{{ $pengumuman->judul }}</p>
                            <span class="text-[10px] font-bold bg-slate-200 text-slate-600 px-2 py-0.5 rounded-md">{{ \Carbon\Carbon::parse($pengumuman->created_at)->diffForHumans() }}</span>
                        </div>
                        <p class="text-xs text-slate-500 line-clamp-2 mt-1">{{ strip_tags($pengumuman->isi) }}</p>
                        <a href="{{ route('admin.pengumuman') }}" class="inline-block mt-3 text-[11px] font-bold text-rose-600 hover:underline">Baca Selengkapnya &rarr;</a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- JIKA TIDAK ADA HASIL SAMA SEKALI -->
    @if($gurus->count() == 0 && $siswas->count() == 0 && $mapels->count() == 0 && $kelas->count() == 0 && $jadwals->count() == 0 && $pengumumans->count() == 0)
        <div class="text-center py-20 bg-white rounded-3xl border border-slate-200/80 shadow-sm">
            <i class="fas fa-search text-6xl mb-5 opacity-10 block text-slate-800"></i>
            <h2 class="font-black text-2xl text-slate-800 mb-2">Pencarian Tidak Ditemukan</h2>
            <p class="text-sm text-slate-500">Kami tidak dapat menemukan data yang cocok dengan kata kunci <strong class="text-slate-800">"{{ $keyword }}"</strong> di seluruh modul SIAKAD.</p>
            <p class="text-xs text-slate-400 mt-1">Periksa kembali ejaan Anda atau coba gunakan kata kunci yang lebih umum.</p>
            
            <a href="{{ route('admin.dasbor') }}" class="inline-flex items-center gap-2 mt-6 px-6 py-3 rounded-xl font-bold bg-blue-600 hover:bg-blue-700 text-white shadow-lg shadow-blue-600/20 transition-all">
                <i class="fas fa-home"></i> Kembali ke Dasbor
            </a>
        </div>
    @endif
</div>
@endsection
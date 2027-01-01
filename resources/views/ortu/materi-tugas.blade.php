@extends('layouts.ortu')

@section('title', 'Materi & Tugas Pembelajaran')

@section('content')
<style>
    @keyframes fadeInUp {
        0% { opacity: 0; transform: translateY(16px); }
        100% { opacity: 1; transform: translateY(0); }
    }
    .animate-fade-in-up {
        opacity: 0;
        animation: fadeInUp 0.5s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    .hide-scrollbar::-webkit-scrollbar { display: none; }
    .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

    /* Styling Tampilan Pratinjau Dokumen Word (.docx) */
    .docx-preview-content h1 { font-size: 1.5rem; font-weight: 800; margin-bottom: 0.75rem; color: #0f172a; }
    .docx-preview-content h2 { font-size: 1.25rem; font-weight: 700; margin-top: 1.25rem; margin-bottom: 0.5rem; color: #1e293b; }
    .docx-preview-content h3 { font-size: 1.1rem; font-weight: 700; margin-top: 1rem; margin-bottom: 0.4rem; color: #334155; }
    .docx-preview-content p { margin-bottom: 0.75rem; line-height: 1.75; font-size: 0.95rem; color: #1e293b; }
    .docx-preview-content ul { list-style-type: disc; padding-left: 1.5rem; margin-bottom: 0.75rem; }
    .docx-preview-content ol { list-style-type: decimal; padding-left: 1.5rem; margin-bottom: 0.75rem; }
    .docx-preview-content li { margin-bottom: 0.35rem; font-size: 0.95rem; }
    .docx-preview-content table { width: 100%; border-collapse: collapse; margin: 1rem 0; font-size: 0.85rem; }
    .docx-preview-content th, .docx-preview-content td { border: 1px solid #cbd5e1; padding: 0.5rem 0.75rem; text-align: left; }
    .docx-preview-content th { background-color: #f8fafc; font-weight: 700; }
    .docx-preview-content img { max-width: 100%; height: auto; border-radius: 0.5rem; margin: 0.75rem 0; }

    /* Styling Tampilan Pratinjau Excel (.xlsx/.csv) */
    .excel-preview-table table { width: 100%; border-collapse: collapse; font-size: 0.8rem; }
    .excel-preview-table td, .excel-preview-table th { border: 1px solid #e2e8f0; padding: 0.45rem 0.7rem; white-space: nowrap; }
    .excel-preview-table tr:first-child td { background-color: #f8fafc; font-weight: 800; color: #1e293b; }
</style>

@php
    $namaSiswa = auth()->user()->name ?? 'Siswa';
    $kelasSiswa = auth()->user()->kelas ?? '6A';
    \Carbon\Carbon::setLocale('id');

    // Ambil seluruh jadwal pelajaran kelas siswa
    $jadwals = \App\Models\Jadwal::with(['kelas', 'guru'])
        ->whereHas('kelas', function ($q) use ($kelasSiswa) {
            $q->where('nama_kelas', 'like', '%' . trim($kelasSiswa) . '%');
        })
        ->orderByRaw("CASE hari WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 WHEN 'Sabtu' THEN 6 WHEN 'Minggu' THEN 7 ELSE 8 END")
        ->orderBy('jam_mulai', 'asc')
        ->get();

    // Siapkan data materi & tugas per jadwal
    $daftarModul = $jadwals->map(function ($j) use ($kelasSiswa) {
        $namaMapel = isset($j->mata_pelajaran) && $j->mata_pelajaran
            ? $j->mata_pelajaran
            : (\App\Models\MataPelajaran::find($j->mapel_id)->nama_mapel ?? 'Mata Pelajaran');

        $materis = class_exists(\App\Models\Materi::class)
            ? \App\Models\Materi::where('jadwal_id', $j->id)->latest()->get()
            : collect();

        $tugass = class_exists(\App\Models\Tugas::class)
            ? \App\Models\Tugas::where('jadwal_id', $j->id)->latest()->get()
            : collect();

        return (object) [
            'jadwal'     => $j,
            'nama_mapel' => $namaMapel,
            'nama_guru'  => $j->guru->name ?? 'Belum Ditentukan',
            'nama_kelas' => $j->kelas->nama_kelas ?? $kelasSiswa,
            'materis'    => $materis,
            'tugass'     => $tugass,
        ];
    });

    $totalMateri = $daftarModul->sum(fn($m) => $m->materis->count());
    $totalTugas  = $daftarModul->sum(fn($m) => $m->tugass->count());

    // Cek apakah dibuka dari halaman jadwal dengan parameter ?jadwal_id=X
    $initialJadwalId = request()->query('jadwal_id') ? (string) request()->query('jadwal_id') : 'all';

    // Variasi warna header modul (mengutamakan emerald-teal seperti tampilan referensi)
    $warnaHeader = [
        'from-emerald-600 to-teal-700',
        'from-blue-600 to-indigo-700',
        'from-amber-500 to-orange-600',
        'from-purple-600 to-pink-600',
    ];
@endphp

<div class="max-w-5xl mx-auto space-y-6"
     x-data="{
        selectedJadwal: '{{ $initialJadwalId }}',
        searchQuery: '',
        hanyaAdaIsi: false
     }">

    <!-- ========================================================= -->
    <!-- HEADER HALAMAN MATERI & TUGAS                             -->
    <!-- ========================================================= -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 animate-fade-in-up" style="animation-delay: 50ms;">
        <div>
            <div class="flex items-center gap-2 text-xs font-bold text-slate-400 mb-1">
                <a href="{{ route('ortu.jadwal') }}" class="hover:text-amber-600 transition-colors flex items-center gap-1">
                    <i class="fas fa-arrow-left"></i> Kembali ke Jadwal
                </a>
                <span>/</span>
                <span class="text-emerald-600">Materi & Tugas</span>
            </div>
            <h1 class="text-2xl lg:text-3xl font-black text-slate-800 tracking-tight">Materi & Tugas Pembelajaran</h1>
            <p class="text-sm text-slate-500 font-medium mt-1">
                Bahan ajar dan tugas mata pelajaran Kelas <strong class="text-emerald-600">{{ $kelasSiswa }}</strong> untuk <strong class="text-slate-700">{{ $namaSiswa }}</strong>.
            </p>
        </div>

        <!-- Ringkasan Jumlah Materi & Tugas -->
        <div class="flex items-center gap-3 shrink-0">
            <div class="bg-white border border-slate-200/80 px-4 py-2.5 rounded-2xl shadow-sm flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i class="fas fa-book-open"></i>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total Materi</p>
                    <p class="text-sm font-black text-slate-800">{{ $totalMateri }} File</p>
                </div>
            </div>

            <div class="bg-white border border-slate-200/80 px-4 py-2.5 rounded-2xl shadow-sm flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i class="fas fa-tasks"></i>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total Tugas</p>
                    <p class="text-sm font-black text-slate-800">{{ $totalTugas }} Tugas</p>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- BAR FILTER MATA PELAJARAN & PENCARIAN                     -->
    <!-- ========================================================= -->
    <div class="bg-white p-3 rounded-2xl border border-slate-100 shadow-sm space-y-3 animate-fade-in-up" style="animation-delay: 100ms;">
        <!-- Tab Filter Mata Pelajaran -->
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1">
            <button type="button"
                @click="selectedJadwal = 'all'"
                :class="selectedJadwal === 'all'
                    ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/20'
                    : 'text-slate-600 hover:bg-emerald-50 hover:text-emerald-700'"
                class="px-4 py-2 rounded-xl font-extrabold text-xs transition-all whitespace-nowrap flex items-center gap-2 shrink-0 cursor-pointer">
                <span>Semua Mapel</span>
                <span :class="selectedJadwal === 'all' ? 'bg-white/25 text-white' : 'bg-slate-100 text-slate-500'"
                      class="px-2 py-0.5 rounded-full text-[10px] font-black">
                    {{ $daftarModul->count() }}
                </span>
            </button>

            @foreach($daftarModul as $modul)
                @php
                    $totalItemMapel = $modul->materis->count() + $modul->tugass->count();
                @endphp
                <button type="button"
                    @click="selectedJadwal = '{{ $modul->jadwal->id }}'"
                    :class="selectedJadwal === '{{ $modul->jadwal->id }}'
                        ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/20'
                        : 'text-slate-600 hover:bg-emerald-50 hover:text-emerald-700'"
                    class="px-4 py-2 rounded-xl font-extrabold text-xs transition-all whitespace-nowrap flex items-center gap-2 shrink-0 cursor-pointer">
                    <span>{{ $modul->nama_mapel }}</span>
                    @if($totalItemMapel > 0)
                        <span :class="selectedJadwal === '{{ $modul->jadwal->id }}' ? 'bg-white/25 text-white' : 'bg-emerald-50 text-emerald-700'"
                              class="px-2 py-0.5 rounded-full text-[10px] font-black">
                            {{ $totalItemMapel }}
                        </span>
                    @endif
                </button>
            @endforeach
        </div>

        <!-- Input Pencarian & Filter Modul Terisi -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2 border-t border-slate-100">
            <div class="relative flex-1">
                <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                <input type="text"
                    x-model="searchQuery"
                    placeholder="Cari nama mata pelajaran, pengajar, judul materi, atau tugas..."
                    class="w-full pl-9 pr-4 py-2 rounded-xl bg-slate-50 border border-slate-200/80 text-xs font-semibold text-slate-700 focus:outline-none focus:border-emerald-500 focus:bg-white transition-colors">
            </div>

            <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-600 cursor-pointer select-none shrink-0 px-2">
                <input type="checkbox" x-model="hanyaAdaIsi" class="rounded text-emerald-600 focus:ring-emerald-500">
                <span>Hanya mapel yang sudah ada materi/tugas</span>
            </label>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- DAFTAR KARTU MODUL MATERI & TUGAS PER MATA PELAJARAN      -->
    <!-- ========================================================= -->
    @if($daftarModul->count() > 0)
        <div class="space-y-8 animate-fade-in-up" style="animation-delay: 160ms;">
            @foreach($daftarModul as $index => $modul)
                @php
                    $j = $modul->jadwal;
                    $gradasi = $warnaHeader[$index % count($warnaHeader)];
                    $hasContent = ($modul->materis->count() + $modul->tugass->count()) > 0;

                    // Teks pencarian untuk filter client-side
                    $searchableText = strtolower(implode(' ', [
                        $modul->nama_mapel,
                        $modul->nama_guru,
                        $j->hari,
                        $modul->materis->pluck('judul')->implode(' '),
                        $modul->tugass->pluck('judul')->implode(' '),
                    ]));
                @endphp

                <div x-show="(selectedJadwal === 'all' || selectedJadwal === '{{ $j->id }}')
                             && (!hanyaAdaIsi || {{ $hasContent ? 'true' : 'false' }})
                             && (searchQuery.trim() === '' || {{ json_encode($searchableText) }}.includes(searchQuery.toLowerCase().trim()))"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 translate-y-2"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="bg-white rounded-3xl shadow-md border border-slate-100 overflow-hidden">

                    <!-- HEADER KARTU MATA PELAJARAN -->
                    <div class="bg-gradient-to-r {{ $gradasi }} p-6 text-white relative overflow-hidden">
                        <i class="fas fa-graduation-cap absolute -right-4 -bottom-6 text-8xl text-white/10 pointer-events-none"></i>
                        <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <div class="flex flex-wrap items-center gap-2 mb-2">
                                    <span class="px-3 py-1 rounded-lg bg-white/20 text-[10px] font-black uppercase tracking-wider border border-white/20">
                                        {{ strtoupper($j->hari) }} • {{ date('H:i', strtotime($j->jam_mulai)) }} - {{ date('H:i', strtotime($j->jam_selesai)) }} WIB
                                    </span>
                                    <span class="px-3 py-1 rounded-lg bg-white/20 text-[10px] font-black uppercase tracking-wider border border-white/20">
                                        KELAS {{ strtoupper($modul->nama_kelas) }}
                                    </span>
                                </div>
                                <h2 class="text-xl sm:text-2xl font-black uppercase tracking-tight">{{ $modul->nama_mapel }}</h2>
                                <p class="text-xs text-white/90 font-semibold mt-1 flex items-center gap-1.5">
                                    <i class="fas fa-chalkboard-teacher"></i> Pengajar: {{ $modul->nama_guru }}
                                </p>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <span class="px-3 py-1.5 rounded-xl bg-white/15 backdrop-blur-sm border border-white/20 text-xs font-extrabold">
                                    {{ $modul->materis->count() }} Materi • {{ $modul->tugass->count() }} Tugas
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- ISI MODUL: MATERI PEMBELAJARAN & TUGAS -->
                    <div class="p-6 space-y-6 bg-slate-50/40">

                        <!-- BAGIAN 1: MATERI PEMBELAJARAN -->
                        <div class="bg-white rounded-2xl border border-slate-100 p-5 shadow-sm space-y-4">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                                <h3 class="font-black text-slate-800 text-sm flex items-center gap-2.5">
                                    <span class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                                        <i class="fas fa-book"></i>
                                    </span>
                                    Materi Pembelajaran
                                </h3>
                                <span class="px-3 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-100 text-[11px] font-black">
                                    {{ $modul->materis->count() }} File Materi
                                </span>
                            </div>

                            @if($modul->materis->count() > 0)
                                <div class="space-y-3">
                                    @foreach($modul->materis as $materi)
                                        @php
                                            $ekstensiMateri = $materi->file_path ? strtolower(pathinfo($materi->file_path, PATHINFO_EXTENSION)) : '';
                                        @endphp
                                        <div class="p-4 rounded-2xl border border-emerald-100/80 hover:border-emerald-300 bg-slate-50/60 flex flex-col sm:flex-row sm:items-center justify-between gap-4 transition-all">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-2 flex-wrap">
                                                    <h4 class="font-extrabold text-slate-800 text-sm">{{ $materi->judul }}</h4>
                                                    @if($ekstensiMateri)
                                                        <span class="px-2 py-0.5 rounded-md bg-slate-200/80 text-slate-600 text-[9px] font-black uppercase">
                                                            .{{ $ekstensiMateri }}
                                                        </span>
                                                    @endif
                                                </div>
                                                <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                                                    {{ $materi->deskripsi ?: 'Tidak ada catatan deskripsi tambahan.' }}
                                                </p>
                                                <p class="text-[11px] text-slate-400 font-bold mt-2">
                                                    <i class="far fa-clock text-emerald-500 mr-1"></i> Diunggah: {{ $materi->created_at ? $materi->created_at->translatedFormat('d M Y, H:i') . ' WIB' : '-' }}
                                                </p>
                                            </div>

                                            @if($materi->file_path)
                                                <div class="flex items-center gap-2 shrink-0">
                                                    <!-- Tombol Buka Langsung di Layar Tanpa Download -->
                                                    <button type="button"
                                                        data-jenis="materi"
                                                        data-id="{{ $materi->id }}"
                                                        data-judul="{{ $materi->judul }}"
                                                        data-ext="{{ $ekstensiMateri }}"
                                                        onclick="openPreviewFromBtn(this)"
                                                        class="px-4 py-2 rounded-xl bg-white hover:bg-blue-50 text-slate-700 hover:text-blue-700 border border-slate-200 hover:border-blue-200 text-xs font-extrabold transition-colors flex items-center gap-1.5 shadow-sm cursor-pointer">
                                                        <i class="fas fa-eye text-blue-500"></i> Buka
                                                    </button>

                                                    <!-- Tombol Unduh dengan Nama Sama Persis Seperti Judul Materi -->
                                                    <a href="{{ route('ortu.file.unduh', ['jenis' => 'materi', 'id' => $materi->id]) }}"
                                                       class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold transition-colors flex items-center gap-1.5 shadow-sm">
                                                        <i class="fas fa-download"></i> Unduh
                                                    </a>
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="text-center py-8 text-slate-400 bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                                    <i class="fas fa-folder-open text-2xl mb-1.5 text-slate-300 block"></i>
                                    <p class="text-xs font-bold text-slate-500">Belum ada materi yang diunggah oleh {{ $modul->nama_guru }} pada mata pelajaran ini.</p>
                                </div>
                            @endif
                        </div>

                        <!-- BAGIAN 2: TUGAS & PR MATA PELAJARAN -->
                        <div class="bg-white rounded-2xl border border-slate-100 p-5 shadow-sm space-y-4">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                                <h3 class="font-black text-slate-800 text-sm flex items-center gap-2.5">
                                    <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                                        <i class="fas fa-tasks"></i>
                                    </span>
                                    Tugas & PR Mata Pelajaran
                                </h3>
                                <span class="px-3 py-1 rounded-lg bg-amber-50 text-amber-700 border border-amber-100 text-[11px] font-black">
                                    {{ $modul->tugass->count() }} Tugas
                                </span>
                            </div>

                            @if($modul->tugass->count() > 0)
                                <div class="space-y-3">
                                    @foreach($modul->tugass as $tugas)
                                        @php
                                            $ekstensiTugas = $tugas->file_tugas ? strtolower(pathinfo($tugas->file_tugas, PATHINFO_EXTENSION)) : '';
                                            $lewatDeadline = $tugas->tenggat_waktu && now()->gt(\Carbon\Carbon::parse($tugas->tenggat_waktu)->endOfDay());
                                        @endphp
                                        <div class="p-4 rounded-2xl border border-amber-100/80 hover:border-amber-300 bg-slate-50/60 space-y-3 transition-all">
                                            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                                <div class="min-w-0 flex-1">
                                                    <div class="flex items-center gap-2 flex-wrap">
                                                        <h4 class="font-extrabold text-slate-800 text-sm">{{ $tugas->judul }}</h4>
                                                        @if($ekstensiTugas)
                                                            <span class="px-2 py-0.5 rounded-md bg-slate-200/80 text-slate-600 text-[9px] font-black uppercase">
                                                                .{{ $ekstensiTugas }}
                                                            </span>
                                                        @endif
                                                        @if($lewatDeadline)
                                                            <span class="px-2 py-0.5 rounded-md bg-rose-100 text-rose-700 text-[9px] font-black uppercase">Tenggat Lewat</span>
                                                        @else
                                                            <span class="px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-700 text-[9px] font-black uppercase">Aktif</span>
                                                        @endif
                                                    </div>
                                                    <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">
                                                        {{ $tugas->deskripsi ?: 'Tidak ada instruksi tambahan.' }}
                                                    </p>
                                                </div>

                                                @if($tugas->file_tugas)
                                                    <div class="flex items-center gap-2 shrink-0">
                                                        <!-- Tombol Lihat Soal Langsung Tanpa Download -->
                                                        <button type="button"
                                                            data-jenis="tugas"
                                                            data-id="{{ $tugas->id }}"
                                                            data-judul="{{ $tugas->judul }}"
                                                            data-ext="{{ $ekstensiTugas }}"
                                                            onclick="openPreviewFromBtn(this)"
                                                            class="px-4 py-2 rounded-xl bg-white hover:bg-blue-50 text-slate-700 hover:text-blue-700 border border-slate-200 hover:border-blue-200 text-xs font-extrabold transition-colors flex items-center gap-1.5 shadow-sm cursor-pointer">
                                                            <i class="fas fa-eye text-blue-500"></i> Lihat Soal
                                                        </button>

                                                        <!-- Tombol Unduh dengan Nama Sama Persis Seperti Judul Tugas -->
                                                        <a href="{{ route('ortu.file.unduh', ['jenis' => 'tugas', 'id' => $tugas->id]) }}"
                                                           class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-extrabold transition-colors flex items-center gap-1.5 shadow-sm">
                                                            <i class="fas fa-download"></i> Unduh
                                                        </a>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="flex flex-wrap items-center justify-between gap-2 pt-2.5 border-t border-slate-200/70 text-[11px] font-bold">
                                                <div class="flex flex-wrap items-center gap-4">
                                                    <span class="text-blue-600">
                                                        <i class="fas fa-play-circle mr-1"></i> Mulai: {{ $tugas->waktu_mulai ? \Carbon\Carbon::parse($tugas->waktu_mulai)->translatedFormat('d M Y') : '-' }}
                                                    </span>
                                                    <span class="text-rose-600">
                                                        <i class="far fa-clock mr-1"></i> Batas Waktu: {{ $tugas->tenggat_waktu ? \Carbon\Carbon::parse($tugas->tenggat_waktu)->translatedFormat('d M Y') : '-' }}
                                                    </span>
                                                </div>

                                                <a href="{{ route('ortu.tugas') }}" class="text-amber-600 hover:text-amber-700 inline-flex items-center gap-1">
                                                    <span>Buka Halaman Lengkap Tugas & PR</span>
                                                    <i class="fas fa-arrow-right text-[10px]"></i>
                                                </a>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="text-center py-8 text-slate-400 bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                                    <i class="fas fa-clipboard-check text-2xl mb-1.5 text-slate-300 block"></i>
                                    <p class="text-xs font-bold text-slate-500">Belum ada tugas yang diberikan pada mata pelajaran ini.</p>
                                </div>
                            @endif
                        </div>

                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="bg-white rounded-3xl p-14 border border-dashed border-slate-200 text-center text-slate-400">
            <div class="w-16 h-16 rounded-2xl bg-emerald-50 text-emerald-500 flex items-center justify-center text-2xl mx-auto mb-4">
                <i class="fas fa-book-open"></i>
            </div>
            <h3 class="text-base font-black text-slate-700">Belum Ada Materi & Tugas</h3>
            <p class="text-xs text-slate-500 max-w-md mx-auto mt-1">
                Jadwal maupun modul pembelajaran untuk Kelas <strong>{{ $kelasSiswa }}</strong> belum tersedia saat ini.
            </p>
        </div>
    @endif

    <!-- ========================================================= -->
    <!-- MODAL PRATINJAU DOKUMEN LANGSUNG (DI-TELEPORT KE BODY)    -->
    <!-- ========================================================= -->
    <template x-teleport="body">
        <div id="modalPreviewDokumen" class="fixed inset-0 z-[1100] hidden flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/75 backdrop-blur-sm" onclick="closePreviewFile()"></div>

            <div class="bg-white rounded-3xl shadow-2xl w-full max-w-5xl relative z-10 overflow-hidden flex flex-col max-h-[92vh]">
                <!-- Header Modal Pratinjau -->
                <div class="px-6 py-4 bg-slate-800 text-white flex items-center justify-between gap-4 shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center shrink-0">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <h3 id="previewFileTitle" class="font-extrabold text-sm sm:text-base truncate">Nama File</h3>
                                <span id="previewFileBadge" class="px-2 py-0.5 rounded bg-white/15 text-[10px] font-black uppercase tracking-wider shrink-0">DOCX</span>
                            </div>
                            <p class="text-[11px] text-slate-300">Pratinjau dokumen langsung dari portal pembelajaran</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <a id="previewNewTabBtn" href="#" target="_blank"
                           class="hidden px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold transition-colors items-center gap-1.5">
                            <i class="fas fa-external-link-alt"></i> <span class="hidden sm:inline">Tab Baru</span>
                        </a>
                        <a id="previewDownloadBtn" href="#"
                           class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-extrabold transition-colors flex items-center gap-1.5 shadow-sm">
                            <i class="fas fa-download"></i> <span>Unduh</span>
                        </a>
                        <button type="button" onclick="closePreviewFile()"
                                class="w-9 h-9 rounded-xl bg-white/10 hover:bg-rose-500 text-white flex items-center justify-center transition-colors cursor-pointer">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>

                <!-- Isi Pratinjau File -->
                <div id="previewModalBody" class="p-5 overflow-y-auto flex-1 bg-slate-100/80">
                    <!-- Konten dirender otomatis oleh JavaScript -->
                </div>
            </div>
        </div>
    </template>

</div>

<!-- Library Pembaca File Word (.docx) & Excel (.xlsx) Langsung di Browser -->
<script src="https://cdn.jsdelivr.net/npm/mammoth@1.8.0/mammoth.browser.min.js"
        onerror="this.onerror=null;this.src='https://cdnjs.cloudflare.com/ajax/libs/mammoth/1.8.0/mammoth.browser.min.js';"></script>
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"
        onerror="this.onerror=null;this.src='https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js';"></script>

<script>
    function openPreviewFromBtn(btn) {
        const jenis = btn.getAttribute('data-jenis');
        const id = btn.getAttribute('data-id');
        const judul = btn.getAttribute('data-judul') || 'Dokumen';
        const ekstensi = btn.getAttribute('data-ext') || '';
        openPreviewFile(jenis, id, judul, ekstensi);
    }

    async function openPreviewFile(jenis, id, judul, ekstensi) {
        const ext = (ekstensi || '').toLowerCase().trim();
        const viewUrl = `{{ url('/ortu/file/lihat') }}/${jenis}/${id}`;
        const downloadUrl = `{{ url('/ortu/file/unduh') }}/${jenis}/${id}`;
        const namaLengkap = ext ? `${judul}.${ext}` : judul;

        const modal = document.getElementById('modalPreviewDokumen');
        const titleEl = document.getElementById('previewFileTitle');
        const badgeEl = document.getElementById('previewFileBadge');
        const dlBtn = document.getElementById('previewDownloadBtn');
        const openNewTabBtn = document.getElementById('previewNewTabBtn');
        const bodyEl = document.getElementById('previewModalBody');

        if (!modal || !bodyEl) return;

        titleEl.textContent = namaLengkap;
        badgeEl.textContent = ext ? ext.toUpperCase() : 'FILE';
        dlBtn.href = downloadUrl;
        openNewTabBtn.href = viewUrl;

        bodyEl.innerHTML = `
            <div class="flex flex-col items-center justify-center py-20 text-slate-400">
                <i class="fas fa-circle-notch fa-spin text-4xl text-amber-500 mb-3"></i>
                <p class="text-sm font-bold text-slate-600">Membuka ${namaLengkap}...</p>
            </div>
        `;

        modal.classList.remove('hidden');

        try {
            if (['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp'].includes(ext)) {
                openNewTabBtn.classList.remove('hidden');
                openNewTabBtn.classList.add('inline-flex');
                bodyEl.innerHTML = `
                    <div class="flex items-center justify-center p-4 bg-white rounded-2xl border border-slate-200 min-h-[60vh]">
                        <img src="${viewUrl}" alt="${namaLengkap}" class="max-w-full max-h-[74vh] rounded-xl shadow-sm object-contain">
                    </div>
                `;
            } else if (ext === 'pdf') {
                openNewTabBtn.classList.remove('hidden');
                openNewTabBtn.classList.add('inline-flex');
                bodyEl.innerHTML = `
                    <iframe src="${viewUrl}#toolbar=1" class="w-full h-[75vh] rounded-2xl border border-slate-200 bg-white" title="${namaLengkap}"></iframe>
                `;
            } else if (ext === 'docx') {
                openNewTabBtn.classList.add('hidden');
                openNewTabBtn.classList.remove('inline-flex');
                if (typeof mammoth === 'undefined') {
                    throw new Error('Library pembaca Word belum termuat. Periksa koneksi internet Anda.');
                }
                const response = await fetch(viewUrl, { credentials: 'same-origin' });
                if (!response.ok) throw new Error('File tidak ditemukan atau gagal dimuat.');
                const arrayBuffer = await response.arrayBuffer();
                const result = await mammoth.convertToHtml({ arrayBuffer: arrayBuffer });
                bodyEl.innerHTML = `
                    <div class="bg-white border border-slate-200 shadow-sm rounded-2xl p-6 sm:p-10 max-w-4xl mx-auto min-h-[65vh] docx-preview-content">
                        ${result.value || '<p class="text-slate-400 italic text-center py-10">Dokumen ini tidak memiliki teks yang dapat ditampilkan.</p>'}
                    </div>
                `;
            } else if (['xlsx', 'xls', 'csv'].includes(ext)) {
                openNewTabBtn.classList.add('hidden');
                openNewTabBtn.classList.remove('inline-flex');
                if (typeof XLSX === 'undefined') {
                    throw new Error('Library pembaca Excel belum termuat. Periksa koneksi internet Anda.');
                }
                const response = await fetch(viewUrl, { credentials: 'same-origin' });
                if (!response.ok) throw new Error('File spreadsheet gagal dimuat.');
                const arrayBuffer = await response.arrayBuffer();
                const workbook = XLSX.read(arrayBuffer, { type: 'array' });
                let htmlTables = '';
                workbook.SheetNames.forEach(sheetName => {
                    const sheet = workbook.Sheets[sheetName];
                    const tableHtml = XLSX.utils.sheet_to_html(sheet);
                    htmlTables += `
                        <div class="mb-6">
                            <span class="inline-block px-3 py-1 rounded-lg bg-emerald-50 text-emerald-700 font-black text-xs mb-2">Sheet: ${sheetName}</span>
                            <div class="overflow-x-auto border border-slate-200 rounded-xl bg-white p-3 excel-preview-table">
                                ${tableHtml}
                            </div>
                        </div>
                    `;
                });
                bodyEl.innerHTML = htmlTables;
            } else if (ext === 'txt') {
                openNewTabBtn.classList.remove('hidden');
                openNewTabBtn.classList.add('inline-flex');
                const response = await fetch(viewUrl, { credentials: 'same-origin' });
                if (!response.ok) throw new Error('Gagal memuat file teks.');
                const textContent = await response.text();
                bodyEl.innerHTML = `
                    <pre class="bg-white border border-slate-200 rounded-2xl p-6 text-xs text-slate-700 whitespace-pre-wrap font-mono overflow-x-auto">${textContent.replace(/</g, '&lt;')}</pre>
                `;
            } else if (['mp4', 'webm', 'ogg'].includes(ext)) {
                openNewTabBtn.classList.remove('hidden');
                openNewTabBtn.classList.add('inline-flex');
                bodyEl.innerHTML = `
                    <div class="flex items-center justify-center bg-black rounded-2xl overflow-hidden">
                        <video src="${viewUrl}" controls class="w-full max-h-[72vh]"></video>
                    </div>
                `;
            } else if (['mp3', 'wav'].includes(ext)) {
                openNewTabBtn.classList.remove('hidden');
                openNewTabBtn.classList.add('inline-flex');
                bodyEl.innerHTML = `
                    <div class="flex flex-col items-center justify-center py-16 bg-white rounded-2xl border border-slate-200">
                        <i class="fas fa-music text-5xl text-amber-500 mb-4"></i>
                        <p class="font-extrabold text-slate-700 mb-4">${namaLengkap}</p>
                        <audio src="${viewUrl}" controls class="w-full max-w-md"></audio>
                    </div>
                `;
            } else {
                openNewTabBtn.classList.add('hidden');
                openNewTabBtn.classList.remove('inline-flex');
                bodyEl.innerHTML = `
                    <div class="flex flex-col items-center justify-center py-16 px-6 text-center bg-white rounded-2xl border border-dashed border-slate-200">
                        <div class="w-16 h-16 rounded-2xl bg-amber-50 text-amber-500 flex items-center justify-center text-3xl mb-4">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <h4 class="text-base font-black text-slate-800">Format .${ext.toUpperCase()} Perlu Diunduh untuk Dibuka</h4>
                        <p class="text-xs text-slate-500 max-w-md mt-1.5 mb-5">
                            Browser tidak mendukung pembacaan langsung untuk format <strong>.${ext}</strong>. Klik tombol di bawah untuk mengunduh dengan nama <strong>${namaLengkap}</strong>.
                        </p>
                        <a href="${downloadUrl}" class="px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs shadow-md transition-colors inline-flex items-center gap-2">
                            <i class="fas fa-download"></i> Unduh ${namaLengkap}
                        </a>
                    </div>
                `;
            }
        } catch (err) {
            bodyEl.innerHTML = `
                <div class="flex flex-col items-center justify-center py-16 px-6 text-center bg-white rounded-2xl border border-rose-100">
                    <div class="w-16 h-16 rounded-2xl bg-rose-50 text-rose-500 flex items-center justify-center text-3xl mb-4">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <h4 class="text-base font-black text-slate-800">Gagal Menampilkan Pratinjau</h4>
                    <p class="text-xs text-slate-500 max-w-md mt-1.5 mb-5">
                        ${err.message || 'File tidak dapat ditampilkan langsung di layar.'} Silakan unduh file dengan nama <strong>${namaLengkap}</strong>.
                    </p>
                    <a href="${downloadUrl}" class="px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs shadow-md transition-colors inline-flex items-center gap-2">
                        <i class="fas fa-download"></i> Unduh ${namaLengkap}
                    </a>
                </div>
            `;
        }
    }

    function closePreviewFile() {
        const modal = document.getElementById('modalPreviewDokumen');
        if (modal) {
            modal.classList.add('hidden');
            const bodyEl = document.getElementById('previewModalBody');
            if (bodyEl) bodyEl.innerHTML = '';
        }
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            const previewModal = document.getElementById('modalPreviewDokumen');
            if (previewModal && !previewModal.classList.contains('hidden')) {
                closePreviewFile();
            }
        }
    });
</script>
@endsection